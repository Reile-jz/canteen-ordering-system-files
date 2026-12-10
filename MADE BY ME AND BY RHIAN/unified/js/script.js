/* ==========================================================================
   C.O.S.T. — SINGLE-PAGE SCRIPT  (one JS for the whole "unified" build)
   --------------------------------------------------------------------------
   Combines the four original scripts of "home/js":
     script.js (modals, login, contact form)
     orders-data.js (localStorage order helpers)
     my-orders.js (My Orders rendering)
     confirmation.js (e-receipt rendering)

   ADDED FOR THE ONE-PAGE BUILD
     - a tiny hash router (#home / #about / #contact / #orders /
       #confirmation?id=...) that shows exactly one .view at a time
     - "Menu" / "View Menu" links, which used to point at a Menu.html that
       never existed, now scroll to the "Choose a Shop" section

   BUGS FIXED
     1. openModal('cartModal') crashed with "Cannot read properties of null"
        because no element with that id existed. openModal/closeModal now
        no-op safely when the modal is missing.
     2. order/confirmation links used page URLs; they now use hash routes so
        they work inside the single document.
     3. the My Orders list and the receipt are re-rendered on every route
        change (previously they only ran once, via an inline <script>).
   ========================================================================== */


/* ==========================================================================
   1. MODALS
   ========================================================================== */

function openModal(modalId) {
    /* BUG FIX: guard against missing modals (e.g. there is no cart modal in
       this build, but the navbar Cart button still calls openModal). */
    const modal = document.getElementById(modalId);
    if (!modal) return;
    modal.style.display = "block";
}

function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (!modal) return;
    modal.style.display = "none";
}


/* ==========================================================================
   2. LOGIN / SIGN-UP STATE (localStorage)
   ========================================================================== */

let isLoggedIn = false;

function loginUser() {

    isLoggedIn = true;
    let username = localStorage.getItem("username");

    const label = document.getElementById("login-status");
    if (label) label.innerHTML = username || "Guest";

    closeModal("loginModal");

    localStorage.setItem("isLoggedIn", "true");
}

function signupUser() {
    const nameInput = document.getElementById("signup-name");
    if (!nameInput) return;

    localStorage.setItem("username", nameInput.value);

    const message = document.getElementById("signup-message");
    if (message) message.innerHTML = "✅ Account created successfully! Please log in.";

    setTimeout(() => {

        closeModal("signupModal");

        openModal("loginModal");

    }, 1500);
}

/* restore the saved login state */
function restoreLoginState() {
    const label = document.getElementById("login-status");
    if (!label) return;

    const username = localStorage.getItem("username");
    const loggedIn = localStorage.getItem("isLoggedIn");

    if (username && loggedIn === "true") {
        label.innerHTML = "👤 " + username;
        isLoggedIn = true;
    } else {
        label.innerHTML = "Log-In";
        isLoggedIn = false;
    }
}


/* ==========================================================================
   3. CONTACT FORM (front-end only for now)
   ========================================================================== */

function sendInquiry(event) {

    event.preventDefault();

    let name = document.getElementById("inq-name").value;
    let email = document.getElementById("inq-email").value;
    let subject = document.getElementById("inq-subject").value;
    let message = document.getElementById("inq-message").value;

    const result = document.getElementById("inquiry-result");

    if (name === "" || email === "" || subject === "" || message === "") {
        result.innerHTML = "❌ Please complete all fields.";
        return;
    }

    result.innerHTML = "✅ Inquiry submitted successfully!";
}


/* ==========================================================================
   4. ORDER DATA HELPERS (localStorage "database")
   ========================================================================== */

const STATUS_LABEL = {
    Pending: "Pending",
    Preparing: "Preparing",
    Ready: "Ready for Pickup",
    Completed: "Completed",
    Cancelled: "Cancelled"
};

const PAYMENT_STATUSES = ["Unpaid", "For verification", "Paid"];

/* "For verification" -> "For-verification" (used as a CSS class) */
function badgeClass(v) { return String(v).replace(/\s+/g, "-"); }

function peso(n) {
    return "₱" + Number(n).toFixed(2);
}

function escapeHTML(s) {
    return String(s).replace(/[&<>"']/g, c => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));
}

function getOrders() {
    let orders = [];
    try { orders = JSON.parse(localStorage.getItem("orders")) || []; } catch (e) { }
    return orders;
}

function placeOrder(items, shop, paymentMethod, pickupTime, proof) {
    let orders = [];
    try { orders = JSON.parse(localStorage.getItem("orders")) || []; } catch (e) { }
    let id = "COST-" + (1001 + orders.length);
    let paymentStatus = (paymentMethod === "E-Wallet QR" && proof) ? "For verification" : "Unpaid";
    orders.unshift({
        id, date: new Date().toISOString(), shop, status: "Pending",
        paymentStatus, paymentMethod, proof: proof || null, pickupTime: pickupTime || "ASAP", items
    });
    localStorage.setItem("orders", JSON.stringify(orders));

    /* was: window.location.href = "confirmation.html?id=" + id */
    location.hash = "#confirmation?id=" + encodeURIComponent(id);
}

function orderTotal(o) {
    return o.items.reduce((s, i) => s + i.qty * i.price, 0);
}

function fmtDate(d) {
    return new Date(d).toLocaleString("en-PH", { dateStyle: "medium", timeStyle: "short" });
}


/* ==========================================================================
   5. MY ORDERS RENDERING
   ========================================================================== */

const FILTERS = ["All", "Pending", "Preparing", "Ready", "Completed", "Cancelled"];

const DOT_COLOR = {
    All: "#930400",
    Pending: "#9a9a9a",
    Preparing: "#e0a100",
    Ready: "#2e8b57",
    Completed: "#69a0e8",
    Cancelled: "#777"
};

/* remembers the tab the user picked, so re-entering the view keeps it */
let activeOrderFilter = "All";

function renderOrders(filter) {
    if (filter) activeOrderFilter = filter;

    let box = document.getElementById("orders-list");
    let tabs = document.getElementById("order-tabs");
    if (!box || !tabs) return;

    let all = getOrders();
    let orders = all.filter(o => activeOrderFilter === "All" || o.status === activeOrderFilter);

    tabs.innerHTML = FILTERS.map(f => {
        let count = f === "All" ? all.length : all.filter(o => o.status === f).length;
        return `<button class="tab ${f === activeOrderFilter ? "active" : ""}" data-filter="${f}">
                    <i style="--c:${DOT_COLOR[f]}"></i>${STATUS_LABEL[f] || f} <small>${count}</small>
                </button>`;
    }).join("");

    tabs.querySelectorAll(".tab").forEach(t => {
        t.onclick = () => renderOrders(t.dataset.filter);
    });

    if (!orders.length) {
        box.innerHTML = `<div class="orders-empty">🍽️ ${all.length ? "No " + (STATUS_LABEL[activeOrderFilter] || activeOrderFilter).toLowerCase() + " orders." : "You have no orders yet."}<br>
            <a class="order-link" href="#home" data-scroll="stalls">Browse Menu →</a></div>`;
        return;
    }

    box.innerHTML = orders.map(o => `
        <a class="order-card" href="#confirmation?id=${encodeURIComponent(o.id)}">
            <div class="order-main">
                <div class="order-head">
                    <h3>${escapeHTML(o.id)} · ${escapeHTML(o.shop)}</h3>
                    <span>
                        <span class="badge ${o.status}">${STATUS_LABEL[o.status] || o.status}</span>
                        <span class="pay-badge ${badgeClass(o.paymentStatus || "Unpaid")}">${escapeHTML(o.paymentStatus || "Unpaid")}</span>
                    </span>
                </div>
                <p class="order-date">${fmtDate(o.date)} · ${escapeHTML(o.paymentMethod || "—")} · Pickup: ${escapeHTML(o.pickupTime || "ASAP")}</p>
                <p class="order-items">${o.items.map(i => `${i.qty} × ${escapeHTML(i.name)}`).join(", ")}</p>
                <span class="order-total">Total: ${peso(orderTotal(o))}</span>
            </div>
            <span class="chev">›</span>
        </a>`).join("");
}


/* ==========================================================================
   6. E-RECEIPT RENDERING
   ========================================================================== */

function renderReceipt() {
    const receiptEl = document.getElementById("receipt");
    if (!receiptEl) return;

    let orders = getOrders();

    /* the id now arrives through the hash: #confirmation?id=COST-1001 */
    let id = new URLSearchParams(currentRoute().query).get("id");
    let o = orders.find(x => x.id === id) || orders[0];

    if (!o) {
        receiptEl.innerHTML = `
            <div class="receipt-check" style="background:#69a0e8">🧾</div>
            <h2>No Receipt Yet</h2>
            <p class="receipt-note">Your e-receipt will appear here once you place an order.</p>
            <div class="receipt-actions">
                <a class="btn" style="margin:0" href="#home" data-scroll="stalls">Browse Menu</a>
                <a class="btn-line" href="#orders">My Orders</a>
            </div>`;
        return;
    }

    let rows = o.items.map(i =>
        `<tr><td>${escapeHTML(i.name)}</td><td class="num">${i.qty}</td><td class="num">${peso(i.price)}</td><td class="num">${peso(i.qty * i.price)}</td></tr>`
    ).join("");

    receiptEl.innerHTML = `
        <div class="receipt-check">✓</div>
        <h2>Order Confirmed!</h2>
        <p class="receipt-note">Show this e-receipt at the counter when you pick up.</p>
        <hr>
        <div class="receipt-meta">
            <div><span>Order ID</span><b>${escapeHTML(o.id)}</b></div>
            <div><span>Pickup Time</span><b>${escapeHTML(o.pickupTime || "ASAP")}</b></div>
            <div><span>Shop</span><b>${escapeHTML(o.shop)}</b></div>
            <div><span>Ordered On</span><b>${fmtDate(o.date)}</b></div>
            <div><span>Payment Method</span><b>${escapeHTML(o.paymentMethod || "—")}</b></div>
            <div><span>Payment Status</span><b><span class="pay-badge ${badgeClass(o.paymentStatus || "Unpaid")}">${escapeHTML(o.paymentStatus || "Unpaid")}</span></b></div>
        </div>
        <hr>
        <table class="receipt-table">
            <thead><tr><th>Item</th><th class="num">Qty</th><th class="num">Price</th><th class="num">Subtotal</th></tr></thead>
            <tbody>${rows}</tbody>
        </table>
        <div class="receipt-total"><span>Total</span><span>${peso(orderTotal(o))}</span></div>
        <hr>
        <div class="receipt-actions">
            <button class="btn" style="margin:0" onclick="window.print()">Print / Save as PDF</button>
            <a class="btn-line" href="#orders">My Orders</a>
        </div>`;
}


/* ==========================================================================
   7. HASH ROUTER
   --------------------------------------------------------------------------
   #home | #about | #contact | #orders | #confirmation?id=COST-1001
   Any unknown hash falls back to the home view.
   ========================================================================== */

const VIEWS = ["home", "about", "contact", "orders", "confirmation"];

function currentRoute() {
    /* strip the leading "#" and split "#confirmation?id=..." into route/query */
    let raw = (location.hash || "#home").replace(/^#/, "");
    let parts = raw.split("?");
    let route = parts[0];
    let query = parts.length > 1 ? parts.slice(1).join("?") : "";

    if (!VIEWS.includes(route)) route = "home";

    return { route: route, query: query };
}

let pendingScroll = null;

function runPendingScroll() {
    if (!pendingScroll) return;
    const el = document.getElementById(pendingScroll);
    pendingScroll = null;
    if (el) el.scrollIntoView({ behavior: "smooth" });
}

function showView(route) {

    /* show exactly one view */
    document.querySelectorAll(".view").forEach(v => {
        v.classList.toggle("is-active", v.dataset.view === route);
    });

    /* highlight the matching navbar link */
    document.querySelectorAll("[data-nav]").forEach(a => {
        a.classList.toggle("active", a.dataset.nav === route);
    });

    /* render the data-driven views every time they are opened */
    if (route === "orders") renderOrders();
    if (route === "confirmation") renderReceipt();
}

function handleRoute() {
    const route = currentRoute().route;

    showView(route);

    if (pendingScroll) {
        runPendingScroll();
    } else {
        window.scrollTo(0, 0);
    }
}

/* "Menu" / "View Menu" / "Browse Menu" -> scroll to the stalls section.
   If the hash does not change, no hashchange event fires, so scroll here. */
document.addEventListener("click", (e) => {
    const link = e.target.closest("[data-scroll]");
    if (!link) return;

    pendingScroll = link.dataset.scroll;

    if (currentRoute().route === "home") {
        runPendingScroll();
    }
});

window.addEventListener("hashchange", handleRoute);


/* ==========================================================================
   8. INIT
   ========================================================================== */

function init() {
    restoreLoginState();
    handleRoute();                 /* open the view named in the URL */
    if (!location.hash) location.hash = "#home";
}

init();
