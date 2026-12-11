<?php
require_once '../includes/dbh.php';
/** @var mysqli $conn */

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'seller') {
    $_SESSION['error'] = "Seller access only.";
    header("Location: " . BASE_URL . "index.php");
    exit;
}

$shop_id = (int)$_SESSION['shop_id'];
$filter = $_GET['status'] ?? 'All';

$shopRes = mysqli_query($conn, "SELECT * FROM shops WHERE id = " . $shop_id);
$shop = mysqli_fetch_assoc($shopRes);

if ($filter !== 'All') {
    $stmt = mysqli_prepare($conn, "SELECT o.*, u.full_name AS buyer_name, u.email AS buyer_email FROM orders o JOIN users u ON o.buyer_id = u.id WHERE o.shop_id = ? AND o.order_status = ? ORDER BY o.created_at DESC");
    mysqli_stmt_bind_param($stmt, "is", $shop_id, $filter);
} else {
    $stmt = mysqli_prepare($conn, "SELECT o.*, u.full_name AS buyer_name, u.email AS buyer_email FROM orders o JOIN users u ON o.buyer_id = u.id WHERE o.shop_id = ? ORDER BY o.created_at DESC");
    mysqli_stmt_bind_param($stmt, "i", $shop_id);
}
mysqli_stmt_execute($stmt);
$ordersRes = mysqli_stmt_get_result($stmt);

// Items per order for the "Items" column (one query for the whole page, not one per row)
$items_by_order = [];
$itemsStmt = mysqli_prepare($conn, "
    SELECT oi.order_id, GROUP_CONCAT(CONCAT(oi.item_name, ' x', oi.quantity) ORDER BY oi.id SEPARATOR ', ') AS items
    FROM order_items oi
    JOIN orders o ON o.id = oi.order_id
    WHERE o.shop_id = ?
    GROUP BY oi.order_id
");
mysqli_stmt_bind_param($itemsStmt, "i", $shop_id);
mysqli_stmt_execute($itemsStmt);
$itemsRes = mysqli_stmt_get_result($itemsStmt);
while ($itemsRow = mysqli_fetch_assoc($itemsRes)) {
    $items_by_order[(int)$itemsRow['order_id']] = $itemsRow['items'];
}

$page_title = "Seller Orders - " . $shop['shop_name'];
$extra_css = ['css/seller-orders.css']; // table styles ported from the Order mockup
include '../includes/navbar.php';

$statuses = ['All', 'Pending', 'Preparing', 'Ready', 'Completed', 'Cancelled'];
?>

<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:20px;">
    <div>
        <!-- white text for readability over the photo background -->
        <h1 style="color: #fff; text-shadow: 0 2px 8px rgba(0,0,0,0.45);"><?= htmlspecialchars($shop['shop_name']) ?> - Orders</h1>
        <p style="color: rgba(255,255,255,0.92); text-shadow: 0 1px 6px rgba(0,0,0,0.45); font-size:0.9rem;">Kusang nag-aupdate ito every 5 seconds kapag may bagong order.</p>
    </div>

    <form action="<?= BASE_URL ?>actions/seller_process.php" method="POST">
        <input type="hidden" name="action" value="toggle_shop">
        <button type="submit" class="btn <?= $shop['is_open'] ? 'btn-success' : 'btn-danger' ?> btn-sm">
            Stall Status: <?= $shop['is_open'] ? 'OPEN (Click to Close)' : 'CLOSED (Click to Open)' ?>
        </button>
    </form>
</div>

<!-- Status Filter Tabs -->
<div style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:20px;">
    <?php foreach ($statuses as $st): ?>
        <a href="?status=<?= $st ?>" class="btn btn-sm <?= $filter === $st ? 'btn-primary' : 'btn-outline' ?>">
            <?= $st ?>
        </a>
    <?php endforeach; ?>
</div>

<!-- Orders table (layout ported from the Order mockup: ID / Date / Customer / Items / Total / Status / Action) -->
<div id="sellerOrdersContainer">
    <section class="orders-panel">

        <div class="panel-heading">
            <h1>Customer Orders (<span id="orderCount"><?= (int) mysqli_num_rows($ordersRes) ?></span>)</h1>

            <!-- Search stays purely client-side: it only hides rows, never touches the database -->
            <label class="search-wrap">
                <span aria-hidden="true">⌕</span>
                <input id="searchInput" type="search" placeholder="Search orders..." aria-label="Search orders">
            </label>
        </div>

        <?php if (mysqli_num_rows($ordersRes) === 0): ?>
            <p style="color:#8a7c6d; padding:12px 0;">Walang orders sa filter na ito.</p>
        <?php else: ?>
            <div class="table-scroll">
                <table class="orders-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Date</th>
                            <th>Customer</th>
                            <th>Items</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody id="orderRows">
                        <?php while ($order = mysqli_fetch_assoc($ordersRes)): ?>
                            <?php
                            /* row colour follows the real status (Pending / Preparing / Ready / Completed / Cancelled) */
                            $row_class = 'status-' . strtolower($order['order_status']);
                            ?>
                            <tr class="<?= $row_class ?>">
                                <!-- ID = the printable order code, so the seller reads the same code as the buyer -->
                                <td><?= htmlspecialchars($order['order_code']) ?></td>

                                <td class="date-cell">
                                    <?= date('F j, Y', strtotime($order['created_at'])) ?><br>
                                    <?= date('g:i A', strtotime($order['created_at'])) ?>
                                </td>

                                <td class="customer-cell">
                                    <strong><?= htmlspecialchars($order['buyer_name']) ?></strong>
                                    <span><?= htmlspecialchars($order['buyer_email']) ?></span>
                                </td>

                                <td class="items-cell">
                                    <?= htmlspecialchars($items_by_order[(int)$order['id']] ?? '—') ?>
                                </td>

                                <td class="total-cell">
                                    ₱<?= number_format($order['total_amount'], 2) ?>
                                </td>

                                <td>
                                    <!-- Changing the dropdown submits the same update_order_status action the buttons used -->
                                    <form action="<?= BASE_URL ?>actions/seller_process.php" method="POST">
                                        <input type="hidden" name="action" value="update_order_status">
                                        <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                                        <select class="status-select" name="new_status" aria-label="Order status"
                                            onchange="if (this.value === 'Cancelled' &amp;&amp; !confirm('Cancel this order?')) { this.value = '<?= htmlspecialchars($order['order_status']) ?>'; return; } this.form.submit();">
                                            <?php foreach (['Pending', 'Preparing', 'Ready', 'Completed', 'Cancelled'] as $stOpt): ?>
                                                <option value="<?= $stOpt ?>"<?= $order['order_status'] === $stOpt ? ' selected' : '' ?>><?= $stOpt ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </form>

                                    <!-- payment state + the extra seller actions kept from the main system -->
                                    <div class="row-links">
                                        <span class="badge <?= statusBadge($order['payment_status']) ?>" style="font-size:11px;">
                                            <?= htmlspecialchars($order['payment_method']) ?>: <?= htmlspecialchars($order['payment_status']) ?>
                                        </span>
                                        <?php if (!empty($order['payment_proof'])): ?>
                                            <a href="<?= BASE_URL ?>uploads/proofs/<?= htmlspecialchars($order['payment_proof']) ?>" target="_blank" class="btn btn-outline btn-sm">View Proof</a>
                                        <?php endif; ?>
                                        <?php if ($order['payment_status'] !== 'Paid' && $order['order_status'] !== 'Cancelled'): ?>
                                            <form action="<?= BASE_URL ?>actions/seller_process.php" method="POST">
                                                <input type="hidden" name="action" value="verify_payment">
                                                <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                                                <button type="submit" class="btn btn-success btn-sm">Mark as Paid</button>
                                            </form>
                                        <?php endif; ?>
                                        <a href="<?= BASE_URL ?>seller/order_receipt.php?order_id=<?= (int)$order['id'] ?>" class="btn btn-outline btn-sm">Print Receipt</a>
                                    </div>
                                </td>

                                <td>
                                    <!-- Delete: real backend action (shop-scoped) with confirm, like the mockup -->
                                    <form action="<?= BASE_URL ?>actions/seller_process.php" method="POST"
                                        onsubmit="return confirm('Are you sure you want to delete this order?');">
                                        <input type="hidden" name="action" value="delete_order">
                                        <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                                        <button class="delete-btn" type="submit">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

            <p class="table-note">QCU C.O.S.T.</p>
        <?php endif; ?>

    </section>
</div>

<script>
// Search box: hides rows that do not contain the typed text (purely client-side, like the mockup)
const ordersSearch = document.getElementById('searchInput');
const orderRowsBody = document.getElementById('orderRows');
if (ordersSearch && orderRowsBody) {
    ordersSearch.addEventListener('input', function () {
        const searchText = ordersSearch.value.toLowerCase().trim();
        orderRowsBody.querySelectorAll('tr').forEach(function (row) {
            row.style.display = row.textContent.toLowerCase().includes(searchText) ? '' : 'none';
        });
    });
}

// Auto-refresh ng orders list every 5 seconds para makita agad ang bagong orders
setInterval(() => {
    if (document.hidden) return;
    // skip the refresh while the seller is typing in the search box or choosing a status
    const active = document.activeElement;
    if (active && (active.tagName === 'INPUT' || active.tagName === 'SELECT')) return;
    fetch(window.location.href)
        .then(res => res.text())
        .then(html => {
            const doc = new DOMParser().parseFromString(html, 'text/html');
            const fresh = doc.getElementById('sellerOrdersContainer');
            const current = document.getElementById('sellerOrdersContainer');
            if (fresh && current && current.innerHTML !== fresh.innerHTML) {
                current.innerHTML = fresh.innerHTML;
            }
        });
}, 2000);
</script>

<?php include '../includes/footer.php'; ?>