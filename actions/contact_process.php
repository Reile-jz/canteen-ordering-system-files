<?php
require_once '../includes/dbh.php';
/** @var mysqli $conn */

// Dito chine-check kung galing ba sa form submission at kung naka-login as buyer yung user.
// Kung hindi naka-login, ibabalik siya sa index.php#contact at bubuksan yung login popup.
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'buyer') {
    $_SESSION['error'] = "Please log in first to send an inquiry.";
    $_SESSION['open_auth'] = true;
    header("Location: " . BASE_URL . "index.php#contact");
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$shop_id = (int)($_POST['shop_id'] ?? 0);
$message = trim($_POST['message'] ?? '');

// Dito kinukuha yung totoong name at email ng user galing sa database mismo
// para kahit may mag-edit ng HTML sa browser, hindi mapapeke yung sender info.
$userStmt = mysqli_prepare($conn, "SELECT full_name, email FROM users WHERE id = ?");
mysqli_stmt_bind_param($userStmt, "i", $user_id);
mysqli_stmt_execute($userStmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($userStmt));

if (!$user || $shop_id <= 0 || $message === '') {
    $_SESSION['error'] = "Please choose a canteen and write your message.";
    header("Location: " . BASE_URL . "index.php#contact");
    exit;
}

// Dito sini-save yung inquiry sa database para makita agad sa Inquiries tab nung napiling canteen.
$stmt = mysqli_prepare($conn, "
    INSERT INTO inquiries (user_id, shop_id, sender_name, sender_email, message, status)
    VALUES (?, ?, ?, ?, ?, 'pending')
");
mysqli_stmt_bind_param($stmt, "iisss", $user_id, $shop_id, $user['full_name'], $user['email'], $message);

if (mysqli_stmt_execute($stmt)) {
    $_SESSION['success'] = "Your inquiry has been sent to the canteen!";
} else {
    $_SESSION['error'] = "Could not send inquiry. Please try again.";
}

header("Location: " . BASE_URL . "index.php#contact");
exit;