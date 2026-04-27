<?php
/**
 * TJ Grill Admin — Dashboard Overview
 */
$pageTitle = 'Dashboard';
require_once __DIR__ . '/includes/auth-check.php';

// ── Statistics ──
$todayOrders = $db->count('orders', "DATE(created_at) = CURDATE()");
$todayRevenue = (float) ($db->selectValue(
    "SELECT COALESCE(SUM(total_amount), 0) FROM orders 
     WHERE DATE(created_at) = CURDATE() AND order_status != 'cancelled'"
) ?? 0);
$pendingOrderCount = $db->count('orders', "order_status = 'pending'");
$activeCatering = $db->count('catering_inquiries', "status IN ('new','reviewed','quoted')");
$totalCustomers = $db->count('users');
$totalRevenue = (float) ($db->selectValue(
    "SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE order_status = 'delivered'"
) ?? 0);

// ── Recent orders ──
$recentOrders = $db->selectAll(
    "SELECT order_id, order_number, first_name, last_name, total_amount, 
            order_status, payment_status, payment_method, created_at
     FROM orders ORDER BY created_at DESC LIMIT 10"
);

// ── 7-day revenue data ──
$salesData = $db->selectAll(
    "SELECT DATE(created_at) as day, 
            COALESCE(SUM(total_amount), 0) as revenue,
            COUNT(*) as order_count
     FROM orders 
     WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
       AND order_status != 'cancelled'
     GROUP BY DATE(created_at)
     ORDER BY day ASC"
);

// Build chart arrays for last 7 days
$chartLabels = [];
$chartRevenue = [];
$chartOrders = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-{$i} days"));
    $chartLabels[] = date('M d', strtotime($date));
    $found = false;
    foreach ($salesData as $row) {
        if ($row['day'] === $date) {
            $chartRevenue[] = (float) $row['revenue'];
            $chartOrders[] = (int) $row['order_count'];
            $found = true;
            break;
        }
    }
    if (!$found) {
        $chartRevenue[] = 0;
        $chartOrders[] = 0;
    }
}

// ── Popular Items ──
$popularItems = $db->selectAll(
    "SELECT oi.item_name, SUM(oi.quantity) as total_qty, 
            SUM(oi.line_total) as total_revenue
     FROM order_items oi
     JOIN orders o ON o.order_id = oi.order_id
     WHERE o.created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
       AND o.order_status != 'cancelled'
     GROUP BY oi.item_name
     ORDER BY total_qty DESC
     LIMIT 5"
);

// ── Order Status Distribution ──
$statusCounts = $db->selectAll(
    "SELECT order_status, COUNT(*) as cnt FROM orders GROUP BY order_status"
);
$statusMap = [];
foreach ($statusCounts as $sc) {
    $statusMap[$sc['order_status']] = (int) $sc['cnt'];
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>
<div class="dashboard-page">
    <!-- Page Header -->
    <div class="page-header">
        <div>
            <h1><i class="fas fa-th-large"></i> Dashboard</h1>
            <p class="page-subtitle">Welcome back, <?= e($adminInfo['name']) ?>. Here's what's happening today.</p>
        </div>
        <div class="page-actions">
            <a href="<?= getAdminUrl('orders/daily.php') ?>" class="btn btn-outline">
                <i class="fas fa-calendar-day"></i> Today's Deliveries
            </a>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon blue">
                <i class="fas fa-shopping-bag"></i>
            </div>
            <div class="stat-info">
                <h4>Today's Orders</h4>
                <div class="stat-value"><?= $todayOrders ?></div>
                <div class="stat-change neutral"><i class="fas fa-clock"></i> Updated just now</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon green">
                <i class="fas fa-peso-sign"></i>
            </div>
            <div class="stat-info">
                <h4>Today's Revenue</h4>
                <div class="stat-value"><?= formatPeso($todayRevenue) ?></div>
                <div class="stat-change neutral"><i class="fas fa-chart-line"></i> Daily total</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon orange">
                <i class="fas fa-clock"></i>
            </div>
            <div class="stat-info">
                <h4>Pending Orders</h4>
                <div class="stat-value"><?= $pendingOrderCount ?></div>
                <div class="stat-change <?= $pendingOrderCount > 0 ? 'down' : 'up' ?>">
                    <i class="fas fa-<?= $pendingOrderCount > 0 ? 'exclamation-triangle' : 'check' ?>"></i>
                    <?= $pendingOrderCount > 0 ? 'Action needed' : 'All clear' ?>
                </div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon yellow">
                <i class="fas fa-concierge-bell"></i>
            </div>
            <div class="stat-info">
                <h4>Active Catering</h4>
                <div class="stat-value"><?= $activeCatering ?></div>
                <div class="stat-change neutral"><i class="fas fa-utensils"></i> Inquiries open</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon purple">
                <i class="fas fa-users"></i>
            </div>
            <div class="stat-info">
                <h4>Total Customers</h4>
                <div class="stat-value"><?= $totalCustomers ?></div>
                <div class="stat-change neutral"><i class="fas fa-user-check"></i> Registered users</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon green">
                <i class="fas fa-coins"></i>
            </div>
            <div class="stat-info">
                <h4>Total Revenue</h4>
                <div class="stat-value"><?= formatPeso($totalRevenue) ?></div>
                <div class="stat-change neutral"><i class="fas fa-chart-bar"></i> All delivered orders</div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="quick-actions">
        <a href="<?= getAdminUrl('orders/daily.php') ?>" class="quick-action">
            <i class="fas fa-truck"></i> Today's Deliveries
        </a>
        <a href="<?= getAdminUrl('catering/') ?>" class="quick-action">
            <i class="fas fa-concierge-bell"></i> Catering Inquiries
            <?php if ($newCatering > 0): ?>
                <span class="qa-badge"><?= $newCatering ?></span>
            <?php endif; ?>
        </a>
        <a href="<?= getAdminUrl('reviews/pending.php') ?>" class="quick-action">
            <i class="fas fa-star"></i> Moderate Reviews
            <?php if ($pendingReviews > 0): ?>
                <span class="qa-badge"><?= $pendingReviews ?></span>
            <?php endif; ?>
        </a>
        <a href="<?= getAdminUrl('menu/add.php') ?>" class="quick-action">
            <i class="fas fa-plus-circle"></i> Add Menu Item
        </a>
    </div>

    <!-- Charts Row -->
    <div class="grid-2 mb-3">
        <!-- Revenue Chart -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-chart-line"></i> Revenue — Last 7 Days</h3>
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="revenueChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Orders by Status -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-chart-pie"></i> Orders by Status</h3>
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="statusChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="grid-2 mb-3">
        <!-- Recent Orders Table -->
        <div class="card table-card">
            <div class="card-header">
                <h3><i class="fas fa-receipt"></i> Recent Orders</h3>
                <a href="<?= getAdminUrl('orders/') ?>" class="btn btn-sm btn-outline">View All</a>
            </div>
            <div class="table-wrapper">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Order #</th>
                            <th>Customer</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recentOrders)): ?>
                            <tr><td colspan="6" class="text-center text-muted" style="padding:32px;">No orders yet</td></tr>
                        <?php else: ?>
                            <?php foreach ($recentOrders as $order): ?>
                            <tr>
                                <td><span class="cell-mono"><?= e($order['order_number']) ?></span></td>
                                <td>
                                    <span class="cell-name"><?= e($order['first_name'] . ' ' . substr($order['last_name'], 0, 1) . '.') ?></span>
                                </td>
                                <td class="cell-amount"><?= formatPeso((float)$order['total_amount']) ?></td>
                                <td><?= statusBadge($order['order_status']) ?></td>
                                <td class="text-muted text-sm"><?= timeAgoAdmin($order['created_at']) ?></td>
                                <td>
                                    <a href="<?= getAdminUrl('orders/view.php?id=' . $order['order_id']) ?>" class="btn btn-sm btn-ghost" title="View">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Popular Items -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-fire"></i> Popular Items — This Week</h3>
            </div>
            <div class="card-body">
                <?php if (empty($popularItems)): ?>
                    <div class="empty-state">
                        <i class="fas fa-utensils"></i>
                        <p>No order data yet this week</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($popularItems as $i => $item): ?>
                    <div class="d-flex align-center justify-between gap-1 mb-1" style="padding:8px 0;<?= $i < count($popularItems) - 1 ? 'border-bottom:1px solid var(--admin-border);' : '' ?>">
                        <div class="d-flex align-center gap-1">
                            <span style="width:24px;height:24px;border-radius:50%;background:var(--admin-bg);display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:700;color:var(--admin-text-secondary);"><?= $i + 1 ?></span>
                            <div>
                                <div class="cell-name"><?= e($item['item_name']) ?></div>
                                <div class="text-sm text-muted"><?= (int)$item['total_qty'] ?> sold</div>
                            </div>
                        </div>
                        <span class="cell-amount"><?= formatPeso((float)$item['total_revenue']) ?></span>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php
// Prepare JSON data for charts
$json_labels = json_encode($chartLabels);
$json_revenue = json_encode($chartRevenue);
$json_orders = json_encode($chartOrders);
$json_status = json_encode($statusMap);

$extraScripts = <<<SCRIPTS
<script>
// Revenue Chart
const revenueCtx = document.getElementById('revenueChart').getContext('2d');
new Chart(revenueCtx, {
    type: 'line',
    data: {
        labels: {$json_labels},
        datasets: [{
            label: 'Revenue (₱)',
            data: {$json_revenue},
            borderColor: '#d93025',
            backgroundColor: 'rgba(217, 48, 37, 0.08)',
            borderWidth: 2,
            fill: true,
            tension: 0.3,
            pointRadius: 4,
            pointBackgroundColor: '#d93025',
            pointBorderColor: '#fff',
            pointBorderWidth: 2,
        }, {
            label: 'Orders',
            data: {$json_orders},
            borderColor: '#3498db',
            backgroundColor: 'transparent',
            borderWidth: 2,
            borderDash: [5, 5],
            tension: 0.3,
            pointRadius: 3,
            pointBackgroundColor: '#3498db',
            yAxisID: 'y1',
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, padding: 16, font: { size: 12 } } } },
        scales: {
            y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,.05)' }, ticks: { font: { size: 11 }, callback: v => '₱' + v.toLocaleString() } },
            y1: { position: 'right', beginAtZero: true, grid: { display: false }, ticks: { font: { size: 11 }, stepSize: 1 } },
            x: { grid: { display: false }, ticks: { font: { size: 11 } } }
        }
    }
});

// Status Pie Chart
const statusCtx = document.getElementById('statusChart').getContext('2d');
const statusData = {$json_status};
const statusLabels = Object.keys(statusData).map(s => s.replace(/_/g, ' ').replace(/\\b\\w/g, c => c.toUpperCase()));
const statusValues = Object.values(statusData);
const statusColors = {
    pending: '#f39c12', confirmed: '#3498db', preparing: '#2c3e50',
    out_for_delivery: '#ffd700', delivered: '#27ae60', cancelled: '#e74c3c'
};
new Chart(statusCtx, {
    type: 'doughnut',
    data: {
        labels: statusLabels,
        datasets: [{
            data: statusValues,
            backgroundColor: Object.keys(statusData).map(s => statusColors[s] || '#94a3b8'),
            borderWidth: 2,
            borderColor: '#fff',
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { position: 'bottom', labels: { boxWidth: 12, padding: 12, font: { size: 11 } } }
        },
        cutout: '60%'
    }
});

// Toast notification system for new orders
let lastPendingCount = <?= $pendingOrderCount ?>;
setInterval(() => {
    fetch('<?= getAdminUrl('../api/admin/pending_count.php') ?>')
        .then(r => r.json())
        .then(data => {
            if (data.success && data.data && data.data.count > lastPendingCount) {
                const newOrders = data.data.count - lastPendingCount;
                showToast('🔔 ' + newOrders + ' new order' + (newOrders > 1 ? 's' : '') + ' arrived!');
                lastPendingCount = data.data.count;
                // Update the pending stat card
                const pendingEl = document.querySelector('.stat-card:nth-child(3) .stat-value');
                if (pendingEl) pendingEl.textContent = data.data.count;
            }
        })
        .catch(() => {});
}, 30000);

function showToast(message) {
    const toast = document.createElement('div');
    toast.className = 'toast-notification';
    toast.textContent = message;
    document.body.appendChild(toast);
    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateX(120%)';
        setTimeout(() => toast.remove(), 300);
    }, 5000);
}
</script>
SCRIPTS;

require_once __DIR__ . '/includes/footer.php';
