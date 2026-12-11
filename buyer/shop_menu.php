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

// Dito chine-check kung sarado yung shop; pag closed, bawal pumasok at ibabalik sa Home.
if (!$shop['is_open']) {
    $_SESSION['error'] = "This shop is currently closed. Please try again later.";
    header("Location: " . BASE_URL . "index.php");
    exit;
}

$page_title = $shop['shop_name'] . " Menu - QCU C.O.S.T.";
/* the shop2 front-end stylesheet, loaded for this page only */
$extra_css = ['css/shop.css'];
/* shop2's own navbar (Overview · Menu · Checkout · Log-in · cart) */
$nav_context = 'shop';
/* pass current shop id to the navbar so Checkout links keep the active stall */
$nav_shop_id = $shop_id;

/* Adding to the cart sends the buyer back to this page with a flash message
   (actions/cart_process.php always redirects to shop_menu.php?shop_id=N).
   Read the flash flag here, before navbar.php prints and clears it, so the
   page can reopen on the menu instead of bouncing to the overview. */
$nav_from_action = !empty($_SESSION['success']) || !empty($_SESSION['error']);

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

/* the other real stalls, shown in the overview's "More canteen shops" block */
$otherShopsStmt = mysqli_prepare($conn, "SELECT id, shop_name, is_open FROM shops WHERE id <> ? ORDER BY id ASC");
mysqli_stmt_bind_param($otherShopsStmt, "i", $shop_id);
mysqli_stmt_execute($otherShopsStmt);
$otherShopsRes = mysqli_stmt_get_result($otherShopsStmt);

/* which view opens first: the menu when a category link was followed or when
   we just came back from a cart action, otherwise shop2's overview */
$start_view = ($selected_cat !== 'All' || $nav_from_action) ? 'menu' : 'overview';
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
     shop2 front end applied to the real shop
     (MADE BY ME AND BY RHIAN/shop2-main): Overview first, then the real menu.
     Every form / query / guard below is the original PHP, unchanged — only the
     markup around it is restyled. The Overview/Menu views are switched by
     js/shop.js through #overview / #menu, exactly like the shop2 build.
     #shopHeader and #menuGrid are kept because the live-polling script at the
     bottom of this page refreshes exactly those two blocks.
     ========================================================================== -->
<div id="shopHeader">

    <header class="shop-header">
        <div class="wrap shop-header-inner">
            <!-- shop2 branding, with the real stall pinned on the right -->
            <a class="shop-name" href="#overview">Kainah Diner</a>
            <p class="shop-where">QCU Canteen<strong><?= htmlspecialchars($shop['shop_name']) ?></strong></p>
        </div>
    </header>

</div>

<!-- Nilagyan natin ng data-shop-open para mabasa ng polling kung biglang nagsara yung stall -->
<div class="shop-views" data-start-view="<?= $start_view ?>" data-shop-open="<?= (int)$shop['is_open'] ?>">

    <!-- ---------------------------------------------------------------
         VIEW: OVERVIEW (shop2's first screen)
         --------------------------------------------------------------- -->
    <section class="view <?= $start_view === 'overview' ? 'is-active' : '' ?>" id="view-overview" data-view="overview">

        <div class="wrap overview-grid">
            <div class="overview-copy">
                <div class="overview-top">
                    <p class="eyebrow">Your campus lunch stop</p>
                    <?php if ($shop['is_open']): ?>
                        <span id="overviewOpenPill" class="open-pill"><span class="dot" aria-hidden="true"></span>Open now</span>
                    <?php else: ?>
                        <span id="overviewOpenPill" class="open-pill is-closed"><span class="dot" aria-hidden="true"></span>Closed</span>
                    <?php endif; ?>
                </div>
                <h1 class="display">Good food. Between classes.</h1>
                <p class="lead"><?= htmlspecialchars($shop['description'] ?? '') ?> Order ahead, then show your order number at the counter when you pick up.</p>
            </div>

            <figure class="overview-photo">
                <img src="<?= BASE_URL ?>assets/images/chicken.jpg" alt="Fried chicken meal with rice and gravy">
            </figure>

            <div class="facts">
                <div class="fact-row">
                    <div><p class="label">Canteen hours</p><p class="fact">6:00 AM–9:00 PM</p></div>
                    <div><p class="label">Average prep</p><p class="fact">10 minutes</p></div>
                </div>
                <div class="fact-row counter-row">
                    <div><p class="label">Find your counter</p><p class="fact fact-light">Main Canteen – Stall <?= (int) $shop_id ?></p></div>
                    <span class="big-num" aria-hidden="true"><?= str_pad((string) $shop_id, 2, '0', STR_PAD_LEFT) ?></span>
                </div>
            </div>

            <div class="cta">
                <h2 class="h2">Less waiting. More eating.</h2>
                <p class="muted">Choose your meal → Place your order → Pay at the counter. Keep your order number handy for pickup.</p>
                <a class="btn btn-primary btn-wide" href="#menu"><span>Explore the menu</span><span aria-hidden="true">→</span></a>
            </div>
        </div>

        <div class="wrap about-grid">
            <figure class="canteen-photo">
                <img src="<?= BASE_URL ?>assets/images/canteen2.jpg" alt="Students seated in the QCU canteen" loading="lazy">
            </figure>

            <section class="contact" id="contact">
                <p class="eyebrow">Get in touch</p>
                <h2 class="h2">Contact us</h2>
                <ul class="contact-list">
                    <li><span class="label">Phone</span><a href="tel:+633456786767">+63 345 678 6767</a></li>
                    <li><span class="label">Email</span><a href="mailto:costcanteen@gmail.com">costcanteen@gmail.com</a></li>
                    <li><span class="label">Counter</span><span>Main Canteen – Stall <?= (int) $shop_id ?></span></li>
                </ul>
            </section>
        </div>

        <div class="wrap" id="otherShopsBox">
            <?php if (mysqli_num_rows($otherShopsRes) > 0): ?>
                <section class="more-shops">
                    <h2 class="h2">More canteen shops</h2>
                    <div class="shop-options">
                        <?php while ($other = mysqli_fetch_assoc($otherShopsRes)): ?>
                            <?php if ($other['is_open']): ?>
                                <a href="<?= BASE_URL ?>buyer/shop_menu.php?shop_id=<?= (int) $other['id'] ?>">
                                    <span class="label">Shop #<?= (int) $other['id'] ?></span>
                                    <h3><?= htmlspecialchars($other['shop_name']) ?></h3>
                                    <span class="soon">Open now</span>
                                </a>
                            <?php else: ?>
                                <!-- Saradong stall: hindi clickable para hindi makapasok ang buyer -->
                                <div style="opacity:0.6; cursor:not-allowed; padding:18px; border:1px solid var(--border); border-radius:12px;">
                                    <span class="label">Shop #<?= (int) $other['id'] ?></span>
                                    <h3><?= htmlspecialchars($other['shop_name']) ?></h3>
                                    <span class="soon is-closed">Closed</span>
                                </div>
                            <?php endif; ?>
                        <?php endwhile; ?>
                    </div>
                </section>
            <?php endif; ?>
            <p class="preview-note">Food images are illustrative.</p>
        </div>

    </section>


    <!-- ---------------------------------------------------------------
         VIEW: MENU (the real menu, unchanged backend)
         --------------------------------------------------------------- -->
    <section class="view <?= $start_view === 'menu' ? 'is-active' : '' ?>" id="view-menu" data-view="menu">

        <div class="wrap page-head">
            <div class="head-row">
                <div>
                    <p class="eyebrow">01 / Choose your food</p>
                    <h1 class="display" id="menu-title">The menu</h1>
                </div>
                <?php if ($shop['is_open']): ?>
                    <span id="menuOpenPill" class="open-pill"><span class="dot" aria-hidden="true"></span>Open now</span>
                <?php else: ?>
                    <span id="menuOpenPill" class="open-pill is-closed"><span class="dot" aria-hidden="true"></span>Closed</span>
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

                /* use seller-uploaded dish image when present, otherwise fall back to sample shots */
                $uploaded_img = (!empty($item['image']) && file_exists(__DIR__ . '/../uploads/dishes/' . $item['image']))
                    ? ('uploads/dishes/' . $item['image'])
                    : null;
                if ($uploaded_img === null) {
                    $name_lc = strtolower($item['item_name']);
                    if (strpos($name_lc, 'egg') !== false || strpos($name_lc, 'sisig') !== false || strpos($name_lc, 'siomai') !== false) {
                        $photo = 'assets/images/sisig.jpg';
                    } elseif (strpos($name_lc, 'tea') !== false || strpos($name_lc, 'juice') !== false) {
                        $photo = 'assets/images/icetea.jpg';
                    } elseif (strpos($name_lc, 'shake') !== false || strpos($name_lc, 'mango') !== false) {
                        $photo = 'assets/images/mangoshake.jpg';
                    } else {
                        $photo = ($photo_slot++ % 2 === 0) ? 'assets/images/chicken.jpg' : 'assets/images/sisig.jpg';
                    }
                } else {
                    $photo = $uploaded_img;
                }
                ?>
                <article class="item<?= $is_sold_out ? ' is-sold-out' : '' ?>">
                    <img class="item-img" src="<?= BASE_URL . htmlspecialchars($photo) ?>"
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

    </section>

</div>

<script src="<?= BASE_URL ?>js/shop.js"></script>

<script>
setInterval(() => {
    const grid = document.getElementById('menuGrid');
    if (document.hidden || (grid && grid.contains(document.activeElement) && document.activeElement.tagName === 'INPUT')) {
        return;
    }

    fetch(window.location.href)
        .then(res => {
            // Pag na-redirect na sa index.php kasi sarado yung shop, sundan na agad papuntang Home
            if (res.redirected && res.url.includes('index.php')) {
                window.location.href = '<?= BASE_URL ?>index.php?shop_closed=1';
                return null;
            }
            return res.text();
        })
        .then(html => {
            if (!html) return;
            const doc = new DOMParser().parseFromString(html, 'text/html');

            const freshShell = doc.querySelector('.shop-views');
            if (freshShell && freshShell.dataset.shopOpen === '0') {
                window.location.href = '<?= BASE_URL ?>index.php?shop_closed=1';
                return;
            }

            const freshHeader = doc.getElementById('shopHeader');
            const currentHeader = document.getElementById('shopHeader');
            if (freshHeader && currentHeader && currentHeader.innerHTML !== freshHeader.innerHTML) {
                currentHeader.innerHTML = freshHeader.innerHTML;
            }

            ['overviewOpenPill', 'menuOpenPill', 'otherShopsBox', 'menuGrid'].forEach(id => {
                const fresh = doc.getElementById(id);
                const current = document.getElementById(id);
                if (fresh && current && current.innerHTML !== fresh.innerHTML) {
                    current.innerHTML = fresh.innerHTML;
                }
            });
        });
}, 2000);
</script>

<?php include '../includes/footer.php'; ?>
