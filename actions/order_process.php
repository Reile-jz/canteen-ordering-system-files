<?php
require_once '../includes/dbh.php';
/** @var mysqli $conn */

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'buyer') {
    header("Location: " . BASE_URL . "index.php");
    exit;
}

$action = $_POST['action'] ?? '';
$buyer_id = (int)$_SESSION['user_id'];

// ==========================================
// 1. PLACE ORDER
// ==========================================
if ($action === 'place_order') {
    $cart = $_SESSION['cart'] ?? [];
    $shop_id = (int)($_SESSION['cart_shop_id'] ?? 0);
    $pickup_time = trim($_POST['pickup_time'] ?? '');
    $payment_method = ($_POST['payment_method'] === 'E-Wallet') ? 'E-Wallet' : 'Counter';

    if (empty($cart) || $shop_id <= 0 || empty($pickup_time)) {
        $_SESSION['error'] = "May kulang sa order details mo.";
        header("Location: " . BASE_URL . "buyer/checkout.php");
        exit;
    }

    // I-handle ang upload kung E-Wallet ang pinili
    $proof_filename = null;
    $payment_status = 'Unpaid';

    if ($payment_method === 'E-Wallet') {
        if (!isset($_FILES['payment_proof']) || $_FILES['payment_proof']['error'] !== UPLOAD_ERR_OK) {
            $_SESSION['error'] = "Kailangan mag-upload ng payment screenshot para sa E-Wallet.";
            header("Location: " . BASE_URL . "buyer/checkout.php");
            exit;
        }

        $ext = strtolower(pathinfo($_FILES['payment_proof']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
            $_SESSION['error'] = "JPG, PNG, o WEBP image lang ang pwede i-upload.";
            header("Location: " . BASE_URL . "buyer/checkout.php");
            exit;
        }

        $proof_filename = "proof_" . time() . "_" . rand(100, 999) . "." . $ext;
        move_uploaded_file($_FILES['payment_proof']['tmp_name'], "../uploads/proofs/" . $proof_filename);
        $payment_status = 'For Verification';
    }

    // Gamit ng transaction para safe: pag may nag-fail, walang mababawas na stock
    mysqli_begin_transaction($conn);

    try {
        $total_amount = 0;
        $verified_items = [];

        // I-double check ang presyo at stock sa database
        foreach ($cart as $item) {
            $item_id = (int)$item['item_id'];
            $qty = (int)$item['quantity'];

            $stmt = mysqli_prepare($conn, "SELECT item_name, price, stock, is_available FROM shop_items WHERE id = ? AND shop_id = ? FOR UPDATE");
            mysqli_stmt_bind_param($stmt, "ii", $item_id, $shop_id);
            mysqli_stmt_execute($stmt);
            $db_item = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

            if (!$db_item || !$db_item['is_available'] || $db_item['stock'] < $qty) {
                throw new Exception("Kulang na ang stock o sold out na ang " . $item['item_name'] . ".");
            }

            $subtotal = $db_item['price'] * $qty;
            $total_amount += $subtotal;

            $verified_items[] = [
                'item_id' => $item_id,
                'item_name' => $db_item['item_name'],
                'price' => $db_item['price'],
                'quantity' => $qty,
                'subtotal' => $subtotal
            ];
        }

        // Gumawa ng unique order code (hal. COST-20261209-A1B2)
        $order_code = "COST-" . date('Ymd') . "-" . strtoupper(substr(uniqid(), -4));

        // I-save sa orders table
        $orderStmt = mysqli_prepare($conn, "
            INSERT INTO orders (order_code, buyer_id, shop_id, total_amount, pickup_time, payment_method, payment_status, payment_proof, order_status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Pending')
        ");
        mysqli_stmt_bind_param($orderStmt, "siidssss", $order_code, $buyer_id, $shop_id, $total_amount, $pickup_time, $payment_method, $payment_status, $proof_filename);
        mysqli_stmt_execute($orderStmt);
        $order_id = mysqli_insert_id($conn);

        // I-save ang bawat item sa order_items at magbawas ng stock
        $itemStmt = mysqli_prepare($conn, "INSERT INTO order_items (order_id, item_id, item_name, price, quantity, subtotal) VALUES (?, ?, ?, ?, ?, ?)");
        $stockStmt = mysqli_prepare($conn, "UPDATE shop_items SET stock = stock - ? WHERE id = ?");

        foreach ($verified_items as $vi) {
            mysqli_stmt_bind_param($itemStmt, "iisdid", $order_id, $vi['item_id'], $vi['item_name'], $vi['price'], $vi['quantity'], $vi['subtotal']);
            mysqli_stmt_execute($itemStmt);

            mysqli_stmt_bind_param($stockStmt, "ii", $vi['quantity'], $vi['item_id']);
            mysqli_stmt_execute($stockStmt);
        }

        mysqli_commit($conn);

        // Linisin ang cart pagkatapos ng successful order
        unset($_SESSION['cart'], $_SESSION['cart_shop_id'], $_SESSION['cart_shop_name']);
        $_SESSION['success'] = "Order placed! Ito yung e-receipt mo.";
        header("Location: " . BASE_URL . "buyer/e_receipt.php?order_id=" . $order_id);
        exit;

    } catch (Exception $e) {
        mysqli_rollback($conn);
        $_SESSION['error'] = $e->getMessage();
        header("Location: " . BASE_URL . "buyer/cart.php");
        exit;
    }
}

// ==========================================
// 2. CANCEL ORDER (Habang Pending pa lang)
// ==========================================
if ($action === 'cancel_order') {
    $order_id = (int)($_POST['order_id'] ?? 0);

    // Check kung sa buyer na ito yung order at kung Pending pa
    $stmt = mysqli_prepare($conn, "SELECT id, order_status FROM orders WHERE id = ? AND buyer_id = ?");
    mysqli_stmt_bind_param($stmt, "ii", $order_id, $buyer_id);
    mysqli_stmt_execute($stmt);
    $order = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if (!$order || $order['order_status'] !== 'Pending') {
        $_SESSION['error'] = "Hindi na pwedeng i-cancel ang order na ito.";
        header("Location: " . BASE_URL . "buyer/my_orders.php");
        exit;
    }

    mysqli_begin_transaction($conn);
    try {
        // I-update ang status to Cancelled
        $upd = mysqli_prepare($conn, "UPDATE orders SET order_status = 'Cancelled' WHERE id = ?");
        mysqli_stmt_bind_param($upd, "i", $order_id);
        mysqli_stmt_execute($upd);

        // Ibalik sa shop_items yung binawas na stock
        $itemsRes = mysqli_query($conn, "SELECT item_id, quantity FROM order_items WHERE order_id = " . $order_id);
        $restock = mysqli_prepare($conn, "UPDATE shop_items SET stock = stock + ? WHERE id = ?");
        while ($row = mysqli_fetch_assoc($itemsRes)) {
            if ($row['item_id']) {
                mysqli_stmt_bind_param($restock, "ii", $row['quantity'], $row['item_id']);
                mysqli_stmt_execute($restock);
            }
        }

        mysqli_commit($conn);
        $_SESSION['success'] = "Na-cancel na ang order mo at naibalik na ang stock.";
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $_SESSION['error'] = "May error sa pag-cancel ng order.";
    }

    header("Location: " . BASE_URL . "buyer/my_orders.php");
    exit;
}