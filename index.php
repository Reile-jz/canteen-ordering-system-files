<?php
require_once 'includes/dbh.php';
/** @var mysqli $conn */

$page_title = "Welcome - QCU C.O.S.T.";
include 'includes/navbar.php';

$shops_res = mysqli_query($conn, "SELECT * FROM shops ORDER BY id ASC");
?>

<!-- Hero Section -->
<section class="card" style="background: linear-gradient(135deg, var(--primary), var(--primary-dark)); color: #fff; padding: 40px 28px; margin-bottom: 28px; border: none;">
    <h1 style="font-size: 2rem; margin-bottom: 10px;">Skip the Line at QCU Canteen</h1>
    <p style="max-width: 620px; opacity: 0.92; margin-bottom: 20px;">
        Browse live menus from Canteen 1 and Canteen 2, place your order in advance, and pick it up once it's ready.
    </p>
    <!-- hero CTA: milk button on the wine gradient (blue would not read on red) -->
    <a href="#stalls" class="btn" style="background: var(--milk); color: var(--wine);">Browse Stalls</a>
</section>

<!-- Shop Cards (Live Open/Closed Status) -->
<section id="stalls" style="margin-bottom: 36px;">
    <h2 style="margin-bottom: 16px;">Participating Canteen Stalls</h2>
    <div id="stallsGrid" class="grid">
        <?php while ($shop = mysqli_fetch_assoc($shops_res)): ?>
            <div class="card" style="display:flex; flex-direction:column; justify-content:space-between;">
                <div>
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
                        <h3><?= htmlspecialchars($shop['shop_name']) ?></h3>
                        <?php if ($shop['is_open']): ?>
                            <span class="badge badge-open">Open</span>
                        <?php else: ?>
                            <span class="badge badge-closed">Closed</span>
                        <?php endif; ?>
                    </div>
                    <p style="color: var(--muted); font-size: 0.92rem; margin-bottom: 18px;">
                        <?= htmlspecialchars($shop['description']) ?>
                    </p>
                </div>
                <a href="<?= BASE_URL ?>buyer/shop_menu.php?shop_id=<?= $shop['id'] ?>" class="btn btn-primary">
                    View Menu
                </a>
            </div>
        <?php endwhile; ?>
    </div>
</section>

<!-- How It Works -->
<section>
    <h2 style="margin-bottom: 16px;">How It Works</h2>
    <div class="grid">
        <div class="card">
            <h4 style="color: var(--primary); margin-bottom: 6px;">1. Browse & Add to Cart</h4>
            <p style="color: var(--muted); font-size: 0.9rem;">Check available dishes from Canteen 1 or Canteen 2 (one stall per order).</p>
        </div>
        <div class="card">
            <h4 style="color: var(--primary); margin-bottom: 6px;">2. Set Pickup Time & Pay</h4>
            <p style="color: var(--muted); font-size: 0.9rem;">Log in at checkout, pick your pickup time, and pay at the counter or via E-Wallet.</p>
        </div>
        <div class="card">
            <h4 style="color: var(--primary); margin-bottom: 6px;">3. Track & Pick Up</h4>
            <p style="color: var(--muted); font-size: 0.9rem;">Watch your order move from Pending to Ready, then show your e-receipt.</p>
        </div>
    </div>
</section>

<script>
// Nagche-check every 2 seconds kung nag-Open o Closed yung stalls
setInterval(() => {
    if (document.hidden) return;
    fetch(window.location.href)
        .then(res => res.text())
        .then(html => {
            const doc = new DOMParser().parseFromString(html, 'text/html');
            const fresh = doc.getElementById('stallsGrid');
            const current = document.getElementById('stallsGrid');
            if (fresh && current && current.innerHTML !== fresh.innerHTML) {
                current.innerHTML = fresh.innerHTML;
            }
        });
}, 2000);
</script>

<?php include 'includes/footer.php'; ?>