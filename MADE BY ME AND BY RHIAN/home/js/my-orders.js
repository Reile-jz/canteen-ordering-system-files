const FILTERS = ["All", "Pending", "Preparing", "Ready", "Completed", "Cancelled"];

const DOT_COLOR = {
    All: "#930400",
    Pending: "#9a9a9a",
    Preparing: "#e0a100",
    Ready: "#2e8b57",
    Completed: "#69a0e8",
    Cancelled: "#777"
};

function renderOrders(filter){
    let all = getOrders();
    let orders = all.filter(o => filter === "All" || o.status === filter);
    let box = document.getElementById("orders-list");
    let tabs = document.getElementById("order-tabs");

    tabs.innerHTML = FILTERS.map(f => {
        let count = f === "All" ? all.length : all.filter(o => o.status === f).length;
        return `<button class="tab ${f === filter ? "active" : ""}" data-filter="${f}">
                    <i style="--c:${DOT_COLOR[f]}"></i>${STATUS_LABEL[f] || f} <small>${count}</small>
                </button>`;
    }).join("");

    tabs.querySelectorAll(".tab").forEach(t => {
        t.onclick = () => renderOrders(t.dataset.filter);
    });

    if(!orders.length){
        box.innerHTML = `<div class="orders-empty">🍽️ ${all.length ? "No " + (STATUS_LABEL[filter] || filter).toLowerCase() + " orders." : "You have no orders yet."}<br>
            <a class="order-link" href="../html/Menu.html">Browse Menu →</a></div>`;
        return;
    }

    box.innerHTML = orders.map(o => `
        <a class="order-card" href="../html/confirmation.html?id=${encodeURIComponent(o.id)}">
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
