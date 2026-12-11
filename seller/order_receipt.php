<?php
require_once '../includes/dbh.php';
/** @var mysqli $conn */

// Guard: only logged-in sellers can view/print their stall receipts
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'seller') {
    $_SESSION['error'] = "Seller access only.";
    header("Location: " . BASE_URL . "index.php");
    exit;
}

// Read the requested order id and the logged-in seller's shop id
$order_id = (int)($_GET['order_id'] ?? 0);
$shop_id = (int)$_SESSION['shop_id'];

// Fetch the single order scoped to this seller's shop
$stmt = mysqli_prepare($conn, "
    SELECT o.*, s.shop_name, u.full_name AS buyer_name
    FROM orders o
    JOIN shops s ON o.shop_id = s.id
    JOIN users u ON o.buyer_id = u.id
    WHERE o.id = ? AND o.shop_id = ?
");
mysqli_stmt_bind_param($stmt, "ii", $order_id, $shop_id);
mysqli_stmt_execute($stmt);
$order = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

// Redirect back to orders list if order does not exist or belongs to another stall
if (!$order) {
    $_SESSION['error'] = "Hindi mahanap ang order receipt.";
    header("Location: " . BASE_URL . "seller/orders.php");
    exit;
}

// Fetch itemized order lines using a prepared statement
$itemStmt = mysqli_prepare($conn, "SELECT * FROM order_items WHERE order_id = ?");
mysqli_stmt_bind_param($itemStmt, "i", $order_id);
mysqli_stmt_execute($itemStmt);
$itemsRes = mysqli_stmt_get_result($itemStmt);

$page_title = "Print Receipt - " . $order['order_code'];
include '../includes/navbar.php';
?>

<!-- Hide site chrome during browser printing so only the receipt card prints -->
<style>
@media print {
    body {
        background: #fff !important;
    }
    .navbar,
    .endd,
    .no-print,
    .modal-backdrop {
        display: none !important;
    }
    .container {
        margin: 0 !important;
        padding: 0 !important;
        max-width: 100% !important;
    }
    #receiptCard {
        box-shadow: none !important;
        border: 1px solid #ccc !important;
        margin: 0 auto !important;
    }
}
</style>

<div style="max-width: 560px; margin: 0 auto;">
    <!-- Top action bar (hidden when printing) -->
    <div class="no-print" style="display:flex; justify-content:space-between; flex-wrap:wrap; gap:8px; margin-bottom:14px;">
        <a href="<?= BASE_URL ?>seller/orders.php" class="btn btn-outline btn-sm">&larr; Back to Orders</a>
        <div style="display:flex; gap:8px;">
            <button type="button" onclick="downloadReceipt()" class="btn btn-outline btn-sm">Save as Image (PNG)</button>
            <button type="button" onclick="window.print()" class="btn btn-primary btn-sm">Print Receipt</button>
        </div>
    </div>

    <!-- Printable / downloadable receipt card -->
    <div class="card" id="receiptCard" style="background:#fff;">
        <div style="text-align:center; border-bottom:1px dashed var(--border); padding-bottom:16px; margin-bottom:16px;">
            <h2 style="color: var(--primary);">QCU C.O.S.T. Receipt</h2>
            <p style="font-size:1.1rem; font-weight:700; margin-top:4px;"><?= htmlspecialchars($order['order_code']) ?></p>
            <p style="color: var(--muted); font-size:0.85rem;"><?= date('M d, Y h:i A', strtotime($order['created_at'])) ?></p>
        </div>

        <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px; font-size:0.9rem; margin-bottom:18px;">
            <div><strong>Stall:</strong> <?= htmlspecialchars($order['shop_name']) ?></div>
            <div><strong>Buyer:</strong> <?= htmlspecialchars($order['buyer_name']) ?></div>
            <div><strong>Pickup Time:</strong> <?= date('h:i A', strtotime($order['pickup_time'])) ?></div>
            <div><strong>Order Status:</strong> <?= htmlspecialchars($order['order_status']) ?></div>
            <div><strong>Payment:</strong> <?= htmlspecialchars($order['payment_method']) ?></div>
            <div><strong>Pay Status:</strong> <?= htmlspecialchars($order['payment_status']) ?></div>
        </div>

        <table style="margin-bottom:16px;">
            <thead>
                <tr>
                    <th>Item</th>
                    <th>Qty</th>
                    <th>Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = mysqli_fetch_assoc($itemsRes)): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['item_name']) ?></td>
                        <td><?= (int)$row['quantity'] ?></td>
                        <td>₱<?= number_format($row['subtotal'], 2) ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

        <div style="display:flex; justify-content:space-between; font-size:1.2rem; padding-top:8px; border-top:2px solid var(--border);">
            <strong>TOTAL</strong>
            <strong style="color: var(--primary);">₱<?= number_format($order['total_amount'], 2) ?></strong>
        </div>
    </div>
</div>

<!-- PNG export + automatic print dialog on page load -->
<script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>
<script>
function downloadReceipt() {
    const card = document.getElementById('receiptCard');
    html2canvas(card, { scale: 2, backgroundColor: '#ffffff' }).then(canvas => {
        const link = document.createElement('a');
        link.download = '<?= htmlspecialchars($order['order_code']) ?>.png';
        link.href = canvas.toDataURL('image/png');
        link.click();
    });
}

// Open print dialog automatically once the receipt renders
window.addEventListener('load', () => {
    setTimeout(() => window.print(), 250);
});
</script>

<?php include '../includes/footer.php'; ?>
