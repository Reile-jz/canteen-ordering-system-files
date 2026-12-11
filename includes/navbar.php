<?php
$cart_count = 0;
if (!empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $cart_count += $item['quantity'];
    }
}
$role = $_SESSION['role'] ?? null;

/* ---- values the unified navbar needs -------------------------------
   Only read from the session, nothing is written: the bar just mirrors
   the real login state / cart count produced by the PHP backend. */
$nav_user = $_SESSION['full_name'] ?? '';
$nav_shop = $_SESSION['shop_name'] ?? '';
$nav_first = trim(explode(' ', $nav_user)[0] ?? '');

/* index.php is the only page whose links are hash routes (the unified
   single-page build). Every other page links back to index.php#... */
$nav_script = basename($_SERVER['SCRIPT_NAME'] ?? '');
$nav_is_home = ($nav_script === 'index.php');
$nav_home_href = $nav_is_home ? '#home' : BASE_URL . 'index.php';
$nav_menu_href = $nav_is_home ? '#stalls' : BASE_URL . 'index.php#stalls';
$nav_about_href = $nav_is_home ? '#about' : BASE_URL . 'index.php#about';
$nav_contact_href = $nav_is_home ? '#contact' : BASE_URL . 'index.php#contact';

/* the pages that keep the original 50px bar + 320x250 logo
   (unified Home and the shop pages); everything else uses the compact bar */
/* ---------------------------------------------------------------
   Shop pages use shop2's own bar, exactly as it is in
   "MADE BY ME AND BY RHIAN/shop2-main": Overview · Menu · Checkout ·
   Log-in · cart. A page switches to it by setting $nav_context = 'shop';
   before including this file.
   --------------------------------------------------------------- */
$nav_is_shop = (($nav_context ?? '') === 'shop');
/* keep the 320x250 hero logo on every page (Home, Shop, Buyer, Seller) */
$nav_hero = true;
/* resolve active shop id for shop-context links (Overview / Menu / Checkout) */
$nav_shop_id = (int) ($nav_shop_id ?? $_GET['shop_id'] ?? $_SESSION['cart_shop_id'] ?? 1);
/* flag so checkout.php and shop_menu.php share the exact same shop navbar */
$nav_is_checkout = ($nav_script === 'checkout.php');

if (!function_exists('statusBadge')) {
    function statusBadge($status) {
        return match ($status) {
            'Pending' => 'badge-pending',
            'Preparing' => 'badge-preparing',
            'Ready' => 'badge-ready',
            'Completed', 'Paid' => 'badge-completed',
            'Cancelled' => 'badge-cancelled',
            'For Verification' => 'badge-verify',
            'Unpaid' => 'badge-unpaid',
            default => 'badge-info'
        };
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title ?? 'QCU C.O.S.T.') ?></title>
    <!-- same two font families as the unified Home / shop2 build -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bree+Serif&family=Inter:wght@400;500;600;700&family=IBM+Plex+Mono:wght@400;500&display=swap" rel="stylesheet">
    <!-- icon set for the unified navbar (user + cart glyphs) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- cache-bust stylesheets by file mtime so mobile/host browsers load updates -->
    <link rel="stylesheet" href="<?= BASE_URL ?>css/theme.css?v=<?= @filemtime(__DIR__ . '/../css/theme.css') ?: 1 ?>">
    <?php /* page-specific stylesheet, set as $extra_css before including this file */ ?>
    <?php if (!empty($extra_css)): ?>
        <?php foreach ((array) $extra_css as $__css): ?>
            <?php $__css_rel = ltrim($__css, '/'); ?>
            <link rel="stylesheet" href="<?= BASE_URL . $__css_rel ?>?v=<?= @filemtime(__DIR__ . '/../' . $__css_rel) ?: 1 ?>">
        <?php endforeach; ?>
    <?php endif; ?>
</head>
<body>

<?php /* Unified bar: logo · page links · Log-in · cart (icon only).
         .navbar-hero keeps the original unified 50px bar / 320x250 logo. */ ?>
<div class="navbar<?= $nav_hero ? ' navbar-hero' : '' ?>">
    <a href="<?= BASE_URL ?>index.php" aria-label="QCU C.O.S.T. home">
        <img src="<?= BASE_URL ?>assets/images/costlogo.jpg.png" class="logo" alt="QCU C.O.S.T. logo">
    </a>

    <!-- hamburger button shown only on tablet/mobile (<= 900px) -->
    <button type="button" class="nav-toggle" aria-label="Toggle navigation" aria-expanded="false" aria-controls="mainNav">
        <i class="fa-solid fa-bars" aria-hidden="true"></i>
    </button>

    <nav id="mainNav" aria-label="Main navigation">
        <ul>
            <?php if ($nav_is_shop): ?>
                <!-- Shop bar — identical to "MADE BY ME AND BY RHIAN/shop2-main":
                     Overview · Menu · Checkout · Log-in · cart.
                     On shop_menu.php, Overview/Menu switch views (#overview / #menu);
                     on checkout.php, they link back to shop_menu.php?shop_id=N#overview / #menu. -->
                <li>
                    <a href="<?= $nav_is_checkout ? (BASE_URL . 'buyer/shop_menu.php?shop_id=' . $nav_shop_id . '#overview') : '#overview' ?>"
                       data-nav="overview"<?= !$nav_is_checkout ? ' class="active"' : '' ?>>Overview</a>
                </li>
                <li>
                    <a href="<?= $nav_is_checkout ? (BASE_URL . 'buyer/shop_menu.php?shop_id=' . $nav_shop_id . '#menu') : '#menu' ?>"
                       data-nav="menu">Menu</a>
                </li>

                <!-- Log-in turns into the buyer's first name once signed in -->
                <li>
                    <?php if ($role === 'buyer'): ?>
                        <a href="<?= BASE_URL ?>buyer/my_orders.php" class="login-btn" title="My account">
                            <i class="fa-solid fa-user"></i><span><?= htmlspecialchars($nav_first !== '' ? $nav_first : 'Account') ?></span>
                        </a>
                    <?php else: ?>
                        <!-- pass current URL so login returns to this shop/checkout page -->
                        <a href="#" class="login-btn" title="Log-in / Sign Up"
                           onclick="openAuthModal('login', window.location.href); return false;">
                            <i class="fa-solid fa-user"></i><span>Log-in</span>
                        </a>
                    <?php endif; ?>
                </li>

                <!-- combined Checkout + Cart button on the shop bar -->
                <li>
                    <a href="<?= BASE_URL ?>buyer/checkout.php?shop_id=<?= $nav_shop_id ?>"
                       class="cart-btn" title="Checkout" aria-label="Checkout"
                       <?= $nav_is_checkout ? 'aria-current="page"' : '' ?>>
                        <i class="fa-solid fa-shopping-cart"></i><span>Checkout</span><span class="cart-count">(<span><?= (int) $cart_count ?></span>)</span>
                    </a>
                </li>
            <?php elseif ($role === 'seller'): ?>
                <!-- Seller links (same pill styling as the buyer links) -->
                <li><a href="<?= BASE_URL ?>seller/orders.php"<?= $nav_script === 'orders.php' ? ' aria-current="page"' : '' ?>>Orders</a></li>
                <!-- Renamed from "Manage" to "Menu" so the tab matches the Menu page (same file: seller/manage.php) -->
                <li><a href="<?= BASE_URL ?>seller/manage.php"<?= $nav_script === 'manage.php' ? ' aria-current="page"' : '' ?>>Menu</a></li>
                <li><a href="<?= BASE_URL ?>seller/sales.php"<?= $nav_script === 'sales.php' ? ' aria-current="page"' : '' ?>>Sales</a></li>
                <!-- Stock tab: new page seller/stock.php ported from cost_statistics/stock.php -->
                <li><a href="<?= BASE_URL ?>seller/stock.php"<?= $nav_script === 'stock.php' ? ' aria-current="page"' : '' ?>>Stock</a></li>
                <!-- Seller links: may Inquiries tab na para ma-check yung messages ng buyers -->
                <li><a href="<?= BASE_URL ?>seller/inquiries.php"<?= $nav_script === 'inquiries.php' ? ' aria-current="page"' : '' ?>>Inquiries</a></li>
                <li>
                    <a href="<?= BASE_URL ?>seller/orders.php" class="login-btn" title="Seller Account">
                        <i class="fa-solid fa-store"></i><span><?= htmlspecialchars($nav_shop !== '' ? $nav_shop : 'Seller') ?></span>
                    </a>
                </li>
                <li><a href="<?= BASE_URL ?>actions/logout.php" style="color: var(--wine);">Logout</a></li>
            <?php elseif ($role === 'admin'): ?>
                <!-- Admin links (same hero navbar + pill styling) -->
                <li><a href="<?= BASE_URL ?>admin/dashboard.php"<?= $nav_script === 'dashboard.php' ? ' aria-current="page"' : '' ?>>Dashboard</a></li>
                <li>
                    <a href="<?= BASE_URL ?>admin/dashboard.php" class="login-btn" title="Admin Account">
                        <i class="fa-solid fa-shield-halved"></i><span><?= htmlspecialchars($nav_first !== '' ? $nav_first : 'Admin') ?></span>
                    </a>
                </li>
                <li><a href="<?= BASE_URL ?>actions/logout.php" style="color: var(--wine);">Logout</a></li>
            <?php else: ?>
                <!-- Buyer / guest links — the unified Home order -->
                <li><a href="<?= $nav_home_href ?>" data-nav="home"<?= $nav_is_home ? ' class="active"' : '' ?>>Home</a></li>
                <li><a href="<?= $nav_menu_href ?>" data-scroll="stalls">Menu</a></li>
                <li><a href="<?= $nav_about_href ?>" data-nav="about">About</a></li>
                <li><a href="<?= $nav_contact_href ?>" data-nav="contact">Contact</a></li>
                <li><a href="<?= BASE_URL ?>buyer/my_orders.php"<?= $nav_script === 'my_orders.php' ? ' aria-current="page"' : '' ?>>My Orders</a></li>

                <!-- Log-in turns into the buyer's first name once signed in -->
                <li>
                    <?php if ($role === 'buyer'): ?>
                        <a href="<?= BASE_URL ?>buyer/my_orders.php" class="login-btn" title="My account">
                            <i class="fa-solid fa-user"></i><span><?= htmlspecialchars($nav_first !== '' ? $nav_first : 'Account') ?></span>
                        </a>
                    <?php else: ?>
                        <a href="#" class="login-btn" title="Log-in / Sign Up"
                           onclick="openAuthModal('login'); return false;">
                            <i class="fa-solid fa-user"></i><span>Log-in</span>
                        </a>
                    <?php endif; ?>
                </li>

                <?php if ($role === 'buyer'): ?>
                    <li><a href="<?= BASE_URL ?>actions/logout.php" style="color: var(--wine);">Logout</a></li>
                <?php endif; ?>

                <?php if (!$nav_is_home): ?>
                    <!-- cart: hidden on Home, kept on non-shop pages pointing to Checkout -->
                    <li>
                        <a href="<?= BASE_URL ?>buyer/checkout.php" class="cart-btn" title="Checkout" aria-label="Checkout"
                           <?= $nav_script === 'cart.php' ? 'aria-current="page"' : '' ?>>
                            <i class="fa-solid fa-shopping-cart"></i><span class="cart-count">(<span><?= (int) $cart_count ?></span>)</span>
                        </a>
                    </li>
                <?php endif; ?>
            <?php endif; ?>
        </ul>
    </nav>
</div>

<main class="container">
    <?php if (!empty($_SESSION['error'])): ?>
        <div class="alert alert-error">
            <?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($_SESSION['success'])): ?>
        <div class="alert alert-success">
            <?= htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
        </div>
    <?php endif; ?>