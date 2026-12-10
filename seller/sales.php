<?php
require_once '../includes/dbh.php';
/** @var mysqli $conn */

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'seller') {
    $_SESSION['error'] = "Seller access only.";
    header("Location: " . BASE_URL . "index.php");
    exit;
}

$shop_id = (int)$_SESSION['shop_id'];
$range = $_GET['range'] ?? 'today';
$today = date('Y-m-d');

if ($range === 'week') {
    $start_date = date('Y-m-d', strtotime('monday this week'));
    $end_date = $today;
} elseif ($range === 'custom' && !empty($_GET['start']) && !empty($_GET['end'])) {
    $start_date = $_GET['start'];
    $end_date = $_GET['end'];
} else {
    $range = 'today';
    $start_date = $today;
    $end_date = $today;
}

// 1. Summary totals (Hindi kasama ang Cancelled orders)
$kpiStmt = mysqli_prepare($conn, "
    SELECT COUNT(*) AS total_orders, COALESCE(SUM(total_amount), 0) AS total_sales 
    FROM orders 
    WHERE shop_id = ? AND order_status != 'Cancelled' AND DATE(created_at) BETWEEN ? AND ?
");
mysqli_stmt_bind_param($kpiStmt, "iss", $shop_id, $start_date, $end_date);
mysqli_stmt_execute($kpiStmt);
$kpi = mysqli_fetch_assoc(mysqli_stmt_get_result($kpiStmt));

// 2. Summary per item (Para sa Chart at Summary Table)
$sumStmt = mysqli_prepare($conn, "
    SELECT oi.item_name, SUM(oi.quantity) AS total_qty, SUM(oi.subtotal) AS total_rev
    FROM order_items oi
    JOIN orders o ON oi.order_id = o.id
    WHERE o.shop_id = ? AND o.order_status != 'Cancelled' AND DATE(o.created_at) BETWEEN ? AND ?
    GROUP BY oi.item_name
    ORDER BY total_qty DESC
");
mysqli_stmt_bind_param($sumStmt, "iss", $shop_id, $start_date, $end_date);
mysqli_stmt_execute($sumStmt);
$sumRes = mysqli_stmt_get_result($sumStmt);

$summary_rows = [];
$chart_labels = [];
$chart_data = [];
while ($r = mysqli_fetch_assoc($sumRes)) {
    $summary_rows[] = $r;
    $chart_labels[] = $r['item_name'];
    $chart_data[] = (int)$r['total_qty'];
}
$best_seller = $summary_rows[0]['item_name'] ?? 'None yet';

// 3. Detailed rows (Bawat order)
$detStmt = mysqli_prepare($conn, "
    SELECT o.*, u.full_name AS buyer_name 
    FROM orders o 
    JOIN users u ON o.buyer_id = u.id
    WHERE o.shop_id = ? AND o.order_status != 'Cancelled' AND DATE(o.created_at) BETWEEN ? AND ?
    ORDER BY o.created_at DESC
");
mysqli_stmt_bind_param($detStmt, "iss", $shop_id, $start_date, $end_date);
mysqli_stmt_execute($detStmt);
$detRes = mysqli_stmt_get_result($detStmt);

$page_title = "Sales Analytics - " . $_SESSION['shop_name'];
include '../includes/navbar.php';
?>

<!-- white text for readability over the photo background -->
<h1 style="margin-bottom:14px; color: #fff; text-shadow: 0 2px 8px rgba(0,0,0,0.45);"><?= htmlspecialchars($_SESSION['shop_name']) ?> - Sales Report</h1>

<!-- Date Filter Bar -->
<div class="card" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:20px; padding:14px 18px;">
    <div style="display:flex; gap:8px;">
        <a href="?range=today" class="btn btn-sm <?= $range === 'today' ? 'btn-primary' : 'btn-outline' ?>">Today</a>
        <a href="?range=week" class="btn btn-sm <?= $range === 'week' ? 'btn-primary' : 'btn-outline' ?>">This Week</a>
    </div>

    <form method="GET" style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
        <input type="hidden" name="range" value="custom">
        <input type="date" name="start" value="<?= htmlspecialchars($start_date) ?>" class="form-control" style="width:auto; padding:6px;">
        <span>to</span>
        <input type="date" name="end" value="<?= htmlspecialchars($end_date) ?>" class="form-control" style="width:auto; padding:6px;">
        <button type="submit" class="btn btn-outline btn-sm">Apply</button>
    </form>
</div>

<!-- 3 Sub-Tabs -->
<div style="display:flex; gap:8px; margin-bottom:20px;">
    <button type="button" id="btnStats" class="btn btn-primary btn-sm" onclick="showTab('stats')">Statistics</button>
    <button type="button" id="btnSummary" class="btn btn-outline btn-sm" onclick="showTab('summary')">Summary</button>
    <button type="button" id="btnDetailed" class="btn btn-outline btn-sm" onclick="showTab('detailed')">Detailed</button>
</div>

<!-- TAB 1: STATISTICS (Default) -->
<div id="tabStats">
    <div class="grid" style="margin-bottom:20px;">
        <div class="card">
            <p style="color:var(--muted); font-size:0.88rem;">Total Sales</p>
            <h2 style="color:var(--primary);">₱<?= number_format($kpi['total_sales'], 2) ?></h2>
        </div>
        <div class="card">
            <p style="color:var(--muted); font-size:0.88rem;">Total Orders</p>
            <h2><?= (int)$kpi['total_orders'] ?></h2>
        </div>
        <div class="card">
            <p style="color:var(--muted); font-size:0.88rem;">Best-Selling Item</p>
            <h2 style="color:var(--accent); font-size:1.3rem;"><?= htmlspecialchars($best_seller) ?></h2>
        </div>
    </div>

    <div class="card">
        <h3 style="margin-bottom:14px;">Items Sold Breakdown</h3>
        <?php if (empty($chart_labels)): ?>
            <p style="color:var(--muted);">Walang sales data sa napiling date range.</p>
        <?php else: ?>
            <canvas id="salesChart" height="110"></canvas>
        <?php endif; ?>
    </div>
</div>

<!-- TAB 2: SUMMARY TABLE -->
<div id="tabSummary" style="display:none;">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Item Name</th>
                    <th>Total Qty Sold</th>
                    <th>Total Revenue</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($summary_rows)): ?>
                    <tr><td colspan="3" style="text-align:center; color:var(--muted);">No data found.</td></tr>
                <?php else: ?>
                    <?php foreach ($summary_rows as $sr): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($sr['item_name']) ?></strong></td>
                            <td><?= $sr['total_qty'] ?></td>
                            <td><strong>₱<?= number_format($sr['total_rev'], 2) ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- TAB 3: DETAILED TABLE -->
<div id="tabDetailed" style="display:none;">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Buyer Name</th>
                    <th>Pickup Time</th>
                    <th>Payment</th>
                    <th>Status</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($detRes) === 0): ?>
                    <tr><td colspan="6" style="text-align:center; color:var(--muted);">No orders found.</td></tr>
                <?php else: ?>
                    <?php while ($dr = mysqli_fetch_assoc($detRes)): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($dr['order_code']) ?></strong></td>
                            <td><?= htmlspecialchars($dr['buyer_name']) ?></td>
                            <td><?= date('h:i A', strtotime($dr['pickup_time'])) ?></td>
                            <td><?= htmlspecialchars($dr['payment_status']) ?></td>
                            <td><?= htmlspecialchars($dr['order_status']) ?></td>
                            <td><strong>₱<?= number_format($dr['total_amount'], 2) ?></strong></td>
                        </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
function showTab(tab) {
    document.getElementById('tabStats').style.display = (tab === 'stats') ? 'block' : 'none';
    document.getElementById('tabSummary').style.display = (tab === 'summary') ? 'block' : 'none';
    document.getElementById('tabDetailed').style.display = (tab === 'detailed') ? 'block' : 'none';

    document.getElementById('btnStats').className = (tab === 'stats') ? 'btn btn-primary btn-sm' : 'btn btn-outline btn-sm';
    document.getElementById('btnSummary').className = (tab === 'summary') ? 'btn btn-primary btn-sm' : 'btn btn-outline btn-sm';
    document.getElementById('btnDetailed').className = (tab === 'detailed') ? 'btn btn-primary btn-sm' : 'btn btn-outline btn-sm';
}

<?php if (!empty($chart_labels)): ?>
new Chart(document.getElementById('salesChart'), {
    type: 'bar',
    data: {
        labels: <?= json_encode($chart_labels) ?>,
        datasets: [{
            label: 'Quantity Sold',
            data: <?= json_encode($chart_data) ?>,
            backgroundColor: '#930400',
            borderRadius: 6
        }]
    },
    options: {
        responsive: true,
        scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
    }
});
<?php endif; ?>
</script>

<?php include '../includes/footer.php'; ?>