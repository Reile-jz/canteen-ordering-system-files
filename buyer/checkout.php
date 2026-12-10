<?php
require_once '../includes/dbh.php';
/** @var mysqli $conn */

// Dapat naka-login as buyer at may laman yung cart bago makapag-place ng order
$is_buyer = isset($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'buyer';
// Kunin ang active cart mula sa session
$cart = $_SESSION['cart'] ?? [];
// Kunin ang active shop id mula sa cart o query string para manatili sa shop2 context
$shop_id = (int) ($_SESSION['cart_shop_id'] ?? $_GET['shop_id'] ?? 1);
if ($shop_id <= 0) {
    // fallback sa Stall 1 kung walang valid shop_id
    $shop_id = 1;
}

// Kunin ang real shop details mula sa database para sa header at stall label
$shopStmt = mysqli_prepare($conn, "SELECT id, shop_name, is_open FROM shops WHERE id = ?");
mysqli_stmt_bind_param($shopStmt, "i", $shop_id);
mysqli_stmt_execute($shopStmt);
$shop = mysqli_fetch_assoc(mysqli_stmt_get_result($shopStmt));
// fallback label kung hindi nahanap ang shop row
$shop_name = $shop['shop_name'] ?? ($_SESSION['cart_shop_name'] ?? ('Canteen ' . $shop_id));

// Bilangin ang total amount at total item quantity sa cart
$total = 0;
$cart_item_count = 0;
foreach ($cart as $item) {
    $total += $item['price'] * $item['quantity'];
    // idagdag ang quantity ng bawat line item
    $cart_item_count += (int) $item['quantity'];
}

$page_title = "Checkout - QCU C.O.S.T.";
/* load the shop2 stylesheet so Checkout matches Overview and Menu */
$extra_css = ['css/shop.css'];
/* use shop2's navbar (Overview · Menu · Checkout · Log-in · cart) */
$nav_context = 'shop';
/* pass shop id so Overview and Menu links return to this stall */
$nav_shop_id = $shop_id;
include '../includes/navbar.php';
?>

<!-- Shop header matching Overview and Menu (Kainah Diner aligned left) -->
<div id="shopHeader">
    <header class="shop-header">
        <div class="wrap shop-header-inner">
            <!-- shop2 branding linking back to the active stall overview -->
            <a class="shop-name" href="<?= BASE_URL ?>buyer/shop_menu.php?shop_id=<?= $shop_id ?>#overview">Kainah Diner</a>
            <p class="shop-where">QCU Canteen<strong><?= htmlspecialchars($shop_name) ?></strong></p>
        </div>
    </header>
</div>

<!-- Checkout page wrapper in shop2 layout -->
<div class="checkout-wrap">
    <div class="wrap page-head">
        <!-- step eyebrow matching shop2-main Checkout -->
        <p class="eyebrow">03 / Ready for pickup</p>
        <h1 class="display" id="checkout-title">Checkout</h1>
        <?php if ($is_buyer && !empty($cart)): ?>
            <!-- subtitle and back link when ready to place an order -->
            <p class="lead">Review your items, set your pickup time, and place your order for <?= htmlspecialchars($_SESSION['cart_shop_name']) ?>.</p>
        <?php else: ?>
            <!-- subtitle when login or cart items are still needed -->
            <p class="lead">Review your pickup details and order summary before placing your order.</p>
        <?php endif; ?>
    </div>

    <?php if (!$is_buyer): ?>
        <!-- Keep the user on the shop2 Checkout screen and prompt for student login -->
        <div class="wrap">
            <div class="checkout-empty">
                <h2 class="h2">Student login required</h2>
                <p class="muted">Mag-login muna bilang student bago mag-checkout.</p>
                <div class="checkout-empty-actions">
                    <!-- open the real auth modal and return right back to this Checkout URL -->
                    <button type="button" class="btn btn-primary"
                            onclick="openAuthModal('login', '<?= BASE_URL ?>buyer/checkout.php?shop_id=<?= $shop_id ?>')">
                        Log-in to Checkout
                    </button>
                    <a class="btn btn-outline" href="<?= BASE_URL ?>buyer/shop_menu.php?shop_id=<?= $shop_id ?>#menu">Back to Menu</a>
                </div>
            </div>
        </div>
    <?php elseif (empty($cart)): ?>
        <!-- Keep the user on the shop2 Checkout screen when the cart is empty -->
        <div class="wrap">
            <div class="checkout-empty">
                <h2 class="h2">Your cart is empty</h2>
                <p class="muted">Walang laman ang cart mo. Add something from the menu first.</p>
                <div class="checkout-empty-actions">
                    <a class="btn btn-primary" href="<?= BASE_URL ?>buyer/shop_menu.php?shop_id=<?= $shop_id ?>#menu">Browse the menu</a>
                    <a class="btn btn-outline" href="<?= BASE_URL ?>buyer/shop_menu.php?shop_id=<?= $shop_id ?>#overview">Back to Overview</a>
                </div>
            </div>
        </div>
    <?php else: ?>
        <!-- Stacked Cart Controls (update qty, remove item, clear cart, add more) -->
        <div class="wrap checkout-cart-section">
            <div class="checkout-cart-bar">
                <h2 class="h2">Your cart (<?= (int) $cart_item_count ?> item<?= $cart_item_count === 1 ? '' : 's' ?>)</h2>
                <div class="checkout-cart-actions">
                    <!-- return to stall menu to add more items -->
                    <a href="<?= BASE_URL ?>buyer/shop_menu.php?shop_id=<?= (int) ($_SESSION['cart_shop_id'] ?? $shop_id) ?>#menu" class="btn btn-outline btn-sm">
                        + Add More Items
                    </a>
                    <!-- clear entire cart and return to checkout -->
                    <form action="<?= BASE_URL ?>actions/cart_process.php" method="POST">
                        <input type="hidden" name="action" value="clear">
                        <input type="hidden" name="redirect" value="<?= BASE_URL ?>buyer/checkout.php?shop_id=<?= $shop_id ?>">
                        <button type="submit" class="btn btn-outline btn-sm">Clear Cart</button>
                    </form>
                </div>
            </div>

            <ul class="cart-list">
                <?php foreach ($cart as $item): ?>
                    <?php $subtotal = $item['price'] * $item['quantity']; ?>
                    <li class="cart-row">
                        <div class="cart-row-info">
                            <h3><?= htmlspecialchars($item['item_name']) ?></h3>
                            <span>₱<?= number_format($item['price'], 2) ?> each</span>
                        </div>
                        <div class="cart-row-controls">
                            <!-- update item quantity via actions/cart_process.php -->
                            <form action="<?= BASE_URL ?>actions/cart_process.php" method="POST" class="cart-qty-form">
                                <input type="hidden" name="action" value="update">
                                <input type="hidden" name="item_id" value="<?= (int) $item['item_id'] ?>">
                                <input type="number" name="quantity" value="<?= (int) $item['quantity'] ?>" min="1" max="<?= (int) $item['max_stock'] ?>" class="cart-qty-input" aria-label="Quantity for <?= htmlspecialchars($item['item_name']) ?>">
                                <button type="submit" class="btn btn-outline btn-sm">Update</button>
                            </form>
                            <strong class="cart-row-price">₱<?= number_format($subtotal, 2) ?></strong>
                            <!-- remove item via actions/cart_process.php -->
                            <form action="<?= BASE_URL ?>actions/cart_process.php" method="POST">
                                <input type="hidden" name="action" value="remove">
                                <input type="hidden" name="item_id" value="<?= (int) $item['item_id'] ?>">
                                <button type="submit" class="cart-remove-btn">Remove</button>
                            </form>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>

        <!-- Shop2 two-column Checkout form wired directly to actions/order_process.php -->
        <form action="<?= BASE_URL ?>actions/order_process.php" method="POST" enctype="multipart/form-data" class="wrap checkout-grid">
            <input type="hidden" name="action" value="place_order">

            <!-- Left column: Buyer info, Pickup Time & Payment Method -->
            <div class="checkout-main">
                <h2 class="h2">Who's picking up?</h2>
                <!-- Display logged-in student account name from session -->
                <p class="strong"><?= htmlspecialchars($_SESSION['full_name'] ?? 'Student') ?></p>
                <p class="help">Signed in as student &middot; Ordering from <strong><?= htmlspecialchars($_SESSION['cart_shop_name']) ?></strong>.</p>

                <hr>
                <div class="section-head">
                    <h2 class="h2">Counter pickup</h2>
                    <span class="label accent">Free</span>
                </div>
                <!-- Stall location matching shop2 overview -->
                <p class="strong">Main Canteen &ndash; Stall <?= (int) ($_SESSION['cart_shop_id'] ?? $shop_id) ?> (<?= htmlspecialchars($_SESSION['cart_shop_name']) ?>)</p>

                <div class="field">
                    <label for="pickup_time">Preferred Pickup Time <span aria-hidden="true">*</span></label>
                    <!-- Required by actions/order_process.php -->
                    <input id="pickup_time" type="time" name="pickup_time" required>
                    <p class="help">Pickup during canteen hours: 6:00 AM&ndash;9:00 PM</p>
                </div>

                <hr>
                <h2 class="h2">Payment Method</h2>
                <fieldset class="choices">
                    <legend class="sr-only">Payment Method</legend>
                    <!-- Counter cash option (default selected) -->
                    <label class="choice is-selected" id="choice-counter">
                        <input type="radio" name="payment_method" value="Counter" checked onchange="toggleProof(false)">
                        <span>
                            <strong>Pay at the Counter (Cash)</strong>
                            <small>Please prepare ₱<?= number_format($total, 2) ?> at the counter when you pick up.</small>
                        </span>
                    </label>
                    <!-- E-Wallet option (reveals QR upload box) -->
                    <label class="choice" id="choice-ewallet">
                        <input type="radio" name="payment_method" value="E-Wallet" onchange="toggleProof(true)">
                        <span>
                            <strong>E-Wallet (GCash / Maya)</strong>
                            <small>Scan the stall QR code and upload your payment screenshot.</small>
                        </span>
                    </label>
                </fieldset>

                <!-- Lalabas lang ito kapag E-Wallet ang pinili -->
                <div id="ewalletBox" class="ewallet-box" style="display:none;">
                    <p class="help" style="margin-top:0; margin-bottom:0.75rem;">
                        I-scan ang QR code ng stall sa counter/poster at i-upload dito ang screenshot ng payment mo.
                    </p>
                    <div class="field" style="margin:0;">
                        <label for="proofInput">Upload Payment Proof (JPG/PNG)</label>
                        <input type="file" name="payment_proof" id="proofInput" accept="image/*">
                    </div>
                </div>
            </div>

            <!-- Right column: Shop2 Order Summary & Place Order button -->
            <div class="checkout-side">
                <div class="section-head">
                    <h2 class="h2">One last look</h2>
                    <a class="edit-link" href="<?= BASE_URL ?>buyer/shop_menu.php?shop_id=<?= (int) ($_SESSION['cart_shop_id'] ?? $shop_id) ?>#menu">Add more</a>
                </div>

                <aside class="summary-card" aria-label="Order summary">
                    <p class="summary-head">
                        <span class="mono">ORDER SUMMARY</span>
                        <span class="mono"><?= (int) $cart_item_count ?> item<?= $cart_item_count === 1 ? '' : 's' ?></span>
                    </p>

                    <ul class="summary-lines">
                        <?php foreach ($cart as $item): ?>
                            <li>
                                <span><?= (int) $item['quantity'] ?> &times; <?= htmlspecialchars($item['item_name']) ?></span>
                                <span>₱<?= number_format($item['price'] * $item['quantity'], 2) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>

                    <dl class="totals">
                        <div>
                            <dt>Subtotal</dt>
                            <dd>₱<?= number_format($total, 2) ?></dd>
                        </div>
                        <div>
                            <dt>Counter pickup</dt>
                            <dd class="mono">Free</dd>
                        </div>
                        <div class="grand">
                            <dt>Total</dt>
                            <dd>₱<?= number_format($total, 2) ?></dd>
                        </div>
                    </dl>
                    <p class="mono tiny" style="margin:0.6rem 0 0;">No delivery or service fee.</p>
                </aside>

                <p class="after">After placing your order, keep your order code and show it at Stall <?= (int) ($_SESSION['cart_shop_id'] ?? $shop_id) ?> when you pick up.</p>
                <button type="submit" class="btn btn-primary btn-wide">
                    <span>Place Order</span>
                    <span>₱<?= number_format($total, 2) ?> &rarr;</span>
                </button>
                <p class="tiny muted center" style="margin:0;">You will receive your e-receipt immediately after placing your order.</p>
            </div>
        </form>
    <?php endif; ?>
</div>

<script>
function toggleProof(show) {
    document.getElementById('ewalletBox').style.display = show ? 'block' : 'none';
    document.getElementById('proofInput').required = show;
    // update shop2 choice card highlight for Cash vs E-Wallet
    document.getElementById('choice-counter').classList.toggle('is-selected', !show);
    document.getElementById('choice-ewallet').classList.toggle('is-selected', show);
}
</script>

<?php include '../includes/footer.php'; ?>