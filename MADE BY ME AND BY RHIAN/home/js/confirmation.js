function renderReceipt(){
    let orders = getOrders();
    let id = new URLSearchParams(location.search).get("id");
    let o = orders.find(x => x.id === id) || orders[0];

    if(!o){
        document.getElementById("receipt").innerHTML = `
            <div class="receipt-check" style="background:#69a0e8">🧾</div>
            <h2>No Receipt Yet</h2>
            <p class="receipt-note">Your e-receipt will appear here once you place an order.</p>
            <div class="receipt-actions">
                <a class="btn" style="margin:0" href="../html/Menu.html">Browse Menu</a>
                <a class="btn-line" href="../html/orders.html">My Orders</a>
            </div>`;
        return;
    }
    let rows = o.items.map(i =>
        `<tr><td>${escapeHTML(i.name)}</td><td class="num">${i.qty}</td><td class="num">${peso(i.price)}</td><td class="num">${peso(i.qty*i.price)}</td></tr>`
    ).join("");

    document.getElementById("receipt").innerHTML = `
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
            <a class="btn-line" href="../html/orders.html">My Orders</a>
        </div>`;
}
