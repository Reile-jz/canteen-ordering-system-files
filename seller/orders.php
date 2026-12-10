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
    $stmt = mysqli_prepare($conn, "SELECT o.*, u.full_name AS buyer_name FROM orders o JOIN users u ON o.buyer_id = u.id WHERE o.shop_id = ? AND o.order_status = ? ORDER BY o.created_at DESC");
    mysqli_stmt_bind_param($stmt, "is", $shop_id, $filter);
} else {
    $stmt = mysqli_prepare($conn, "SELECT o.*, u.full_name AS buyer_name FROM orders o JOIN users u ON o.buyer_id = u.id WHERE o.shop_id = ? ORDER BY o.created_at DESC");
    mysqli_stmt_bind_param($stmt, "i", $shop_id);
}
mysqli_stmt_execute($stmt);
$ordersRes = mysqli_stmt_get_result($stmt);

$page_title = "Seller Orders - " . $shop['shop_name'];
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

<div id="sellerOrdersContainer">
    <?php if (mysqli_num_rows($ordersRes) === 0): ?>
        <div class="card" style="text-align:center; padding:40px;">
            <p style="color:var(--muted);">Walang orders sa filter na ito.</p>
        </div>
    <?php else: ?>
        <div style="display:flex; flex-direction:column; gap:16px;">
            <?php while ($order = mysqli_fetch_assoc($ordersRes)): ?>
                <div class="card">
                    <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:12px; margin-bottom:12px;">
                        <div>
                            <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                                <h3><?= htmlspecialchars($order['order_code']) ?></h3>
                                <span class="badge <?= statusBadge($order['order_status']) ?>">
                                    <?= htmlspecialchars($order['order_status']) ?>
                                </span>
                                <span class="badge <?= statusBadge($order['payment_status']) ?>">
                                    <?= htmlspecialchars($order['payment_method']) ?>: <?= htmlspecialchars($order['payment_status']) ?>
                                </span>
                            </div>
                            <p style="font-size:0.9rem; color:var(--muted); margin-top:4px;">
                                Buyer: <strong><?= htmlspecialchars($order['buyer_name']) ?></strong> &bull;
                                Pickup: <strong><?= date('h:i A', strtotime($order['pickup_time'])) ?></strong> &bull;
                                Total: <strong style="color:var(--primary);">₱<?= number_format($order['total_amount'], 2) ?></strong>
                            </p>
                        </div>

                        <div style="display:flex; gap:8px; flex-wrap:wrap;">
                            <?php if (!empty($order['payment_proof'])): ?>
                                <a href="<?= BASE_URL ?>uploads/proofs/<?= htmlspecialchars($order['payment_proof']) ?>" target="_blank" class="btn btn-outline btn-sm">
                                    View Proof
                                </a>
                            <?php endif; ?>

                            <?php if ($order['payment_status'] !== 'Paid' && $order['order_status'] !== 'Cancelled'): ?>
                                <form action="<?= BASE_URL ?>actions/seller_process.php" method="POST">
                                    <input type="hidden" name="action" value="verify_payment">
                                    <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                    <button type="submit" class="btn btn-success btn-sm">Mark as Paid</button>
                                </form>
                            <?php endif; ?>

                            <a href="<?= BASE_URL ?>seller/order_receipt.php?order_id=<?= $order['id'] ?>" class="btn btn-outline btn-sm">
                                Print Receipt
                            </a>
                        </div>
                    </div>

                    <div style="display:flex; gap:8px; flex-wrap:wrap; border-top:1px solid var(--border); padding-top:12px;">
                        <?php if ($order['order_status'] === 'Pending'): ?>
                            <form action="<?= BASE_URL ?>actions/seller_process.php" method="POST">
                                <input type="hidden" name="action" value="update_order_status">
                                <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                <input type="hidden" name="new_status" value="Preparing">
                                <button type="submit" class="btn btn-primary btn-sm">Move to Preparing</button>
                            </form>
                            <form action="<?= BASE_URL ?>actions/seller_process.php" method="POST" onsubmit="return confirm('Cancel this order?');">
                                <input type="hidden" name="action" value="update_order_status">
                                <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                <input type="hidden" name="new_status" value="Cancelled">
                                <button type="submit" class="btn btn-danger btn-sm">Cancel Order</button>
                            </form>
                        <?php elseif ($order['order_status'] === 'Preparing'): ?>
                            <form action="<?= BASE_URL ?>actions/seller_process.php" method="POST">
                                <input type="hidden" name="action" value="update_order_status">
                                <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                <input type="hidden" name="new_status" value="Ready">
                                <button type="submit" class="btn btn-primary btn-sm">Mark as Ready for Pickup</button>
                            </form>
                        <?php elseif ($order['order_status'] === 'Ready'): ?>
                            <form action="<?= BASE_URL ?>actions/seller_process.php" method="POST">
                                <input type="hidden" name="action" value="update_order_status">
                                <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                <input type="hidden" name="new_status" value="Completed">
                                <button type="submit" class="btn btn-success btn-sm">Mark as Completed</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php endif; ?>
</div>

<script>
// Auto-refresh ng orders list every 5 seconds para makita agad ang bagong orders
setInterval(() => {
    if (document.hidden) return;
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