<?php
require_once '../includes/dbh.php';
/** @var mysqli $conn */

// Seller-only guard (same as every other seller page in the main system)
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'seller') {
    $_SESSION['error'] = "Seller access only.";
    header("Location: " . BASE_URL . "index.php");
    exit;
}

$shop_id = (int)$_SESSION['shop_id'];
$filterStatus = $_GET['status'] ?? 'all';
$feedbackMsg = '';
$feedbackType = 'ready';

// The save now redirects back to the changed row (see below), so the message is
// carried in a one-shot session flash instead of being printed straight away.
if (!empty($_SESSION['stock_flash'])) {
    $feedbackMsg = (string)$_SESSION['stock_flash'];
    $feedbackType = (string)($_SESSION['stock_flash_type'] ?? 'ready');
    unset($_SESSION['stock_flash'], $_SESSION['stock_flash_type']);
}

// Row that was just changed: highlight it + scroll target for the redirect below
$updatedItemId = (int)($_GET['updated'] ?? 0);

// Handle Stock Update / Quick Restock
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['item_id'])) {
    $itemId = (int)$_POST['item_id'];
    $action = $_POST['stock_action'] ?? 'set';

    // Fetch current stock first so quick-add deltas stay safe
    // (main schema: shop_items.id, not the other system's shop_items.item_id)
    $checkStmt = mysqli_prepare($conn, "SELECT stock, item_name FROM shop_items WHERE id = ? AND shop_id = ?");
    mysqli_stmt_bind_param($checkStmt, "ii", $itemId, $shop_id);
    mysqli_stmt_execute($checkStmt);
    $currentItem = mysqli_fetch_assoc(mysqli_stmt_get_result($checkStmt));

    if ($currentItem) {
        $currentStock = (int)$currentItem['stock'];

        if ($action === 'add1') {
            $newStock = $currentStock + 1;
        } elseif ($action === 'add5') {
            $newStock = $currentStock + 5;
        } elseif ($action === 'add10') {
            $newStock = $currentStock + 10;
        } else {
            $newStock = max(0, (int)($_POST['stock_value'] ?? $currentStock));
        }

        // Auto-toggle availability: 0 stock = not available, anything above = available
        // (the main schema always has shop_items.is_available, so no SHOW COLUMNS probe is needed)
        $isAvail = $newStock > 0 ? 1 : 0;
        $updStmt = mysqli_prepare($conn, "UPDATE shop_items SET stock = ?, is_available = ? WHERE id = ? AND shop_id = ?");
        mysqli_stmt_bind_param($updStmt, "iiii", $newStock, $isAvail, $itemId, $shop_id);

        if (mysqli_stmt_execute($updStmt)) {
            $feedbackMsg = "Updated stock for " . htmlspecialchars($currentItem['item_name']) . " to {$newStock}.";
            $feedbackType = $newStock === 0 ? 'danger' : ($newStock <= 5 ? 'warn' : 'ready');

            // WHY THE QUICK BUTTONS LOOKED DEAD: the list is sorted by stock, so the
            // item you just changed jumps elsewhere and the reload lands at the top.
            // Store the message, then post/redirect/get straight to that row's anchor.
            $_SESSION['stock_flash'] = $feedbackMsg;
            $_SESSION['stock_flash_type'] = $feedbackType;
            header("Location: " . BASE_URL . "seller/stock.php?" . http_build_query([
                'status'  => $filterStatus,
                'updated' => $itemId,
            ]) . "#row-" . $itemId);
            exit;
        } else {
            $feedbackMsg = "Hindi na-update ang stock. Pakicheck ang query.";
            $feedbackType = 'danger';
        }
    }
}

// Fetch all items for current shop for KPIs & filtering
$sql = "SELECT * FROM shop_items WHERE shop_id = ? ORDER BY stock ASC, item_name ASC";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $shop_id);
mysqli_stmt_execute($stmt);
$allItems = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

$lowStockThreshold = 5;
$totalItems = count($allItems);
$lowStockCount = 0;
$outOfStockCount = 0;
$filteredItems = [];

foreach ($allItems as $item) {
    $stockVal = (int)($item['stock'] ?? 0);
    if ($stockVal <= 0) {
        $outOfStockCount++;
    } elseif ($stockVal <= $lowStockThreshold) {
        $lowStockCount++;
    }

    if ($filterStatus === 'low' && ($stockVal <= 0 || $stockVal > $lowStockThreshold)) {
        continue;
    }
    if ($filterStatus === 'out' && $stockVal > 0) {
        continue;
    }
    $filteredItems[] = $item;
}

$page_title = "Stock Management - " . $_SESSION['shop_name'];
$extra_css = ['css/seller-stats.css']; // page styles ported from cost_statistics
include '../includes/navbar.php';
?>

<div class="stats-page container page-wrap">
    <section class="top-bar">
        <div class="title-group">
            <div class="eyebrow">STALL #<?= $shop_id ?> • INVENTORY TRACKER</div>
            <h1>Stock Overview</h1>
            <p class="text-muted">Low-stock alert threshold: <strong><?= $lowStockThreshold ?> servings</strong> or less</p>
        </div>

        <div class="filter-inline">
            <a href="?status=all" class="filter-btn <?= $filterStatus === 'all' ? 'is-active' : '' ?>">
                All Items (<?= $totalItems ?>)
            </a>
            <a href="?status=low" class="filter-btn <?= $filterStatus === 'low' ? 'is-active-blue' : '' ?>">
                Low Stock (<?= $lowStockCount ?>)
            </a>
            <a href="?status=out" class="filter-btn <?= $filterStatus === 'out' ? 'is-active' : '' ?>">
                Out of Stock (<?= $outOfStockCount ?>)
            </a>
        </div>
    </section>

    <?php if ($feedbackMsg !== ''): ?>
        <?php
            $bannerStyle = $feedbackType === 'danger'
                ? 'background: #fee2e2; color: #991b1b;'      // unified: .badge-danger hexes (was #FDECEC/#991B1B)
                : ($feedbackType === 'warn'
                    ? 'background: #fef3c7; color: #92400e;'  // unified: .badge-warning hexes (was #FEF3C7/#92400E)
                    : 'background: #dcfce7; color: #166534;'); // unified: .badge-completed hexes (was #E6F6EC/#15693B)
        ?>
        <div class="alert-banner" style="<?= $bannerStyle ?>">
            <?= $feedbackMsg ?>
        </div>
    <?php endif; ?>

    <section class="kpi-grid">
        <div class="card-red-blue kpi-mini">
            <div class="mono-label">TOTAL MENU ITEMS</div>
            <div class="kpi-value"><?= $totalItems ?></div>
        </div>
        <div class="card-red-blue card-blue-accent kpi-mini">
            <div class="mono-label">LOW STOCK (&le; <?= $lowStockThreshold ?>)</div>
            <div class="kpi-value"><?= $lowStockCount ?></div>
        </div>
        <div class="card-red-blue kpi-mini">
            <div class="mono-label">OUT OF STOCK</div>
            <div class="kpi-value"><?= $outOfStockCount ?></div>
        </div>
    </section>

    <section class="card" style="padding: 16px;">
        <div class="mono-label">LIVE ITEM INVENTORY</div>
        <h3>Item Stock Levels</h3>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Dish / Item</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Current Stock</th>
                        <th>Stock Status</th>
                        <th>Quick Adjust</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($filteredItems)): ?>
                        <tr>
                            <td colspan="6" class="text-muted">No items found for this filter.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($filteredItems as $item): ?>
                            <?php
                                $stockVal = (int)($item['stock'] ?? 0);
                                $priceVal = (float)($item['price'] ?? 0);
                                $catVal = $item['category'] ?? 'General';

                                if ($stockVal <= 0) {
                                    $badgeClass = 'badge-closed';
                                    $statusLabel = 'Sold Out';
                                } elseif ($stockVal <= $lowStockThreshold) {
                                    $badgeClass = 'badge-pending';
                                    $statusLabel = 'Low Stock';
                                } else {
                                    $badgeClass = 'badge-ready';
                                    $statusLabel = 'In Stock';
                                }
                            ?>
                            <tr id="row-<?= (int)$item['id'] ?>"<?= $updatedItemId === (int)$item['id'] ? ' class="is-updated"' : '' ?>>
                                <td><strong><?= htmlspecialchars($item['item_name']) ?></strong></td>
                                <td><span class="badge badge-blue"><?= htmlspecialchars($catVal) ?></span></td>
                                <td>₱<?= number_format($priceVal, 2) ?></td>
                                <td><strong><?= $stockVal ?></strong></td>
                                <td><span class="badge <?= $badgeClass ?>"><?= $statusLabel ?></span></td>
                                <td>
                                    <form method="POST" class="stock-controls">
                                        <input type="hidden" name="item_id" value="<?= (int)$item['id'] ?>">
                                        <input type="number" name="stock_value" min="0" value="<?= $stockVal ?>" class="stock-num-input" aria-label="Set stock">
                                        <button type="submit" name="stock_action" value="set" class="btn btn-primary" style="padding: 5px 10px; font-size: 0.78rem;">Save</button>
                                        <button type="submit" name="stock_action" value="add1" class="mini-btn">+1</button>
                                        <button type="submit" name="stock_action" value="add5" class="mini-btn">+5</button>
                                        <button type="submit" name="stock_action" value="add10" class="mini-btn">+10</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<?php include '../includes/footer.php'; ?>
