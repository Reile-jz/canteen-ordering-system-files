<?php
require_once '../includes/dbh.php';
/** @var mysqli $conn */

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'buyer') {
    $_SESSION['error'] = "Mag-login muna para makita yung orders mo.";
    header("Location: " . BASE_URL . "index.php");
    exit;
}

$buyer_id = (int)$_SESSION['user_id'];
$page_title = "My Orders - QCU C.O.S.T.";
include '../includes/navbar.php';

$stmt = mysqli_prepare($conn, "
    SELECT o.*, s.shop_name 
    FROM orders o 
    JOIN shops s ON o.shop_id = s.id 
    WHERE o.buyer_id = ? 
    ORDER BY o.created_at DESC
");
mysqli_stmt_bind_param($stmt, "i", $buyer_id);
mysqli_stmt_execute($stmt);
$ordersRes = mysqli_stmt_get_result($stmt);
?>

<!-- white text for readability over the photo background -->
<h1 style="margin-bottom:20px; color: #fff; text-shadow: 0 2px 8px rgba(0,0,0,0.45);">My Orders</h1>

<div id="ordersContainer">
    <?php if (mysqli_num_rows($ordersRes) === 0): ?>
        <div class="card" style="text-align:center; padding:40px;">
            <p style="color: var(--muted); margin-bottom:14px;">Wala ka pang orders.</p>
            <a href="<?= BASE_URL ?>index.php" class="btn btn-primary">Order Now</a>
        </div>
    <?php else: ?>
        <div style="display:flex; flex-direction:column; gap:16px;">
            <?php while ($order = mysqli_fetch_assoc($ordersRes)): ?>
                <div class="card" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:14px;">
                    <div>
                        <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap; margin-bottom:6px;">
                            <h3><?= htmlspecialchars($order['order_code']) ?></h3>
                            <!-- Magkakaibang kulay per status -->
                            <span class="badge <?= statusBadge($order['order_status']) ?>">
                                <?= htmlspecialchars($order['order_status']) ?>
                            </span>
                            <span class="badge <?= statusBadge($order['payment_status']) ?>">
                                <?= htmlspecialchars($order['payment_status']) ?>
                            </span>
                        </div>
                        <p style="font-size:0.9rem; color:var(--muted);">
                            <strong><?= htmlspecialchars($order['shop_name']) ?></strong> &bull;
                            Pickup: <?= date('h:i A', strtotime($order['pickup_time'])) ?> &bull;
                            Total: <strong>₱<?= number_format($order['total_amount'], 2) ?></strong>
                        </p>
                    </div>

                    <div style="display:flex; gap:8px;">
                        <a href="<?= BASE_URL ?>buyer/e_receipt.php?order_id=<?= $order['id'] ?>" class="btn btn-outline btn-sm">
                            View E-Receipt
                        </a>

                        <?php if ($order['order_status'] === 'Pending'): ?>
                            <form action="<?= BASE_URL ?>actions/order_process.php" method="POST" onsubmit="return confirm('Sigurado ka bang gusto mong i-cancel ang order na ito?');">
                                <input type="hidden" name="action" value="cancel_order">
                                <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm">Cancel</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php endif; ?>
</div>

<script>
// Nagche-check every 5 seconds kung may update galing kay seller
setInterval(() => {
    if (document.hidden) return;
    fetch(window.location.href)
        .then(res => res.text())
        .then(html => {
            const doc = new DOMParser().parseFromString(html, 'text/html');
            const fresh = doc.getElementById('ordersContainer');
            const current = document.getElementById('ordersContainer');
            if (fresh && current && current.innerHTML !== fresh.innerHTML) {
                current.innerHTML = fresh.innerHTML;
            }
        });
}, 2000);
</script>

<?php include '../includes/footer.php'; ?>