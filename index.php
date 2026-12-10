<?php
require_once 'includes/dbh.php';
/** @var mysqli $conn */

$page_title = "Welcome - QCU C.O.S.T.";

/* the unified Home stylesheet — loaded for this page only */
$extra_css = ['css/home.css'];

include 'includes/navbar.php';

/* live shop list for the "Choose a Shop" cards (same query as before) */
$shops_res = mysqli_query($conn, "SELECT * FROM shops ORDER BY id ASC");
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

        <div class="sbcards">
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
                        <!-- goes to the real menu of that shop -->
                        <a class="anim" href="<?= BASE_URL ?>buyer/shop_menu.php?shop_id=<?= (int) $shop['id'] ?>"> <button class="btn-m">View Menu</button></a>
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

                <h3> 🏪 Choose a Shop</h3>
               <p>Choose a Shop Browse available stalls <br> and discover what’s on the menu.</p>

       </div>

       <div class="sbbcard">

                <h3>🛒 Add to Cart</h3>
                <p>Add to Cart Select your favorite food <br> and add them to your cart.</p>

       </div>

       <div class="sbbcard">

                <h3>✅ Checkout &amp; Grab</h3>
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

        <form onsubmit="sendInquiry(event)">

    <label>Full Name</label>
    <input type="text" id="inq-name">

    <label>Email Address</label>
    <input type="email" id="inq-email">

    <label>Subject</label>
    <input type="text" id="inq-subject">

    <label>Message</label>
    <textarea rows="5" id="inq-message"></textarea>

    <button type="submit">
        Send Message
    </button>

</form>

<div id="inquiry-result"></div>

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

<script src="<?= BASE_URL ?>js/home.js"></script>

<?php include 'includes/footer.php'; ?>
