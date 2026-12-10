/* ==========================================================================
   C.O.S.T. — SHOP PAGE SCRIPT  (buyer/shop_menu.php only)
   --------------------------------------------------------------------------
   Port of the view switching from
   "MADE BY ME AND BY RHIAN/shop2-main/js/script.js".

   shop2 has three views (overview / menu / checkout). On the PHP page the
   shop has two, because Checkout is the real buyer/checkout.php:
       overview  -> shop2's first screen (about the stall)
       menu      -> the real, database-driven menu
   #overview and #menu are the hashes, exactly like the shop2 build.

   The starting view comes from the page itself (data-start-view): overview
   normally, menu when the page was opened through a category link.
   ========================================================================== */

(function () {
    var VIEWS = ["overview", "menu"];

    var shell = document.querySelector("[data-start-view]");
    if (!shell) return;

    var startView = shell.getAttribute("data-start-view") || "overview";

    function routeFromHash() {
        var raw = (location.hash || "").replace(/^#/, "");
        return VIEWS.indexOf(raw) !== -1 ? raw : null;
    }

    function show(route) {
        if (VIEWS.indexOf(route) === -1) route = "overview";

        /* one view at a time, like shop2 */
        document.querySelectorAll(".view[data-view]").forEach(function (v) {
            v.classList.toggle("is-active", v.getAttribute("data-view") === route);
        });

        /* highlight the matching navbar link */
        document.querySelectorAll("[data-nav]").forEach(function (a) {
            a.classList.toggle("active", a.getAttribute("data-nav") === route);
        });
    }

    function update() {
        show(routeFromHash() || startView);
    }

    /* in-page links (#overview / #menu) switch views instead of scrolling */
    document.addEventListener("click", function (e) {
        var link = e.target.closest('a[href^="#"]');
        if (!link) return;

        var hash = link.getAttribute("href").slice(1);
        if (VIEWS.indexOf(hash) === -1) return;

        e.preventDefault();

        if (location.hash === "#" + hash) {
            show(hash);            /* same hash: no hashchange event fires */
        } else {
            location.hash = hash;
        }

        window.scrollTo({ top: 0, behavior: "smooth" });
    });

    window.addEventListener("hashchange", update);

    update();
})();
