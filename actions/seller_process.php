<?php
require_once '../includes/dbh.php';
/** @var mysqli $conn */

// Siguraduhing seller ang naka-login
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'seller') {
    header("Location: " . BASE_URL . "index.php");
    exit;
}

$shop_id = (int)$_SESSION['shop_id'];
$action = $_POST['action'] ?? '';

// Helper to validate and save an optional dish image upload
function uploadDishImage($fileKey = 'image') {
    if (!isset($_FILES[$fileKey]) || $_FILES[$fileKey]['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    $ext = strtolower(pathinfo($_FILES[$fileKey]['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
        return 'invalid_type'; // wrong file type -> caller shows the "JPG/PNG/WEBP only" error
    }
    $dir = "../uploads/dishes/";
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
    $filename = "dish_" . time() . "_" . rand(100, 999) . "." . $ext;
    if (move_uploaded_file($_FILES[$fileKey]['tmp_name'], $dir . $filename)) {
        return $filename;
    }
    return 'upload_failed'; // valid image, but saving it to disk failed -> its own error message
}

// ==========================================
// 1. OPEN / CLOSE SHOP TOGGLE
// ==========================================
if ($action === 'toggle_shop') {
    $stmt = mysqli_prepare($conn, "UPDATE shops SET is_open = NOT is_open WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $shop_id);
    mysqli_stmt_execute($stmt);
    $_SESSION['success'] = "Na-update na yung Open/Closed status ng stall.";
    header("Location: " . BASE_URL . "seller/orders.php");
    exit;
}

// ==========================================
// 2. UPDATE ORDER STATUS
// ==========================================
if ($action === 'update_order_status') {
    $order_id = (int)($_POST['order_id'] ?? 0);
    $new_status = $_POST['new_status'] ?? '';
    $allowed = ['Pending', 'Preparing', 'Ready', 'Completed', 'Cancelled'];

    if (in_array($new_status, $allowed)) {
        // Basahin muna ang lumang status: kailangan ito para hindi maibalik ng doble ang stock
        // kapag pinindot ulit ang Cancelled sa bagong status dropdown.
        $oldStmt = mysqli_prepare($conn, "SELECT order_status FROM orders WHERE id = ? AND shop_id = ?");
        mysqli_stmt_bind_param($oldStmt, "ii", $order_id, $shop_id);
        mysqli_stmt_execute($oldStmt);
        $oldRow = mysqli_fetch_assoc(mysqli_stmt_get_result($oldStmt));
        $old_status = $oldRow['order_status'] ?? null;

        $stmt = mysqli_prepare($conn, "UPDATE orders SET order_status = ? WHERE id = ? AND shop_id = ?");
        mysqli_stmt_bind_param($stmt, "sii", $new_status, $order_id, $shop_id);
        mysqli_stmt_execute($stmt);

        // Kung kinancel ng seller, ibalik ang stock
        // (pero isang beses lang: hindi na ibabalik kung Cancelled na talaga ito dati)
        if ($new_status === 'Cancelled' && $old_status !== 'Cancelled') {
            $itemsRes = mysqli_query($conn, "SELECT item_id, quantity FROM order_items WHERE order_id = " . $order_id);
            $restock = mysqli_prepare($conn, "UPDATE shop_items SET stock = stock + ? WHERE id = ? AND shop_id = ?");
            while ($row = mysqli_fetch_assoc($itemsRes)) {
                if ($row['item_id']) {
                    mysqli_stmt_bind_param($restock, "iii", $row['quantity'], $row['item_id'], $shop_id);
                    mysqli_stmt_execute($restock);
                }
            }
        }
        $_SESSION['success'] = "Order status updated to " . $new_status . ".";
    }
    header("Location: " . BASE_URL . "seller/orders.php");
    exit;
}

// ==========================================
// 3. VERIFY / MARK PAYMENT AS PAID
// ==========================================
if ($action === 'verify_payment') {
    $order_id = (int)($_POST['order_id'] ?? 0);
    $stmt = mysqli_prepare($conn, "UPDATE orders SET payment_status = 'Paid' WHERE id = ? AND shop_id = ?");
    mysqli_stmt_bind_param($stmt, "ii", $order_id, $shop_id);
    mysqli_stmt_execute($stmt);
    $_SESSION['success'] = "Payment marked as Paid!";
    header("Location: " . BASE_URL . "seller/orders.php");
    exit;
}

// ==========================================
// 4. ADD MENU ITEM
// ==========================================
if ($action === 'add_item') {
    $name = trim($_POST['item_name'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $price = (float)($_POST['price'] ?? 0);
    $stock = (int)($_POST['stock'] ?? 0);
    // save optional uploaded dish image
    $image = uploadDishImage('image');
    if ($image === 'invalid_type') {
        // wrong extension: tell the seller which formats are allowed
        $_SESSION['error'] = "JPG, PNG, o WEBP image lang ang pwede i-upload.";
        header("Location: " . BASE_URL . "seller/manage.php");
        exit;
    }
    if ($image === 'upload_failed') {
        // valid image, but the server could not save it
        $_SESSION['error'] = "Hindi na-save yung image sa server. Subukan ulit.";
        header("Location: " . BASE_URL . "seller/manage.php");
        exit;
    }

    $stmt = mysqli_prepare($conn, "INSERT INTO shop_items (shop_id, item_name, category, description, price, stock, is_available, image) VALUES (?, ?, ?, ?, ?, ?, 1, ?)");
    mysqli_stmt_bind_param($stmt, "isssdis", $shop_id, $name, $category, $desc, $price, $stock, $image);
    mysqli_stmt_execute($stmt);
    $_SESSION['success'] = "Nadagdag na sa menu ang " . $name . ".";
    header("Location: " . BASE_URL . "seller/manage.php");
    exit;
}

// ==========================================
// 5. EDIT MENU ITEM
// ==========================================
if ($action === 'edit_item') {
    $item_id = (int)($_POST['item_id'] ?? 0);
    $name = trim($_POST['item_name'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $price = (float)($_POST['price'] ?? 0);
    // save optional replacement dish image; keep existing if none uploaded
    $image = uploadDishImage('image');
    if ($image === 'invalid_type') {
        // wrong extension: tell the seller which formats are allowed
        $_SESSION['error'] = "JPG, PNG, o WEBP image lang ang pwede i-upload.";
        header("Location: " . BASE_URL . "seller/manage.php");
        exit;
    }
    if ($image === 'upload_failed') {
        // valid image, but the server could not save it
        $_SESSION['error'] = "Hindi na-save yung image sa server. Subukan ulit.";
        header("Location: " . BASE_URL . "seller/manage.php");
        exit;
    }

    if ($image !== null) {
        $stmt = mysqli_prepare($conn, "UPDATE shop_items SET item_name = ?, category = ?, description = ?, price = ?, image = ? WHERE id = ? AND shop_id = ?");
        mysqli_stmt_bind_param($stmt, "sssdsii", $name, $category, $desc, $price, $image, $item_id, $shop_id);
    } else {
        $stmt = mysqli_prepare($conn, "UPDATE shop_items SET item_name = ?, category = ?, description = ?, price = ? WHERE id = ? AND shop_id = ?");
        mysqli_stmt_bind_param($stmt, "sssdii", $name, $category, $desc, $price, $item_id, $shop_id);
    }
    mysqli_stmt_execute($stmt);
    $_SESSION['success'] = "Na-update na yung dish details.";
    header("Location: " . BASE_URL . "seller/manage.php");
    exit;
}

// ==========================================
// 6. TOGGLE AVAILABLE TODAY
// ==========================================
if ($action === 'toggle_available') {
    $item_id = (int)($_POST['item_id'] ?? 0);
    $stmt = mysqli_prepare($conn, "UPDATE shop_items SET is_available = NOT is_available WHERE id = ? AND shop_id = ?");
    mysqli_stmt_bind_param($stmt, "ii", $item_id, $shop_id);
    mysqli_stmt_execute($stmt);
    $_SESSION['success'] = "Na-update ang availability.";
    header("Location: " . BASE_URL . "seller/manage.php");
    exit;
}

// ==========================================
// 7. DELETE MENU ITEM
// ==========================================
if ($action === 'delete_item') {
    $item_id = (int)($_POST['item_id'] ?? 0);
    $stmt = mysqli_prepare($conn, "DELETE FROM shop_items WHERE id = ? AND shop_id = ?");
    mysqli_stmt_bind_param($stmt, "ii", $item_id, $shop_id);
    mysqli_stmt_execute($stmt);
    $_SESSION['success'] = "Natanggal na yung item sa menu.";
    header("Location: " . BASE_URL . "seller/manage.php");
    exit;
}

// ==========================================
// 8. UPDATE STOCK COUNT
// ==========================================
if ($action === 'update_stock') {
    $item_id = (int)($_POST['item_id'] ?? 0);
    $stock = max(0, (int)($_POST['stock'] ?? 0));
    $stmt = mysqli_prepare($conn, "UPDATE shop_items SET stock = ? WHERE id = ? AND shop_id = ?");
    mysqli_stmt_bind_param($stmt, "iii", $stock, $item_id, $shop_id);
    mysqli_stmt_execute($stmt);
    $_SESSION['success'] = "Stock updated!";
    header("Location: " . BASE_URL . "seller/manage.php");
    exit;
}

// ==========================================
// 9. MARK INQUIRY AS PROCESSED
// ==========================================
// Dito nangyayare pag pinindot ni seller yung check button sa Inquiries tab.
// Pinapalitan niya yung status from 'pending' to 'processed' para lumipat sa Processed section.
if ($action === 'mark_inquiry_processed') {
    $inquiry_id = (int)($_POST['inquiry_id'] ?? 0);
    $stmt = mysqli_prepare($conn, "UPDATE inquiries SET status = 'processed' WHERE id = ? AND shop_id = ?");
    mysqli_stmt_bind_param($stmt, "ii", $inquiry_id, $shop_id);
    mysqli_stmt_execute($stmt);
    $_SESSION['success'] = "Inquiry marked as processed.";
    header("Location: " . BASE_URL . "seller/inquiries.php");
    exit;
}

// ==========================================
// 10. DELETE ORDER
// ==========================================
// Dito nabubura yung order kapag pinindot ni seller yung Delete sa Orders table.
// Shop-scoped siya (AND shop_id = ?) para hindi mabura ng isang seller yung order ng ibang stall.
// Yung mga order_items ay kusang nabubura din dahil ON DELETE CASCADE ang foreign key nila.
if ($action === 'delete_order') {
    $order_id = (int)($_POST['order_id'] ?? 0);
    $stmt = mysqli_prepare($conn, "DELETE FROM orders WHERE id = ? AND shop_id = ?");
    mysqli_stmt_bind_param($stmt, "ii", $order_id, $shop_id);
    mysqli_stmt_execute($stmt);
    $_SESSION['success'] = "Order deleted.";
    header("Location: " . BASE_URL . "seller/orders.php");
    exit;
}