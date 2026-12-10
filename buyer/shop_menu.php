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

<div id="shopHeader" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:20px;">
    <div>
        <a href="<?= BASE_URL ?>index.php" style="color: var(--primary); font-size:0.9rem;">&larr; Back to Stalls</a>
        <h1 style="margin-top:4px;"><?= htmlspecialchars($shop['shop_name']) ?> Menu</h1>
        <p style="color: var(--muted); font-size:0.92rem;"><?= htmlspecialchars($shop['description']) ?></p>
    </div>
    <div>
        <?php if ($shop['is_open']): ?>
            <span class="badge badge-open" style="font-size:0.9rem; padding:6px 14px;">Open Now</span>
        <?php else: ?>
            <span class="badge badge-closed" style="font-size:0.9rem; padding:6px 14px;">Closed</span>
        <?php endif; ?>
    </div>
</div>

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

<!-- Category Filter -->
<div style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:22px;">
    <a href="?shop_id=<?= $shop_id ?>&category=All" class="btn btn-sm <?= $selected_cat === 'All' ? 'btn-primary' : 'btn-outline' ?>">All</a>
    <?php while ($cat = mysqli_fetch_assoc($catRes)): ?>
        <a href="?shop_id=<?= $shop_id ?>&category=<?= urlencode($cat['category']) ?>"
           class="btn btn-sm <?= $selected_cat === $cat['category'] ? 'btn-primary' : 'btn-outline' ?>">
            <?= htmlspecialchars($cat['category']) ?>
        </a>
    <?php endwhile; ?>
</div>

<!-- Menu Items Grid -->
<div id="menuGrid" class="grid">
    <?php while ($item = mysqli_fetch_assoc($itemsRes)): ?>
        <?php $is_sold_out = (!$item['is_available'] || $item['stock'] <= 0); ?>
        <div class="card" style="display:flex; flex-direction:column; justify-content:space-between; <?= $is_sold_out ? 'opacity:0.7;' : '' ?>">
            <div>
                <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:8px; margin-bottom:6px;">
                    <h3><?= htmlspecialchars($item['item_name']) ?></h3>
                    <?php if ($is_sold_out): ?>
                        <span class="badge badge-closed">Sold Out</span>
                    <?php else: ?>
                        <span class="badge badge-info"><?= $item['stock'] ?> left</span>
                    <?php endif; ?>
                </div>
                <p style="font-size:0.82rem; color: var(--accent); font-weight:600; margin-bottom:6px;">
                    <?= htmlspecialchars($item['category']) ?>
                </p>
                <p style="font-size:0.9rem; color: var(--muted); margin-bottom:14px;">
                    <?= htmlspecialchars($item['description'] ?? '') ?>
                </p>
            </div>

            <div>
                <div style="font-size:1.15rem; font-weight:800; color: var(--primary); margin-bottom:12px;">
                    ₱<?= number_format($item['price'], 2) ?>
                </div>

                <?php if (!$shop['is_open']): ?>
                    <button type="button" class="btn btn-outline" style="width:100%;" disabled>Stall Closed</button>
                <?php elseif ($is_sold_out): ?>
                    <button type="button" class="btn btn-outline" style="width:100%;" disabled>Sold Out</button>
                <?php elseif (!$is_buyer): ?>
                    <!-- Pag hindi pa naka-login, bubuksan agad yung Login/Sign-Up popup -->
                    <button type="button" class="btn btn-primary" style="width:100%;"
                        onclick="openAuthModal('login', '<?= BASE_URL ?>buyer/shop_menu.php?shop_id=<?= $shop_id ?>')">
                        Add to Cart
                    </button>
                <?php else: ?>
                    <form action="<?= BASE_URL ?>actions/cart_process.php" method="POST" style="display:flex; gap:8px;">
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="item_id" value="<?= $item['id'] ?>">
                        <input type="hidden" name="shop_id" value="<?= $shop_id ?>">
                        <input type="number" name="quantity" value="1" min="1" max="<?= $item['stock'] ?>" class="form-control" style="width:72px; text-align:center;">
                        <button type="submit" class="btn btn-primary" style="flex:1;">Add to Cart</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    <?php endwhile; ?>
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