<?php
require_once '../includes/dbh.php';
/** @var mysqli $conn */

// Seller-only guard (same as every other seller page in the main system)
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'seller') {
    $_SESSION['error'] = "Seller access only.";
    header("Location: " . BASE_URL . "index.php");
    exit;
}

$shop_id = (int)$_SESSION['shop_id'];

// Date filter: today (default) / this week / custom range
$filterType = $_GET['filter'] ?? 'today';
$today = date('Y-m-d');

if ($filterType === 'week') {
    $startDate = date('Y-m-d', strtotime('-6 days'));
    $endDate = $today;
} elseif ($filterType === 'custom') {
    $startDate = !empty($_GET['start_date']) ? $_GET['start_date'] : $today;
    $endDate = !empty($_GET['end_date']) ? $_GET['end_date'] : $today;
} else {
    $filterType = 'today';
    $startDate = $today;
    $endDate = $today;
}

// 1. DETAILED QUERY (main schema: orders.id / orders.buyer_id)
$detailedSql = "
    SELECT
        o.id AS order_id,
        o.order_code,
        u.full_name AS buyer_name,
        o.pickup_time,
        o.payment_method,
        o.total_amount,
        o.payment_status,
        o.order_status,
        o.created_at
    FROM orders o
    INNER JOIN users u ON o.buyer_id = u.id
    WHERE o.shop_id = ?
      AND o.order_status = 'Completed'
      AND DATE(o.created_at) BETWEEN ? AND ?
    ORDER BY o.created_at DESC
";
$stmtDetailed = mysqli_prepare($conn, $detailedSql);
mysqli_stmt_bind_param($stmtDetailed, "iss", $shop_id, $startDate, $endDate);
mysqli_stmt_execute($stmtDetailed);
$detailedRows = mysqli_fetch_all(mysqli_stmt_get_result($stmtDetailed), MYSQLI_ASSOC);

// 2. SUMMARY & STATISTICS QUERY
$summarySql = "
    SELECT
        DATE(created_at) AS sales_date,
        COUNT(*) AS total_orders,
        COALESCE(SUM(total_amount), 0) AS total_sales
    FROM orders
    WHERE shop_id = ?
      AND order_status = 'Completed'
      AND DATE(created_at) BETWEEN ? AND ?
    GROUP BY DATE(created_at)
    ORDER BY sales_date ASC
";
$stmtSummary = mysqli_prepare($conn, $summarySql);
mysqli_stmt_bind_param($stmtSummary, "iss", $shop_id, $startDate, $endDate);
mysqli_stmt_execute($stmtSummary);
$summaryRows = mysqli_fetch_all(mysqli_stmt_get_result($stmtSummary), MYSQLI_ASSOC);

// 3. TOP SELLING ITEMS QUERY (main schema: order_items.item_id -> shop_items.id)
$topItemsSql = "
    SELECT
        si.item_name,
        SUM(oi.quantity) AS qty_sold,
        COALESCE(SUM(oi.subtotal), 0) AS item_revenue
    FROM order_items oi
    INNER JOIN orders o ON oi.order_id = o.id
    INNER JOIN shop_items si ON oi.item_id = si.id
    WHERE o.shop_id = ?
      AND o.order_status = 'Completed'
      AND DATE(o.created_at) BETWEEN ? AND ?
    GROUP BY si.id, si.item_name
    ORDER BY qty_sold DESC
    LIMIT 5
";
$stmtItems = mysqli_prepare($conn, $topItemsSql);
mysqli_stmt_bind_param($stmtItems, "iss", $shop_id, $startDate, $endDate);
mysqli_stmt_execute($stmtItems);
$topItemsRows = mysqli_fetch_all(mysqli_stmt_get_result($stmtItems), MYSQLI_ASSOC);

$grandTotalSales = 0;
$grandTotalOrders = 0;
$salesLabels = [];
$salesValues = [];

foreach ($summaryRows as $row) {
    $grandTotalSales += (float)$row['total_sales'];
    $grandTotalOrders += (int)$row['total_orders'];
    $salesLabels[] = $row['sales_date'];
    $salesValues[] = (float)$row['total_sales'];
}

$avgOrderValue = $grandTotalOrders > 0 ? ($grandTotalSales / $grandTotalOrders) : 0;

$itemLabels = [];
$itemQtyValues = [];
foreach ($topItemsRows as $item) {
    $itemLabels[] = $item['item_name'];
    $itemQtyValues[] = (int)$item['qty_sold'];
}

$page_title = "Sales & Statistics - " . $_SESSION['shop_name'];
$extra_css = ['css/seller-stats.css']; // page styles ported from cost_statistics
include '../includes/navbar.php';
?>

<div class="stats-page container page-wrap">
    <!-- Title + Inline Filter Together -->
    <section class="top-bar">
        <div class="title-group">
            <div class="eyebrow">STALL #<?= $shop_id ?> • COMPLETED ORDERS</div>
            <h1>Sales Overview</h1>
            <p class="text-muted">
                Range: <strong><?= htmlspecialchars($startDate) ?></strong> to <strong><?= htmlspecialchars($endDate) ?></strong>
            </p>
        </div>

        <form method="GET" class="filter-inline">
            <button type="submit" name="filter" value="today"
                    class="filter-btn <?= $filterType === 'today' ? 'is-active' : '' ?>">
                Today
            </button>

            <button type="submit" name="filter" value="week"
                    class="filter-btn <?= $filterType === 'week' ? 'is-active' : '' ?>">
                This Week
            </button>

            <input type="date" name="start_date" value="<?= htmlspecialchars($startDate) ?>" aria-label="Start Date">
            <span class="mono-label">to</span>
            <input type="date" name="end_date" value="<?= htmlspecialchars($endDate) ?>" aria-label="End Date">

            <button type="submit" name="filter" value="custom"
                    class="filter-btn <?= $filterType === 'custom' ? 'is-active-blue' : '' ?>">
                Custom
            </button>
        </form>
    </section>

    <!-- Compact KPI Strip -->
    <section class="kpi-grid">
        <div class="card-red-blue kpi-mini">
            <div class="mono-label">TOTAL SALES</div>
            <div class="kpi-value">₱<?= number_format($grandTotalSales, 2) ?></div>
        </div>
        <div class="card-red-blue kpi-mini">
            <div class="mono-label">COMPLETED ORDERS</div>
            <div class="kpi-value"><?= $grandTotalOrders ?></div>
        </div>
        <div class="card-red-blue card-blue-accent kpi-mini">
            <div class="mono-label">AVG. ORDER VALUE</div>
            <div class="kpi-value">₱<?= number_format($avgOrderValue, 2) ?></div>
        </div>
    </section>

    <!-- Sub-Tabs Row -->
    <div class="tabs-row">
        <div class="subtabs" role="tablist">
            <button type="button" class="subtab-btn active" data-tab="statistics">Statistics</button>
            <button type="button" class="subtab-btn" data-tab="summary">Summary</button>
            <button type="button" class="subtab-btn" data-tab="detailed">Detailed</button>
        </div>
        <span class="badge badge-completed">Completed Only</span>
    </div>

    <!-- TAB 1: STATISTICS (Default) -->
    <section id="tab-statistics" class="tab-panel active">
        <div class="charts-grid">
            <div class="card chart-card">
                <div class="mono-label">REVENUE BY DATE</div>
                <h3>Daily Sales Trend (₱)</h3>
                <div class="chart-canvas-wrap">
                    <canvas id="dailySalesChart"></canvas>
                </div>
            </div>

            <div class="card chart-card">
                <div class="mono-label">MENU PERFORMANCE</div>
                <h3>Top Selling Items (Qty)</h3>
                <div class="chart-canvas-wrap">
                    <canvas id="topItemsChart"></canvas>
                </div>
            </div>
        </div>
    </section>

    <!-- TAB 2: SUMMARY -->
    <section id="tab-summary" class="tab-panel">
        <div class="card" style="padding: 16px;">
            <div class="mono-label">PER-DAY BREAKDOWN</div>
            <h3>Sales Summary</h3>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Completed Orders</th>
                            <th>Total Sales</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($summaryRows)): ?>
                            <tr>
                                <td colspan="3" class="text-muted">No completed sales recorded for this date range.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($summaryRows as $row): ?>
                                <tr>
                                    <td><?= htmlspecialchars($row['sales_date']) ?></td>
                                    <td><?= (int)$row['total_orders'] ?></td>
                                    <td><strong>₱<?= number_format((float)$row['total_sales'], 2) ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <!-- TAB 3: DETAILED -->
    <section id="tab-detailed" class="tab-panel">
        <div class="card" style="padding: 16px;">
            <div class="mono-label">TRANSACTION LOG</div>
            <h3>Detailed Completed Orders</h3>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Order Code</th>
                            <th>Buyer Name</th>
                            <th>Pickup Time</th>
                            <th>Payment Method</th>
                            <th>Status</th>
                            <th>Total Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($detailedRows)): ?>
                            <tr>
                                <td colspan="6" class="text-muted">No completed orders found for this date range.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($detailedRows as $row): ?>
                                <tr>
                                    <td><span class="mono-label" style="color: #930400;"><?= htmlspecialchars($row['order_code']) ?></span></td>
                                    <td><?= htmlspecialchars($row['buyer_name']) ?></td>
                                    <td><?= htmlspecialchars($row['pickup_time']) ?></td>
                                    <td><?= htmlspecialchars($row['payment_method']) ?></td>
                                    <td><span class="badge badge-ready"><?= htmlspecialchars($row['order_status']) ?></span></td>
                                    <td><strong>₱<?= number_format((float)$row['total_amount'], 2) ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const subtabBtns = document.querySelectorAll('.stats-page .subtab-btn');
    const tabPanels = document.querySelectorAll('.stats-page .tab-panel');

    subtabBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            const target = btn.dataset.tab;
            subtabBtns.forEach(b => b.classList.remove('active'));
            tabPanels.forEach(p => p.classList.remove('active'));

            btn.classList.add('active');
            document.getElementById('tab-' + target).classList.add('active');
        });
    });

    const redFill = '#930400';    // unified: --wine (was #8E161D)
    const redBorder = '#6f0300';  // unified: --wine-dark (was #680D13)
    const blueFill = '#69a0e8';   // unified: --sky (was #1D4ED8)
    const blueBorder = '#27456f'; // unified: navy (was #1E3A8A)

    new Chart(document.getElementById('dailySalesChart').getContext('2d'), {
        type: 'bar',
        data: {
            labels: <?= json_encode($salesLabels) ?>,
            datasets: [{
                label: 'Total Sales (₱)',
                data: <?= json_encode($salesValues) ?>,
                backgroundColor: redFill,
                borderColor: redBorder,
                borderWidth: 1,
                borderRadius: 5
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true } }
        }
    });

    new Chart(document.getElementById('topItemsChart').getContext('2d'), {
        type: 'bar',
        data: {
            labels: <?= json_encode($itemLabels) ?>,
            datasets: [{
                label: 'Quantity Sold',
                data: <?= json_encode($itemQtyValues) ?>,
                backgroundColor: blueFill,
                borderColor: blueBorder,
                borderWidth: 1,
                borderRadius: 5
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            indexAxis: 'y',
            plugins: { legend: { display: false } },
            scales: { x: { beginAtZero: true, ticks: { stepSize: 1 } } }
        }
    });
</script>

<?php include '../includes/footer.php'; ?>
