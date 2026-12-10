<?php
require_once '../includes/dbh.php';
/** @var mysqli $conn */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: " . BASE_URL . "index.php");
    exit;
}

// Security check: Hindi makakagamit ng cart actions kung hindi naka-login as buyer
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'buyer') {
    $_SESSION['error'] = "Mag-login o mag-sign up muna bago mag-add to cart.";
    $_SESSION['open_auth'] = true;
    $shop_id = (int)($_POST['shop_id'] ?? 1);
    header("Location: " . BASE_URL . "buyer/shop_menu.php?shop_id=" . $shop_id);
    exit;
}

$action = $_POST['action'] ?? '';
$redirect = $_POST['redirect'] ?? (BASE_URL . "buyer/cart.php");

if ($action === 'add') {
    $item_id = (int)($_POST['item_id'] ?? 0);
    $shop_id = (int)($_POST['shop_id'] ?? 0);
    $qty = max(1, (int)($_POST['quantity'] ?? 1));
    $back_url = BASE_URL . "buyer/shop_menu.php?shop_id=" . $shop_id;

    $stmt = mysqli_prepare($conn, "
        SELECT si.*, s.shop_name, s.is_open 
        FROM shop_items si 
        JOIN shops s ON si.shop_id = s.id 
        WHERE si.id = ? AND si.shop_id = ?
    ");
    mysqli_stmt_bind_param($stmt, "ii", $item_id, $shop_id);
    mysqli_stmt_execute($stmt);
    $item = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if (!$item || !$item['is_open'] || !$item['is_available'] || $item['stock'] <= 0) {
        $_SESSION['error'] = "Sorry, hindi na available yung item na 'to.";
        header("Location: " . $back_url);
        exit;
    }

    if (!empty($_SESSION['cart']) && ($_SESSION['cart_shop_id'] ?? 0) !== $shop_id) {
        $_SESSION['error'] = "Isang stall lang pwede per order. I-clear muna yung cart mo.";
        header("Location: " . $back_url);
        exit;
    }

    $current_qty = $_SESSION['cart'][$item_id]['quantity'] ?? 0;
    $new_qty = $current_qty + $qty;
    if ($new_qty > $item['stock']) {
        $new_qty = $item['stock'];
        $_SESSION['error'] = "Hanggang " . $item['stock'] . " pcs na lang yung natitirang stock para sa " . $item['item_name'] . ".";
    } else {
        $_SESSION['success'] = "Nadagdag na sa cart ang " . $item['item_name'] . "!";
    }

    $_SESSION['cart_shop_id'] = $shop_id;
    $_SESSION['cart_shop_name'] = $item['shop_name'];
    $_SESSION['cart'][$item_id] = [
        'item_id' => $item['id'],
        'item_name' => $item['item_name'],
        'price' => (float)$item['price'],
        'quantity' => $new_qty,
        'max_stock' => (int)$item['stock']
    ];

    header("Location: " . $back_url);
    exit;
}

if ($action === 'update') {
    $item_id = (int)($_POST['item_id'] ?? 0);
    $qty = (int)($_POST['quantity'] ?? 1);

    if (isset($_SESSION['cart'][$item_id])) {
        if ($qty <= 0) {
            unset($_SESSION['cart'][$item_id]);
        } else {
            $max = $_SESSION['cart'][$item_id]['max_stock'];
            $_SESSION['cart'][$item_id]['quantity'] = min($qty, $max);
        }
        if (empty($_SESSION['cart'])) {
            unset($_SESSION['cart'], $_SESSION['cart_shop_id'], $_SESSION['cart_shop_name']);
        }
    }
    header("Location: " . BASE_URL . "buyer/cart.php");
    exit;
}

if ($action === 'remove') {
    $item_id = (int)($_POST['item_id'] ?? 0);
    unset($_SESSION['cart'][$item_id]);
    if (empty($_SESSION['cart'])) {
        unset($_SESSION['cart'], $_SESSION['cart_shop_id'], $_SESSION['cart_shop_name']);
    }
    $_SESSION['success'] = "Natanggal na yung item sa cart.";
    header("Location: " . BASE_URL . "buyer/cart.php");
    exit;
}

if ($action === 'clear') {
    unset($_SESSION['cart'], $_SESSION['cart_shop_id'], $_SESSION['cart_shop_name']);
    $_SESSION['success'] = "Na-clear na yung cart mo.";
    header("Location: " . $redirect);
    exit;
}