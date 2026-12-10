const STATUS_LABEL = {
    Pending: "Pending",
    Preparing: "Preparing",
    Ready: "Ready for Pickup",
    Completed: "Completed",
    Cancelled: "Cancelled"
};
const PAYMENT_STATUSES = ["Unpaid", "For verification", "Paid"];

function badgeClass(v){ return String(v).replace(/\s+/g, "-"); }

function peso(n){
    return "₱" + Number(n).toFixed(2);
}

function escapeHTML(s){
    return String(s).replace(/[&<>"']/g, c => ({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c]));
}

function getOrders(){
    let orders = [];
    try { orders = JSON.parse(localStorage.getItem("orders")) || []; } catch(e){}
    return orders;
}

function placeOrder(items, shop, paymentMethod, pickupTime, proof){
    let orders = [];
    try { orders = JSON.parse(localStorage.getItem("orders")) || []; } catch(e){}
    let id = "COST-" + (1001 + orders.length);
    let paymentStatus = (paymentMethod === "E-Wallet QR" && proof) ? "For verification" : "Unpaid";
    orders.unshift({ id, date:new Date().toISOString(), shop, status:"Pending",
        paymentStatus, paymentMethod, proof: proof || null, pickupTime: pickupTime || "ASAP", items });
    localStorage.setItem("orders", JSON.stringify(orders));
    window.location.href = "../html/confirmation.html?id=" + id;
}

function orderTotal(o){
    return o.items.reduce((s,i)=> s + i.qty * i.price, 0);
}

function fmtDate(d){
    return new Date(d).toLocaleString("en-PH", { dateStyle:"medium", timeStyle:"short" });
}
