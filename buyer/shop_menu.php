<?php
require_once '../includes/dbh.php';
/** @var mysqli $conn */

$shop_id = isset($_GET['shop_id']) ? (int)$_GET['shop_id'] : 1;
$selected_cat = $_GET['category'] ?? 'All';

$shopStmt = mysqli_prepare($conn, "SELECT * FROM shops WHERE id = ?");
mysqli_stmt_bind_param($shopStmt, "i", $shop_id);
mysqli_stmt_execute($shopStmt);
$shop = mysqli_fetch_assoc(mysqli_stmt_get_result($shopStmt));

if (!$shop) {
    $_SESSION['error'] = "Hindi mahanap yung stall.";
    header("Location: " . BASE_URL . "index.php");
    exit;
}

$page_title = $shop['shop_name'] . " Menu - QCU C.O.S.T.";
/* the shop2 front-end stylesheet, loaded for this page only */
$extra_css = ['css/shop.css'];
include '../includes/navbar.php';

$catStmt = mysqli_prepare($conn, "SELECT DISTINCT category FROM shop_items WHERE shop_id = ? ORDER BY category ASC");
mysqli_stmt_bind_param($catStmt, "i", $shop_id);
mysqli_stmt_execute($catStmt);
$catRes = mysqli_stmt_get_result($catStmt);

if ($selected_cat !== 'All') {
    $itemStmt = mysqli_prepare($conn, "SELECT * FROM shop_items WHERE shop_id = ? AND category = ? ORDER BY item_name ASC");
    mysqli_stmt_bind_param($itemStmt, "is", $shop_id, $selected_cat);
} else {
    $itemStmt = mysqli_prepare($conn, "SELECT * FROM shop_items WHERE shop_id = ? ORDER BY category ASC, item_name ASC");
    mysqli_stmt_bind_param($itemStmt, "i", $shop_id);
}
mysqli_stmt_execute($itemStmt);
$itemsRes = mysqli_stmt_get_result($itemStmt);

$other_shop_in_cart = !empty($_SESSION['cart']) && ($_SESSION['cart_shop_id'] ?? 0) !== $shop_id;
$is_buyer = isset($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'buyer';
?>

<?php if ($other_shop_in_cart): ?>
    <div class="alert alert-error" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
        <span>May laman pa yung cart mo galing sa <strong><?= htmlspecialchars($_SESSION['cart_shop_name']) ?></strong>. Isang stall lang per order—clear muna bago mag-add dito.</span>
        <form action="<?= BASE_URL ?>actions/cart_process.php" method="POST">
            <input type="hidden" name="action" value="clear">
            <input type="hidden" name="redirect" value="<?= BASE_URL ?>buyer/shop_menu.php?shop_id=<?= $shop_id ?>">
            <button type="submit" class="btn btn-danger btn-sm">Clear Cart</button>
        </form>
    </div>
<?php endif; ?>

<!-- ==========================================================================
     shop2 front end applied to the real menu
     (MADE BY ME AND BY RHIAN/shop2-main): shop header · page heading ·
     category chips · menu rows. Every form / query / guard below is the
     original PHP, unchanged — only the markup around it is restyled.
     #shopHeader and #menuGrid are kept because the live-polling script at
     the bottom of this page refreshes exactly those two blocks.
     ========================================================================== -->
<div id="shopHeader">

    <header class="shop-header">
        <div class="wrap shop-header-inner">
            <!-- shop2 branding, with the real stall named on the right -->
            <a class="shop-name" href="<?= BASE_URL ?>buyer/shop_menu.php?shop_id=<?= $shop_id ?>">Kainah Diner</a>
            <p class="shop-where">QCU Canteen<strong><?= htmlspecialchars($shop['shop_name']) ?></strong></p>
        </div>
    </header>

    <div class="wrap page-head">
        <div class="head-row">
            <div>
                <p class="eyebrow">01 / Choose your food</p>
                <h1 class="display" id="menu-title">The menu</h1>
            </div>
            <?php if ($shop['is_open']): ?>
                <span class="open-pill"><span class="dot" aria-hidden="true"></span>Open now</span>
            <?php else: ?>
                <span class="open-pill is-closed"><span class="dot" aria-hidden="true"></span>Closed</span>
            <?php endif; ?>
        </div>
        <p class="lead"><?= htmlspecialchars($shop['description'] ?? '') ?></p>
        <p class="tiny muted">Counter pickup · <?= htmlspecialchars($shop['shop_name']) ?> · QCU Canteen</p>

        <!-- Category Filter (the same server-side links as before) -->
        <nav class="jump" aria-label="Menu categories">
            <a href="?shop_id=<?= $shop_id ?>&category=All" class="<?= $selected_cat === 'All' ? 'is-active' : '' ?>">All</a>
            <?php while ($cat = mysqli_fetch_assoc($catRes)): ?>
                <a href="?shop_id=<?= $shop_id ?>&category=<?= urlencode($cat['category']) ?>"
                   class="<?= $selected_cat === $cat['category'] ? 'is-active' : '' ?>">
                    <?= htmlspecialchars($cat['category']) ?>
                </a>
            <?php endwhile; ?>
        </nav>
    </div>

</div>

<!-- Menu Items -->
<div id="menuGrid" class="wrap menu-grid">
    <?php
    /* items arrive grouped by category, so a new category opens a new section */
    $current_cat = null;
    $photo_slot = 0;
    while ($item = mysqli_fetch_assoc($itemsRes)):
        $is_sold_out = (!$item['is_available'] || $item['stock'] <= 0);

        if ($item['category'] !== $current_cat):
            if ($current_cat !== null): ?>
                </section>
            <?php endif; ?>
            <section class="menu-section">
                <div class="section-head">
                    <h2 class="h2"><?= htmlspecialchars($item['category']) ?></h2>
                </div>
            <?php $current_cat = $item['category'];
        endif;

        /* photo: the four sample shots from the shop2 build, picked by name */
        $name_lc = strtolower($item['item_name']);
        if (strpos($name_lc, 'egg') !== false || strpos($name_lc, 'sisig') !== false || strpos($name_lc, 'siomai') !== false) {
            $photo = 'sisig.jpg';
        } elseif (strpos($name_lc, 'tea') !== false || strpos($name_lc, 'juice') !== false) {
            $photo = 'icetea.jpg';
        } elseif (strpos($name_lc, 'shake') !== false || strpos($name_lc, 'mango') !== false) {
            $photo = 'mangoshake.jpg';
        } else {
            $photo = ($photo_slot++ % 2 === 0) ? 'chicken.jpg' : 'sisig.jpg';
        }
        ?>
        <article class="item<?= $is_sold_out ? ' is-sold-out' : '' ?>">
            <img class="item-img" src="<?= BASE_URL ?>assets/images/<?= $photo ?>"
                 alt="<?= htmlspecialchars($item['item_name']) ?>" loading="lazy">

            <div class="item-body">
                <h3><?= htmlspecialchars($item['item_name']) ?></h3>
                <?php if (!empty($item['description'])): ?>
                    <p class="desc"><?= htmlspecialchars($item['description']) ?></p>
                <?php endif; ?>
                <ul class="tags">
                    <li class="tag"><?= htmlspecialchars($item['category']) ?></li>
                    <?php if ($is_sold_out): ?>
                        <li class="tag tag-best">Sold Out</li>
                    <?php else: ?>
                        <li class="tag"><?= (int) $item['stock'] ?> left</li>
                    <?php endif; ?>
                </ul>
                <p class="price">₱<?= number_format($item['price'], 2) ?></p>
            </div>

            <div class="item-foot">
                <span class="meta"><?= $is_sold_out ? 'Not available right now' : 'Counter pickup · 1 serving' ?></span>

                <div class="control">
                    <?php if (!$shop['is_open']): ?>
                        <button type="button" class="btn btn-outline" disabled>Stall Closed</button>
                    <?php elseif ($is_sold_out): ?>
                        <button type="button" class="btn btn-outline" disabled>Sold Out</button>
                    <?php elseif (!$is_buyer): ?>
                        <!-- Pag hindi pa naka-login, bubuksan agad yung Login/Sign-Up popup -->
                        <button type="button" class="btn btn-primary"
                            onclick="openAuthModal('login', '<?= BASE_URL ?>buyer/shop_menu.php?shop_id=<?= $shop_id ?>')">
                            Add to Cart
                        </button>
                    <?php else: ?>
                        <form action="<?= BASE_URL ?>actions/cart_process.php" method="POST" class="add-form">
                            <input type="hidden" name="action" value="add">
                            <input type="hidden" name="item_id" value="<?= $item['id'] ?>">
                            <input type="hidden" name="shop_id" value="<?= $shop_id ?>">
                            <input type="number" name="quantity" value="1" min="1" max="<?= $item['stock'] ?>" class="qty-input" aria-label="Quantity">
                            <button type="submit" class="btn btn-primary" style="flex:1;">Add to Cart</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </article>
    <?php endwhile; ?>
    <?php if ($current_cat !== null): ?>
        </section>
    <?php endif; ?>
</div>

<div class="wrap">
    <p class="allergy">Food allergy? Ask the stall team about ingredients before ordering.</p>
    <p class="tiny muted">Food images are illustrative.</p>
</div>

<script>
setInterval(() => {
    const grid = document.getElementById('menuGrid');
    if (document.hidden || (grid && grid.contains(document.activeElement) && document.activeElement.tagName === 'INPUT')) {
        return;
    }

    fetch(window.location.href)
        .then(res => res.text())
        .then(html => {
            const doc = new DOMParser().parseFromString(html, 'text/html');

            const freshHeader = doc.getElementById('shopHeader');
            const currentHeader = document.getElementById('shopHeader');
            if (freshHeader && currentHeader && currentHeader.innerHTML !== freshHeader.innerHTML) {
                currentHeader.innerHTML = freshHeader.innerHTML;
            }

            const freshGrid = doc.getElementById('menuGrid');
            if (freshGrid && grid && grid.innerHTML !== freshGrid.innerHTML) {
                grid.innerHTML = freshGrid.innerHTML;
            }
        });
}, 2000);
</script>

<?php include '../includes/footer.php'; ?>
