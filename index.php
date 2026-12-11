<?php
require_once 'includes/dbh.php';
/** @var mysqli $conn */

// Pag galing sa shop_menu.php dahil biglang nagsara yung stall, lalabas agad itong alert.
if (isset($_GET['shop_closed'])) {
    $_SESSION['error'] = "This shop is currently closed. Please try again later.";
}

$page_title = "Welcome - QCU C.O.S.T.";

/* the unified Home stylesheet — loaded for this page only */
$extra_css = ['css/home.css'];

include 'includes/navbar.php';

/* live shop list for the "Choose a Shop" cards (same query as before) */
$shops_res = mysqli_query($conn, "SELECT * FROM shops ORDER BY id ASC");

// Kunin lahat ng shops para sa "For" dropdown ng Contact form
$contact_shops_res = mysqli_query($conn, "SELECT id, shop_name FROM shops ORDER BY id ASC");

// Pag naka-login as buyer, kunin yung real name at email niya sa DB para i-autofill sa Contact form.
$is_buyer_logged_in = isset($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'buyer';
$buyer_name = '';
$buyer_email = '';
if ($is_buyer_logged_in) {
    $uStmt = mysqli_prepare($conn, "SELECT full_name, email FROM users WHERE id = ?");
    $uid = (int)$_SESSION['user_id'];
    mysqli_stmt_bind_param($uStmt, "i", $uid);
    mysqli_stmt_execute($uStmt);
    $uRow = mysqli_fetch_assoc(mysqli_stmt_get_result($uStmt));
    if ($uRow) {
        $buyer_name = $uRow['full_name'];
        $buyer_email = $uRow['email'];
    }
}
?>

<!-- ==========================================================================
     Home — the unified single-page build (MADE BY ME AND BY RHIAN/unified)
     copied in as-is: Home / About / Contact / My Orders / Confirmation.
     The only additions are the real shop cards (database driven) and the
     real links on them.
     ========================================================================== -->

<!-- ---------------------------------------------------------------
     VIEW: HOME
     --------------------------------------------------------------- -->
<div class="view is-active" id="view-home" data-view="home">

    <div class="content">

        <h2 class="anim"> QCU's <br> C.O.S.T.</h2>
        <hr class= "line anim">
        <p class="anim"> <b>Skip the lines, Not the meals.</b> <br>
                            Welcome to C.O.S.T. — a smarter way to browse <br>
                             menus, place orders, and track your food in real time <br>
                              for a faster and more convenient canteen experience.
        </p>

            <a class="anim" href="#about"> <button class="btn">About C.O.S.T.</button></a>

    </div>

    <section class="sb" id="stalls">
        <div class="my-s">
      <div class="sb-text">
          <h2> Choose a Shop
          </h2>
          <p>Pick a canteen stall and start ordering.</p>

           <hr class= "lineee anim">
      </div>

        <!-- Nilagyan natin ng id="stallsGrid" para ma-refresh ng 2-second polling yung Open/Closed pill at button -->
        <div id="stallsGrid" class="sbcards">
            <?php while ($shop = mysqli_fetch_assoc($shops_res)): ?>
                <?php
                /* photo for the card: shop1.jpg / shop2.jpg, with a safe fallback */
                $shop_img = 'assets/images/shop' . (int) $shop['id'] . '.jpg';
                if (!file_exists(__DIR__ . '/' . $shop_img)) {
                    $shop_img = 'assets/images/shop1.jpg';
                }
                ?>
                <div class="sbcard">

                    <img src="<?= BASE_URL . $shop_img ?>" alt="<?= htmlspecialchars($shop['shop_name']) ?>" class="sbcard-img">

                    <!-- live open / closed state straight from the database -->
                    <span class="badge <?= $shop['is_open'] ? 'badge-open' : 'badge-closed' ?> sbcard-badge">
                        <?= $shop['is_open'] ? 'Open Now' : 'Closed' ?>
                    </span>

                    <div class="c-footer">
                        <div>
                            <h3><?= htmlspecialchars($shop['shop_name']) ?></h3>
                            <p class="sbcard-desc"><?= htmlspecialchars($shop['description'] ?? '') ?></p>
                        </div>
                        <!-- Pag Open, pwede pindutin yung View Menu; pag Closed, naka-disable para di mapasok -->
                        <?php if ($shop['is_open']): ?>
                            <!-- goes to the real menu of that shop -->
                            <a class="anim" href="<?= BASE_URL ?>buyer/shop_menu.php?shop_id=<?= (int) $shop['id'] ?>"> <button class="btn-m">View Menu</button></a>
                        <?php else: ?>
                            <!-- Bawal pumasok sa saradong stall, kaya disabled button na lang ang ipapakita -->
                            <button class="btn-m" disabled style="opacity:0.55; cursor:not-allowed;">Closed</button>
                        <?php endif; ?>
                    </div>
               </div>
            <?php endwhile; ?>
            </div>
            </div>
        </section>

    <section class="sbb">
        <div class="my-h">
      <div class="sbb-text">
          <h2> How It Works
          </h2>
          </div>

            <div class="sbbcards">
            <div class="sbbcard">

                <h3>  Choose a Shop</h3>
               <p>Choose a Shop Browse available stalls <br> and discover what’s on the menu.</p>

       </div>

       <div class="sbbcard">

                <h3> Add to Cart</h3>
                <p>Add to Cart Select your favorite food <br> and add them to your cart.</p>

       </div>

       <div class="sbbcard">

                <h3> Checkout &amp; Grab</h3>
                <p>Checkout &amp; Grab Confirm your order, <br> save time, and enjoy your meal.</p>

       </div>
        </div>
        </div>
    </section>

</div>


<!-- ---------------------------------------------------------------
     VIEW: ABOUT
     --------------------------------------------------------------- -->
<div class="view" id="view-about" data-view="about">

    <section class="a-page">
        <div class="my-a">
        <div class="a-text">
            <h2> About Us</h2>
            </div>

        <div class="acard">
            <p>Welcome to C.O.S.T. (Canteen Ordering and Service Technology), a web-based platform designed to make ordering food
                 from the school canteen more convenient and efficient. Our system helps students browse available stalls, explore
                  menus, and place orders without long waiting times. By combining technology with everyday dining, we aim to provide
                  a faster and more enjoyable canteen experience for everyone.</p>
        </div>

            <div class="aacards">
        <div class="aacard" >
            <h3>Our Mission</h3>
            <p>Our mission is to provide students and canteen staff with a convenient, reliable, and user-friendly online ordering platform.
                 We aim to simplify the food ordering process, reduce long waiting times, and improve the overall canteen experience by making
                  meals more accessible through technology. Through C.O.S.T., we strive to help students save time, enjoy a smoother ordering
                  experience, and focus more on their academic activities.</p>
        </div>

        <div class="aacard">
            <h3>Our Vision</h3>
            <p>Our vision is to become a modern and innovative canteen ordering system that enhances the way students access food and beverages
                 within the school community. We aspire to create a smarter, faster, and more efficient canteen environment where technology supports
                  convenience, promotes better service, and ensures that every student can enjoy their meals without unnecessary delays.
            </p>
        </div>
        </div>
        </div>
    </section>

    <section class="aap">
        <div class="my-aa">
      <div class="aap-text">
          <h2> Why Choose C.O.S.T.?</h2>
          </div>

            <div class="aapcards">
            <div class="aapcard">
                <h3> ✅ Easy-to-use <br> interface</h3>
              </div>
       <div class="aapcard">
                <h3>✅ Faster ordering process</h3>
       </div>

       <div class="aapcard">
                <h3>✅ Convenient access to canteen menus</h3>
       </div>

        <div class="aapcard">
                <h3>✅ Helps reduce <br> waiting time</h3>
       </div>

        <div class="aapcard">
                <h3>✅ Improves the overall canteen experience</h3>
       </div>
            </div>
        </div>
    </section>

</div>


<!-- ---------------------------------------------------------------
     VIEW: CONTACT
     --------------------------------------------------------------- -->
<div class="view" id="view-contact" data-view="contact">

    <section class="c-page">
        <div class="contact-box">

    <div class="contact-info">

        <h3>Contact Us</h3>
        <hr>
        <p>📍 C.O.S.T. Canteen <br> QCU, Quezon City, Philippines</p>
        <hr>
        <p>📞 +63 345 678 6767</p>
        <hr>
        <p>📧 costcanteen@gmail.com</p>
        <hr>
        <p>🕒 Mon - Sat | 6:00 AM - 9:00 PM</p>

    </div>

    <div class="contact-form">

        <h3>Send Us a Message</h3>

        <?php if (!$is_buyer_logged_in): ?>
            <!-- Pag hindi pa naka-login, hindi makikita yung form at may button papuntang Login popup -->
            <p style="color:var(--muted); margin:14px 0 18px;">
                Please log in to your student account first to send an inquiry to a canteen.
            </p>
            <button type="button" class="btn btn-primary"
                onclick="openAuthModal('login', '<?= BASE_URL ?>index.php#contact')">
                Log in to Send Message
            </button>
        <?php else: ?>
            <!-- Pag logged in na, naka-autofill at readonly yung Name & Email, tapos pipili na lang ng Canteen sa "For" -->
            <form action="<?= BASE_URL ?>actions/contact_process.php" method="POST">
                <label>Full Name</label>
                <input type="text" value="<?= htmlspecialchars($buyer_name) ?>" readonly
                    style="background:#f3f4f6; color:#4b5563; cursor:not-allowed;">

                <label>Email Address</label>
                <input type="email" value="<?= htmlspecialchars($buyer_email) ?>" readonly
                    style="background:#f3f4f6; color:#4b5563; cursor:not-allowed;">

                <label>For</label>
                <select name="shop_id" required style="width:100%; padding:10px 12px; border:1px solid var(--border); border-radius:8px; margin-bottom:14px; background:#fff;">
                    <option value="" disabled selected>Select a Canteen</option>
                    <?php while ($cs = mysqli_fetch_assoc($contact_shops_res)): ?>
                        <option value="<?= (int)$cs['id'] ?>"><?= htmlspecialchars($cs['shop_name']) ?></option>
                    <?php endwhile; ?>
                </select>

                <label>Message</label>
                <textarea name="message" rows="5" placeholder="Write your question or concern here..." required></textarea>

                <button type="submit">Send Message</button>
            </form>
        <?php endif; ?>

    </div>

</div>
        </section>

</div>


<!-- ---------------------------------------------------------------
     VIEW: MY ORDERS
     --------------------------------------------------------------- -->
<div class="view" id="view-orders" data-view="orders">

    <section class="o-page">
        <div class="orders-box">
            <h2 class="orders-title">My Orders</h2>
            <p class="orders-sub">Track your current orders and view past receipts.</p>
            <hr class="lineee">

            <div class="order-tabs" id="order-tabs"></div>

            <div id="orders-list"></div>
        </div>
    </section>

</div>


<!-- ---------------------------------------------------------------
     VIEW: ORDER CONFIRMATION / E-RECEIPT
     --------------------------------------------------------------- -->
<div class="view" id="view-confirmation" data-view="confirmation">

    <section class="o-page">
        <div class="receipt-box" id="receipt">
            <!-- filled by renderReceipt() -->
        </div>
    </section>

</div>

<script>
// Sinasabi nito sa home.js kung naka-login na as buyer para alam niya kung bubuksan yung login popup pag pinindot ang Contact.
window.IS_BUYER_LOGGED_IN = <?= $is_buyer_logged_in ? 'true' : 'false' ?>;
window.COST_BASE_URL = <?= json_encode(BASE_URL) ?>;
</script>
<script src="<?= BASE_URL ?>js/home.js"></script>

<script>
// Nagche-check every 2 seconds para mag-update yung Open Now / Closed pill at View Menu button sa Home page.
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
