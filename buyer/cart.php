<?php
require_once '../includes/dbh.php';
/** @var mysqli $conn */

// Checkout is now the main cart + checkout screen; forward cart.php requests there
// (keeps actions/cart_process.php update/remove redirects working without touching actions/)
$shop_id = (int) ($_GET['shop_id'] ?? $_SESSION['cart_shop_id'] ?? 1);
header("Location: " . BASE_URL . "buyer/checkout.php?shop_id=" . $shop_id);
exit;