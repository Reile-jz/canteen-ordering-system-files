<?php
require_once '../includes/dbh.php';
/** @var mysqli $conn */

$page_title = "My Cart - QCU C.O.S.T.";
include '../includes/navbar.php';

$cart = $_SESSION['cart'] ?? [];
$total = 0;
foreach ($cart as $item) {
    $total += $item['price'] * $item['quantity'];
}
$is_buyer_logged_in = isset($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'buyer';
?>

<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:20px;">
    <div>
        <h1>Shopping Cart</h1>
        <?php if (!empty($cart)): ?>
            <p style="color: var(--muted);">Ordering from: <strong><?= htmlspecialchars($_SESSION['cart_shop_name']) ?></strong></p>
        <?php endif; ?>
    </div>
    <?php if (!empty($cart)): ?>
        <a href="<?= BASE_URL ?>buyer/shop_menu.php?shop_id=<?= $_SESSION['cart_shop_id'] ?>" class="btn btn-outline btn-sm">
            + Add More Items
        </a>
    <?php endif; ?>
</div>

<?php if (empty($cart)): ?>
    <div class="card" style="text-align:center; padding:48px 20px;">
        <h3 style="margin-bottom:8px;">Walang laman ang cart mo</h3>
        <p style="color: var(--muted); margin-bottom:18px;">Pili ka muna ng pagkain sa Canteen 1 o Canteen 2.</p>
        <a href="<?= BASE_URL ?>index.php" class="btn btn-primary">Browse Stalls</a>
    </div>
<?php else: ?>
    <div class="table-wrap" style="margin-bottom:20px;">
        <table>
            <thead>
                <tr>
                    <th>Item</th>
                    <th>Price</th>
                    <th>Quantity</th>
                    <th>Subtotal</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($cart as $item): ?>
                    <?php $subtotal = $item['price'] * $item['quantity']; ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($item['item_name']) ?></strong></td>
                        <td>₱<?= number_format($item['price'], 2) ?></td>
                        <td>
                            <form action="<?= BASE_URL ?>actions/cart_process.php" method="POST" style="display:flex; gap:6px; align-items:center;">
                                <input type="hidden" name="action" value="update">
                                <input type="hidden" name="item_id" value="<?= $item['item_id'] ?>">
                                <input type="number" name="quantity" value="<?= $item['quantity'] ?>" min="1" max="<?= $item['max_stock'] ?>" class="form-control" style="width:70px; padding:6px;">
                                <button type="submit" class="btn btn-outline btn-sm">Update</button>
                            </form>
                        </td>
                        <td><strong>₱<?= number_format($subtotal, 2) ?></strong></td>
                        <td>
                            <form action="<?= BASE_URL ?>actions/cart_process.php" method="POST">
                                <input type="hidden" name="action" value="remove">
                                <input type="hidden" name="item_id" value="<?= $item['item_id'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm">Remove</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="card" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:14px;">
        <div>
            <span style="color: var(--muted); font-size:0.95rem;">Total Amount:</span>
            <h2 style="color: var(--primary);">₱<?= number_format($total, 2) ?></h2>
        </div>
        <div style="display:flex; gap:10px;">
            <form action="<?= BASE_URL ?>actions/cart_process.php" method="POST">
                <input type="hidden" name="action" value="clear">
                <button type="submit" class="btn btn-outline">Clear Cart</button>
            </form>

            <?php if ($is_buyer_logged_in): ?>
                <a href="<?= BASE_URL ?>buyer/checkout.php" class="btn btn-primary">Proceed to Checkout &rarr;</a>
            <?php else: ?>
                <!-- Pag di pa naka-login, popup muna bago makapag-checkout -->
                <button type="button" class="btn btn-primary" onclick="openAuthModal('login', '<?= BASE_URL ?>buyer/checkout.php')">
                    Login to Checkout &rarr;
                </button>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>