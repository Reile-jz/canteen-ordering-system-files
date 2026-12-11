</main>

<!-- Footer — same 3-column component as the unified Home / shop2 build -->
<footer class="endd">
    <div class="endd-container">
        <div class="endd-section">
            <h3>C.O.S.T.</h3>
            <p>QCU's Canteen Ordering System and Tracker. Browse live menus from Canteen 1 and Canteen 2, order ahead, and pick up at the counter once your order is ready.</p>
        </div>

        <div class="endd-section">
            <h3>Quick Links</h3>
            <a href="<?= BASE_URL ?>index.php">Home</a><br>
            <a href="<?= BASE_URL ?>buyer/cart.php">Cart</a><br>
            <a href="<?= BASE_URL ?>buyer/my_orders.php">My Orders</a>
        </div>

        <div class="endd-section">
            <h3>Connect</h3>
            <p>📧 Email: costcanteen@gmail.com</p>
            <p>📍 Location: QCU, Quezon City, Philippines</p>
            <p>📞 Phone: +63 345 678 6767</p>
        </div>
    </div>

    <hr>
    <p class="copyright">QCU's Canteen Ordering System and Tracker (C.O.S.T.) &copy; <?= date('Y') ?></p>
</footer>

<!-- Login / Sign Up Modal -->
<div id="authModal" class="modal-backdrop">
    <div class="modal-box">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
            <h3 id="modalTitle">Login to C.O.S.T.</h3>
            <button type="button" onclick="closeAuthModal()" style="background:none; border:none; font-size:1.4rem; cursor:pointer;">&times;</button>
        </div>

        <div style="display:flex; gap:8px; margin-bottom:18px;">
            <button type="button" id="tabLogin" class="btn btn-primary btn-sm" style="flex:1;" onclick="switchAuthTab('login')">Login</button>
            <button type="button" id="tabSignup" class="btn btn-outline btn-sm" style="flex:1;" onclick="switchAuthTab('signup')">Student Sign Up</button>
        </div>

        <form id="loginForm" action="<?= BASE_URL ?>actions/auth_process.php" method="POST">
            <input type="hidden" name="action" value="login">
            <input type="hidden" name="redirect" id="loginRedirect" value="">
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" class="form-control" placeholder="student@qcu.edu.ph" required>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;">Login</button>
        </form>

        <form id="signupForm" action="<?= BASE_URL ?>actions/auth_process.php" method="POST" style="display:none;">
            <input type="hidden" name="action" value="signup">
            <input type="hidden" name="redirect" id="signupRedirect" value="">
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="full_name" class="form-control" placeholder="Juan Dela Cruz" required>
            </div>
            <div class="form-group">
                <label>QCU / Personal Email</label>
                <input type="email" name="email" class="form-control" placeholder="juan@qcu.edu.ph" required>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" class="form-control" minlength="6" required>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;">Create Student Account</button>
        </form>
    </div>
</div>

<script>
function openAuthModal(tab = 'login', redirectUrl = '') {
    document.getElementById('authModal').classList.add('active');
    document.getElementById('loginRedirect').value = redirectUrl;
    document.getElementById('signupRedirect').value = redirectUrl;
    switchAuthTab(tab);
}

function closeAuthModal() {
    document.getElementById('authModal').classList.remove('active');
}

function switchAuthTab(tab) {
    const isLogin = (tab === 'login');
    document.getElementById('loginForm').style.display = isLogin ? 'block' : 'none';
    document.getElementById('signupForm').style.display = isLogin ? 'none' : 'block';
    document.getElementById('modalTitle').innerText = isLogin ? 'Login to C.O.S.T.' : 'Student Sign Up';

    document.getElementById('tabLogin').className = isLogin ? 'btn btn-primary btn-sm' : 'btn btn-outline btn-sm';
    document.getElementById('tabSignup').className = isLogin ? 'btn btn-outline btn-sm' : 'btn btn-primary btn-sm';
}

/* Dito kusang pinapawala yung mga alert boxes pagkatapos ng 3.5 seconds
   para hindi nakatambak sa UI ng buyer at seller. */
document.querySelectorAll('.alert').forEach(function (alertBox) {
    setTimeout(function () {
        alertBox.style.transition = 'opacity 0.4s ease';
        alertBox.style.opacity = '0';
        setTimeout(function () { alertBox.remove(); }, 400);
    }, 3500);
});

/* toggle mobile/tablet hamburger navigation drawer */
(function () {
    var toggle = document.querySelector('.nav-toggle');
    var nav = document.getElementById('mainNav');
    if (!toggle || !nav) return;

    toggle.addEventListener('click', function () {
        var open = nav.classList.toggle('is-open');
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });

    /* close the drawer automatically after picking a link */
    nav.addEventListener('click', function (e) {
        if (e.target.closest('a')) {
            nav.classList.remove('is-open');
            toggle.setAttribute('aria-expanded', 'false');
        }
    });
})();
</script>

<?php if (!empty($_SESSION['open_auth'])): unset($_SESSION['open_auth']); ?>
<script>
    openAuthModal('login');
</script>
<?php endif; ?>

</body>
</html>