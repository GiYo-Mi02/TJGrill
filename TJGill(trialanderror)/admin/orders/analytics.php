<?php
/**
 * TJ Grill Admin — Sales Analytics
 */
$pageTitle = 'Sales Analytics';
require_once dirname(__DIR__) . '/includes/auth-check.php';

$range = $_GET['range'] ?? '7';
$days = (int)$range ?: 7;
if (!in_array($days, [7, 30, 90])) $days = 7;

// Daily revenue
$dailySales = $db->selectAll(
    "SELECT DATE(created_at) as day, 
            COALESCE(SUM(total_amount), 0) as revenue,
            COUNT(*) as orders
     FROM orders 
     WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
       AND order_status != 'cancelled'
     GROUP BY DATE(created_at) ORDER BY day ASC",
    [$days]
);

// Fill missing days
$labels = []; $revenues = []; $orderCounts = [];
for ($i = $days - 1; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-{$i} days"));
    $labels[] = date('M d', strtotime($d));
    $found = false;
    foreach ($dailySales as $row) {
        if ($row['day'] === $d) {
            $revenues[] = (float)$row['revenue'];
            $orderCounts[] = (int)$row['orders'];
            $found = true;
            break;
        }
    }
    if (!$found) { $revenues[] = 0; $orderCounts[] = 0; }
}

$totalRevenue = array_sum($revenues);
$totalOrders = array_sum($orderCounts);
$avgOrder = $totalOrders > 0 ? $totalRevenue / $totalOrders : 0;

// Popular items
$popularItems = $db->selectAll(
    "SELECT oi.item_name, SUM(oi.quantity) as qty, SUM(oi.line_total) as revenue
     FROM order_items oi JOIN orders o ON o.order_id = oi.order_id
     WHERE o.created_at >= DATE_SUB(CURDATE(), INTERVAL ? DAY) AND o.order_status != 'cancelled'
     GROUP BY oi.item_name ORDER BY qty DESC LIMIT 10",
    [$days]
);

// Payment method distribution
$paymentMethods = $db->selectAll(
    "SELECT payment_method, COUNT(*) as cnt, SUM(total_amount) as total
     FROM orders WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL ? DAY) AND order_status != 'cancelled'
     GROUP BY payment_method",
    [$days]
);

require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/sidebar.php';
?>

<ul class="breadcrumb">
    <li><a href="<?= getAdminUrl() ?>">Dashboard</a></li>
    <li class="separator"><i class="fas fa-chevron-right"></i></li>
    <li><a href="<?= getAdminUrl('orders/') ?>">Orders</a></li>
    <li class="separator"><i class="fas fa-chevron-right"></i></li>
    <li class="current">Analytics</li>
</ul>

<div class="page-header">
    <div>
        <h1><i class="fas fa-chart-bar"></i> Sales Analytics</h1>
        <p class="page-subtitle">Revenue and order insights for the last <?= $days ?> days</p>
    </div>
    <div class="page-actions">
        <a href="?range=7" class="btn btn-sm <?= $days === 7 ? 'btn-primary' : 'btn-outline' ?>">7 Days</a>
        <a href="?range=30" class="btn btn-sm <?= $days === 30 ? 'btn-primary' : 'btn-outline' ?>">30 Days</a>
        <a href="?range=90" class="btn btn-sm <?= $days === 90 ? 'btn-primary' : 'btn-outline' ?>">90 Days</a>
    </div>
</div>

<!-- Summary Cards -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon green"><i class="fas fa-peso-sign"></i></div>
        <div class="stat-info">
            <h4>Total Revenue</h4>
            <div class="stat-value"><?= formatPeso($totalRevenue) ?></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon blue"><i class="fas fa-shopping-bag"></i></div>
        <div class="stat-info">
            <h4>Total Orders</h4>
            <div class="stat-value"><?= $totalOrders ?></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon orange"><i class="fas fa-receipt"></i></div>
        <div class="stat-info">
            <h4>Average Order</h4>
            <div class="stat-value"><?= formatPeso($avgOrder) ?></div>
        </div>
    </div>
</div>

<!-- Revenue Chart -->
<div class="card mb-3">
    <div class="card-header">
        <h3><i class="fas fa-chart-line"></i> Revenue Trend</h3>
    </div>
    <div class="card-body">
        <div class="chart-container" style="height:350px;">
            <canvas id="revenueChart"></canvas>
        </div>
    </div>
</div>

<div class="grid-2 mb-3">
    <!-- Popular Items -->
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-fire"></i> Popular Items</h3>
        </div>
        <div class="card-body">
            <div class="chart-container chart-sm">
                <canvas id="itemsChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Payment Methods -->
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-wallet"></i> Payment Methods</h3>
        </div>
        <div class="card-body">
            <div class="chart-container chart-sm">
                <canvas id="paymentChart"></canvas>
            </div>
        </div>
    </div>
</div>

<?php
$jLabels = json_encode($labels);
$jRevenues = json_encode($revenues);
$jOrders = json_encode($orderCounts);
$jItemNames = json_encode(array_column($popularItems, 'item_name'));
$jItemQty = json_encode(array_map('intval', array_column($popularItems, 'qty')));
$jPayLabels = json_encode(array_map('strtoupper', array_column($paymentMethods, 'payment_method')));
$jPayValues = json_encode(array_map('intval', array_column($paymentMethods, 'cnt')));

$extraScripts = <<<SCRIPTS
<script>
// Revenue
new Chart(document.getElementById('revenueChart'), {
    type: 'line',
    data: {
        labels: {$jLabels},
        datasets: [{
            label: 'Revenue',
            data: {$jRevenues},
            borderColor: '#d93025',
            backgroundColor: 'rgba(217,48,37,.08)',
            fill: true, tension: .3, borderWidth: 2,
            pointRadius: 3, pointBackgroundColor: '#d93025',
        }, {
            label: 'Orders',
            data: {$jOrders},
            borderColor: '#3498db',
            borderDash: [5,5], borderWidth: 2, tension: .3,
            pointRadius: 2, yAxisID: 'y1',
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { position:'bottom', labels:{boxWidth:12,padding:16,font:{size:12}} } },
        scales: {
            y: { beginAtZero:true, grid:{color:'rgba(0,0,0,.04)'}, ticks:{font:{size:11}, callback:v=>'₱'+v.toLocaleString()} },
            y1: { position:'right', beginAtZero:true, grid:{display:false}, ticks:{font:{size:11},stepSize:1} },
            x: { grid:{display:false}, ticks:{font:{size:10}} }
        }
    }
});
// Items
new Chart(document.getElementById('itemsChart'), {
    type: 'bar',
    data: {
        labels: {$jItemNames},
        datasets: [{ label: 'Quantity Sold', data: {$jItemQty}, backgroundColor: '#d93025', borderRadius: 4 }]
    },
    options: {
        responsive: true, maintainAspectRatio: false, indexAxis: 'y',
        plugins: { legend:{display:false} },
        scales: { x:{beginAtZero:true,grid:{color:'rgba(0,0,0,.04)'},ticks:{font:{size:11}}}, y:{ticks:{font:{size:11}}} }
    }
});
// Payment
new Chart(document.getElementById('paymentChart'), {
    type: 'doughnut',
    data: {
        labels: {$jPayLabels},
        datasets: [{ data: {$jPayValues}, backgroundColor: ['#f39c12','#27ae60','#3498db'], borderWidth:2, borderColor:'#fff' }]
    },
    options: { responsive:true, maintainAspectRatio:false, cutout:'55%', plugins:{legend:{position:'bottom',labels:{boxWidth:12,padding:12,font:{size:11}}}} }
});
</script>
SCRIPTS;
require_once dirname(__DIR__) . '/includes/footer.php';
