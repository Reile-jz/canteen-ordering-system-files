<?php
require_once '../includes/dbh.php';
/** @var mysqli $conn */

// Only allow POST requests from an authenticated admin
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: " . BASE_URL . "index.php");
    exit;
}

$action = $_POST['action'] ?? '';
$tab = ($_POST['tab'] ?? 'sellers') === 'buyers' ? 'buyers' : 'sellers';
$back = BASE_URL . "admin/dashboard.php?tab=" . $tab;

// Helper to check if an email already exists in users
function adminEmailExists($conn, $email) {
    $chk = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ?");
    mysqli_stmt_bind_param($chk, "s", $email);
    mysqli_stmt_execute($chk);
    return (bool) mysqli_fetch_assoc(mysqli_stmt_get_result($chk));
}

// ==========================================
// 1. ADD SELLER ACCOUNT + LINKED SHOP
// ==========================================
if ($action === 'add_seller') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $shop_name = trim($_POST['shop_name'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if ($full_name === '' || $email === '' || strlen($password) < 6 || $shop_name === '') {
        $_SESSION['error'] = "Please fill all required seller fields (password min 6 chars).";
        header("Location: " . BASE_URL . "admin/dashboard.php?tab=sellers");
        exit;
    }

    if (adminEmailExists($conn, $email)) {
        $_SESSION['error'] = "Email is already registered.";
        header("Location: " . BASE_URL . "admin/dashboard.php?tab=sellers");
        exit;
    }

    $hashed = password_hash($password, PASSWORD_DEFAULT);
    $role = 'seller';

    // Create both user and shop atomically
    mysqli_begin_transaction($conn);
    try {
        $uStmt = mysqli_prepare($conn, "INSERT INTO users (full_name, email, password, role) VALUES (?, ?, ?, ?)");
        mysqli_stmt_bind_param($uStmt, "ssss", $full_name, $email, $hashed, $role);
        mysqli_stmt_execute($uStmt);
        $owner_id = mysqli_insert_id($conn);

        $sStmt = mysqli_prepare($conn, "INSERT INTO shops (owner_id, shop_name, description, is_open) VALUES (?, ?, ?, 1)");
        mysqli_stmt_bind_param($sStmt, "iss", $owner_id, $shop_name, $description);
        mysqli_stmt_execute($sStmt);

        mysqli_commit($conn);
        $_SESSION['success'] = "Seller account and stall \"" . $shop_name . "\" added.";
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $_SESSION['error'] = "Could not add seller account.";
    }

    header("Location: " . BASE_URL . "admin/dashboard.php?tab=sellers");
    exit;
}

// ==========================================
// 2. REMOVE SELLER ACCOUNT (CASCADES SHOP)
// ==========================================
if ($action === 'remove_seller') {
    $user_id = (int)($_POST['user_id'] ?? 0);
    if ($user_id > 0 && $user_id !== (int)$_SESSION['user_id']) {
        $stmt = mysqli_prepare($conn, "DELETE FROM users WHERE id = ? AND role = 'seller'");
        mysqli_stmt_bind_param($stmt, "i", $user_id);
        mysqli_stmt_execute($stmt);
        $_SESSION['success'] = "Seller account removed.";
    }
    header("Location: " . BASE_URL . "admin/dashboard.php?tab=sellers");
    exit;
}

// ==========================================
// 3. ADD BUYER ACCOUNT
// ==========================================
if ($action === 'add_buyer') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($full_name === '' || $email === '' || strlen($password) < 6) {
        $_SESSION['error'] = "Please fill all buyer fields (password min 6 chars).";
        header("Location: " . BASE_URL . "admin/dashboard.php?tab=buyers");
        exit;
    }

    if (adminEmailExists($conn, $email)) {
        $_SESSION['error'] = "Email is already registered.";
        header("Location: " . BASE_URL . "admin/dashboard.php?tab=buyers");
        exit;
    }

    $hashed = password_hash($password, PASSWORD_DEFAULT);
    $role = 'buyer';
    $uStmt = mysqli_prepare($conn, "INSERT INTO users (full_name, email, password, role) VALUES (?, ?, ?, ?)");
    mysqli_stmt_bind_param($uStmt, "ssss", $full_name, $email, $hashed, $role);
    mysqli_stmt_execute($uStmt);
    $_SESSION['success'] = "Buyer account \"" . $full_name . "\" added.";

    header("Location: " . BASE_URL . "admin/dashboard.php?tab=buyers");
    exit;
}

// ==========================================
// 4. REMOVE BUYER ACCOUNT
// ==========================================
if ($action === 'remove_buyer') {
    $user_id = (int)($_POST['user_id'] ?? 0);
    if ($user_id > 0 && $user_id !== (int)$_SESSION['user_id']) {
        $stmt = mysqli_prepare($conn, "DELETE FROM users WHERE id = ? AND role = 'buyer'");
        mysqli_stmt_bind_param($stmt, "i", $user_id);
        mysqli_stmt_execute($stmt);
        $_SESSION['success'] = "Buyer account removed.";
    }
    header("Location: " . BASE_URL . "admin/dashboard.php?tab=buyers");
    exit;
}

header("Location: " . $back);
exit;
