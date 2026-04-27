<?php
/**
 * TJ Grill Admin — Daily Delivery Schedule
 */
$pageTitle = 'Daily Schedule';
require_once dirname(__DIR__) . '/includes/auth-check.php';

$date = $_GET['date'] ?? date('Y-m-d');
$prevDate = date('Y-m-d', strtotime($date . ' -1 day'));
$nextDate = date('Y-m-d', strtotime($date . ' +1 day'));
$displayDate = date('l, F j, Y', strtotime($date));

$orders = $db->selectAll(
    "SELECT o.order_id, o.order_number, o.first_name, o.last_name, o.phone,
            o.street_address, o.barangay, o.city, o.landmark, o.delivery_time,
            o.total_amount, o.payment_method, o.payment_status, o.order_status
     FROM orders o
     WHERE o.delivery_date = ? AND o.order_status != 'cancelled'
     ORDER BY o.delivery_time ASC, o.created_at ASC",
    [$date]
);

// Group by time slot
$grouped = [];
foreach ($orders as $o) {
    $slot = $o['delivery_time'] ?: 'Unscheduled';
    $grouped[$slot][] = $o;
}

$totalForDay = count($orders);
$totalRevenue = array_sum(array_column($orders, 'total_amount'));

require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/sidebar.php';
?>

<ul class="breadcrumb">
    <li><a href="<?= getAdminUrl() ?>">Dashboard</a></li>
    <li class="separator"><i class="fas fa-chevron-right"></i></li>
    <li><a href="<?= getAdminUrl('orders/') ?>">Orders</a></li>
    <li class="separator"><i class="fas fa-chevron-right"></i></li>
    <li class="current">Daily Schedule</li>
</ul>

<div class="page-header">
    <div>
        <h1><i class="fas fa-calendar-day"></i> Daily Delivery Schedule</h1>
        <p class="page-subtitle"><?= $totalForDay ?> deliveries — <?= formatPeso($totalRevenue) ?> total</p>
    </div>
    <div class="page-actions">
        <button onclick="window.print()" class="btn btn-outline"><i class="fas fa-print"></i> Print Schedule</button>
    </div>
</div>

<!-- Date Navigator -->
<div class="card mb-3">
    <div class="card-body d-flex align-center justify-between" style="padding:12px 20px;">
        <a href="?date=<?= $prevDate ?>" class="btn btn-outline btn-sm"><i class="fas fa-chevron-left"></i> Previous Day</a>
        <div class="d-flex align-center gap-1">
            <i class="fas fa-calendar" style="color:var(--admin-secondary);"></i>
            <strong style="font-size:16px;"><?= $displayDate ?></strong>
            <input type="date" value="<?= e($date) ?>" onchange="window.location='?date='+this.value" class="form-control" style="width:auto;padding:5px 10px;font-size:12px;margin-left:8px;">
        </div>
        <a href="?date=<?= $nextDate ?>" class="btn btn-outline btn-sm">Next Day <i class="fas fa-chevron-right"></i></a>
    </div>
</div>

<?php if (empty($grouped)): ?>
    <div class="card">
        <div class="empty-state">
            <i class="fas fa-calendar-check"></i>
            <h3>No deliveries scheduled</h3>
            <p>There are no deliveries scheduled for <?= date('M d, Y', strtotime($date)) ?>.</p>
        </div>
    </div>
<?php else: ?>
    <?php foreach ($grouped as $slot => $slotOrders): ?>
    <div class="card mb-2">
        <div class="card-header">
            <h3><i class="fas fa-clock"></i> <?= e($slot) ?> <span class="badge badge-info" style="margin-left:8px;"><?= count($slotOrders) ?> order<?= count($slotOrders) > 1 ? 's' : '' ?></span></h3>
        </div>
        <div class="table-wrapper">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Order #</th>
                        <th>Customer</th>
                        <th>Address</th>
                        <th>Total</th>
                        <th>Payment</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($slotOrders as $o): ?>
                    <tr>
                        <td><span class="cell-mono"><?= e($o['order_number']) ?></span></td>
                        <td>
                            <div class="cell-name"><?= e($o['first_name'] . ' ' . $o['last_name']) ?></div>
                            <div class="text-sm text-muted"><?= e($o['phone']) ?></div>
                        </td>
                        <td>
                            <div style="max-width:260px;">
                                <?= e($o['street_address'] . ', ' . $o['barangay']) ?>
                                <?php if ($o['landmark']): ?>
                                    <div class="text-sm text-muted">Near: <?= e($o['landmark']) ?></div>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="cell-amount"><?= formatPeso((float)$o['total_amount']) ?></td>
                        <td>
                            <span class="badge badge-secondary"><?= strtoupper(e($o['payment_method'])) ?></span>
                            <?= statusBadge($o['payment_status']) ?>
                        </td>
                        <td><?= statusBadge($o['order_status']) ?></td>
                        <td>
                            <a href="<?= getAdminUrl('orders/view.php?id=' . $o['order_id']) ?>" class="btn btn-sm btn-ghost"><i class="fas fa-eye"></i></a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
