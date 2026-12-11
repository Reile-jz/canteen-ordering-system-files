<?php
require_once '../includes/dbh.php';
/** @var mysqli $conn */ // Sinasabi sa VS Code na galing sa dbh.php ang $conn

// Siguraduhing galing sa form submission (POST) ang request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: " . BASE_URL . "index.php");
    exit;
}

$action = $_POST['action'] ?? '';
$redirect = trim($_POST['redirect'] ?? '');

// ==========================================
// 1. LOGIN PROCESS (Buyer & Seller)
// ==========================================
if ($action === 'login') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Kunin ang user gamit ang email (prepared statement para iwas SQL injection)
    $stmt = mysqli_prepare($conn, "SELECT id, full_name, password, role FROM users WHERE email = ?");
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);

    // I-verify kung tama ang hashed password
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['role'] = $user['role'];

        // Kung seller, kunin ang assigned shop niya at dalhin sa Seller Dashboard
        if ($user['role'] === 'seller') {
            $shopStmt = mysqli_prepare($conn, "SELECT id, shop_name FROM shops WHERE owner_id = ?");
            mysqli_stmt_bind_param($shopStmt, "i", $user['id']);
            mysqli_stmt_execute($shopStmt);
            $shop = mysqli_fetch_assoc(mysqli_stmt_get_result($shopStmt));

            $_SESSION['shop_id'] = $shop['id'];
            $_SESSION['shop_name'] = $shop['shop_name'];

            header("Location: " . BASE_URL . "seller/orders.php");
            exit;
        }

        // Kung admin, dalhin sa Admin Dashboard
        if ($user['role'] === 'admin') {
            header("Location: " . BASE_URL . "admin/dashboard.php");
            exit;
        }

        // Kung buyer, ibalik sa pinanggalingang page (hal. checkout) o sa Home
        $_SESSION['success'] = "Welcome back, " . $user['full_name'] . "!";
        $target = $redirect ? $redirect : BASE_URL . "index.php";
        header("Location: " . $target);
        exit;
    } else {
        $_SESSION['error'] = "Invalid email or password.";
        header("Location: " . BASE_URL . "index.php");
        exit;
    }
}

// ==========================================
// 2. SIGN UP PROCESS (Buyers Only)
// ==========================================
if ($action === 'signup') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // I-check kung may gumagamit na ng email
    $check = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ?");
    mysqli_stmt_bind_param($check, "s", $email);
    mysqli_stmt_execute($check);
    if (mysqli_fetch_assoc(mysqli_stmt_get_result($check))) {
        $_SESSION['error'] = "Email is already registered.";
        header("Location: " . BASE_URL . "index.php");
        exit;
    }

    // I-hash ang password bago i-save sa database
    $hashed = password_hash($password, PASSWORD_DEFAULT);
    $role = 'buyer';

    $insert = mysqli_prepare($conn, "INSERT INTO users (full_name, email, password, role) VALUES (?, ?, ?, ?)");
    mysqli_stmt_bind_param($insert, "ssss", $full_name, $email, $hashed, $role);

    if (mysqli_stmt_execute($insert)) {
        // Automatic login pagkatapos mag-sign up
        $_SESSION['user_id'] = mysqli_insert_id($conn);
        $_SESSION['full_name'] = $full_name;
        $_SESSION['role'] = 'buyer';
        $_SESSION['success'] = "Account created! You are now logged in.";

        $target = $redirect ? $redirect : BASE_URL . "index.php";
        header("Location: " . $target);
        exit;
    } else {
        $_SESSION['error'] = "Could not create account. Please try again.";
        header("Location: " . BASE_URL . "index.php");
        exit;
    }
}