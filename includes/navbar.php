<?php
$cart_count = 0;
if (!empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $cart_count += $item['quantity'];
    }
}
$role = $_SESSION['role'] ?? null;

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
    <link href="https://fonts.googleapis.com/css2?family=Bree+Serif&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>css/theme.css">
    <style>
        .nav-icons { display: flex; align-items: center; gap: 8px; }
        /* icon buttons restyled as the unified bar's outlined wine buttons */
        .icon-btn {
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            border: 2px solid var(--wine);
            background: transparent;
            color: var(--wine);
            cursor: pointer;
            transition: border-color 0.25s, color 0.25s, background 0.25s,
                transform 0.25s, box-shadow 0.25s;
        }
        .icon-btn:hover {
            border-color: var(--wine);
            color: var(--milk);
            background: var(--wine);
            transform: translateY(-1px);
            box-shadow: 0 6px 14px rgba(147, 4, 0, 0.28);
        }
        .cart-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: var(--wine);
            color: var(--milk);
            font-size: 0.7rem;
            font-weight: 700;
            min-width: 18px;
            height: 18px;
            border-radius: 999px;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 0 4px;
        }
        .user-menu-wrap { position: relative; }
        .user-dropdown {
            display: none;
            position: absolute;
            right: 0;
            top: 48px;
            width: 200px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 12px;
            box-shadow: var(--shadow);
            padding: 8px;
            z-index: 200;
        }
        .user-dropdown.open { display: block; }
        .user-dropdown a, .user-dropdown .user-label {
            display: block;
            padding: 8px 12px;
            font-size: 0.9rem;
            border-radius: 8px;
        }
        .user-dropdown a:hover { background: var(--wine-soft); color: var(--wine); }
    </style>
</head>
<body>

<nav class="navbar">
    <!-- (the old inline flex-wrap:nowrap is gone: on small phones the seller
         links wrap inside the bar instead of spilling out of it) -->
    <div class="nav-inner">
        <!-- brand: the platform logo, same mark as the unified Home navbar -->
        <a href="<?= BASE_URL ?>index.php" class="brand" aria-label="QCU C.O.S.T. home">
            <img src="<?= BASE_URL ?>assets/images/costlogo.jpg.png" class="logo" alt="QCU C.O.S.T. logo">
        </a>

        <?php if ($role === 'seller'): ?>
            <!-- Seller Navigation -->
            <div style="display:flex; align-items:center; gap:10px;">
                <a href="<?= BASE_URL ?>seller/orders.php" class="btn btn-outline btn-sm">Orders</a>
                <a href="<?= BASE_URL ?>seller/manage.php" class="btn btn-outline btn-sm">Manage</a>
                <a href="<?= BASE_URL ?>seller/sales.php" class="btn btn-outline btn-sm">Sales</a>

                <div class="user-menu-wrap">
                    <button type="button" class="icon-btn" onclick="toggleUserMenu(event)" title="Seller Account">
                        <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    </button>
                    <div id="userDropdown" class="user-dropdown">
                        <div class="user-label" style="color:var(--muted); font-size:0.8rem; border-bottom:1px solid var(--border); margin-bottom:4px;">
                            <?= htmlspecialchars($_SESSION['shop_name'] ?? 'Seller') ?>
                        </div>
                        <a href="<?= BASE_URL ?>actions/logout.php" style="color:var(--danger); font-weight:600;">Logout</a>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <!-- Buyer / Guest Icon Navigation -->
            <div class="nav-icons">
                <!-- Home Icon -->
                <a href="<?= BASE_URL ?>index.php" class="icon-btn" title="Home">
                    <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                </a>

                <!-- Cart Icon -->
                <a href="<?= BASE_URL ?>buyer/cart.php" class="icon-btn" title="Cart">
                    <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
                    <?php if ($cart_count > 0): ?>
                        <span class="cart-badge"><?= $cart_count ?></span>
                    <?php endif; ?>
                </a>

                <!-- User Icon -->
                <?php if ($role === 'buyer'): ?>
                    <div class="user-menu-wrap">
                        <button type="button" class="icon-btn" onclick="toggleUserMenu(event)" title="My Account">
                            <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        </button>
                        <div id="userDropdown" class="user-dropdown">
                            <div class="user-label" style="color:var(--muted); font-size:0.8rem; border-bottom:1px solid var(--border); margin-bottom:4px;">
                                Hi, <?= htmlspecialchars($_SESSION['full_name']) ?>
                            </div>
                            <a href="<?= BASE_URL ?>buyer/my_orders.php">My Orders</a>
                            <a href="<?= BASE_URL ?>actions/logout.php" style="color:var(--danger); font-weight:600;">Logout</a>
                        </div>
                    </div>
                <?php else: ?>
                    <button type="button" class="icon-btn" onclick="openAuthModal('login')" title="Login / Sign Up">
                        <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    </button>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</nav>

<script>
function toggleUserMenu(e) {
    e.stopPropagation();
    document.getElementById('userDropdown').classList.toggle('open');
}
document.addEventListener('click', () => {
    const dd = document.getElementById('userDropdown');
    if (dd) dd.classList.remove('open');
});
</script>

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