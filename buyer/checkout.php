<?php
require_once '../includes/dbh.php';
/** @var mysqli $conn */

// Dapat naka-login as buyer at may laman yung cart bago makapasok dito
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'buyer') {
    $_SESSION['error'] = "Mag-login muna bilang student bago mag-checkout.";
    header("Location: " . BASE_URL . "buyer/cart.php");
    exit;
}

if (empty($_SESSION['cart'])) {
    $_SESSION['error'] = "Walang laman ang cart mo.";
    header("Location: " . BASE_URL . "index.php");
    exit;
}

$cart = $_SESSION['cart'];
$total = 0;
foreach ($cart as $item) {
    $total += $item['price'] * $item['quantity'];
}

$page_title = "Checkout - QCU C.O.S.T.";
include '../includes/navbar.php';
?>

<a href="<?= BASE_URL ?>buyer/cart.php" style="color: var(--primary); font-size:0.9rem;">&larr; Back to Cart</a>
<h1 style="margin:6px 0 20px;">Checkout</h1>

<div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); align-items:start;">
    <!-- Left: Order Summary -->
    <div class="card">
        <h3 style="margin-bottom:4px;">Order Summary</h3>
        <p style="color: var(--muted); font-size:0.9rem; margin-bottom:14px;">
            Stall: <strong><?= htmlspecialchars($_SESSION['cart_shop_name']) ?></strong>
        </p>

        <?php foreach ($cart as $item): ?>
            <div style="display:flex; justify-content:space-between; padding:8px 0; border-bottom:1px solid var(--border); font-size:0.92rem;">
                <span><?= $item['quantity'] ?>x <?= htmlspecialchars($item['item_name']) ?></span>
                <strong>₱<?= number_format($item['price'] * $item['quantity'], 2) ?></strong>
            </div>
        <?php endforeach; ?>

        <div style="display:flex; justify-content:space-between; margin-top:16px; font-size:1.15rem;">
            <strong>Total</strong>
            <strong style="color: var(--primary);">₱<?= number_format($total, 2) ?></strong>
        </div>
    </div>

    <!-- Right: Pickup Time & Payment Form -->
    <div class="card">
        <h3 style="margin-bottom:14px;">Pickup & Payment Details</h3>
        <form action="<?= BASE_URL ?>actions/order_process.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="place_order">

            <div class="form-group">
                <label>Preferred Pickup Time</label>
                <input type="time" name="pickup_time" class="form-control" required>
            </div>

            <div class="form-group">
                <label>Payment Method</label>
                <div style="display:flex; flex-direction:column; gap:8px; margin-top:6px;">
                    <label style="font-weight:400; display:flex; align-items:center; gap:8px; cursor:pointer;">
                        <input type="radio" name="payment_method" value="Counter" checked onchange="toggleProof(false)">
                        Pay at the Counter (Cash)
                    </label>
                    <label style="font-weight:400; display:flex; align-items:center; gap:8px; cursor:pointer;">
                        <input type="radio" name="payment_method" value="E-Wallet" onchange="toggleProof(true)">
                        E-Wallet (GCash / Maya)
                    </label>
                </div>
            </div>

            <!-- Lalabas lang ito kapag E-Wallet ang pinili -->
            <div id="ewalletBox" style="display:none; background:#f9fafb; border:1px dashed var(--border); padding:14px; border-radius:8px; margin-bottom:16px;">
                <p style="font-size:0.88rem; color:var(--muted); margin-bottom:10px;">
                    I-scan ang QR code ng stall sa counter/poster at i-upload dito ang screenshot ng payment mo.
                </p>
                <div class="form-group" style="margin-bottom:0;">
                    <label>Upload Payment Proof (JPG/PNG)</label>
                    <input type="file" name="payment_proof" id="proofInput" accept="image/*" class="form-control">
                </div>
            </div>

            <button type="submit" class="btn btn-primary" style="width:100%;">Place Order</button>
        </form>
    </div>
</div>

<script>
function toggleProof(show) {
    document.getElementById('ewalletBox').style.display = show ? 'block' : 'none';
    document.getElementById('proofInput').required = show;
}
</script>

<?php include '../includes/footer.php'; ?>