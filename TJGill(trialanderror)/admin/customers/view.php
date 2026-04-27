<?php
/**
 * TJ Grill Admin — Customer Detail View
 */
$pageTitle = 'Customer Details';
require_once dirname(__DIR__) . '/includes/auth-check.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: ' . getAdminUrl('customers/')); exit; }

$customer = $db->selectOne("SELECT * FROM users WHERE user_id = ?", [$id]);
if (!$customer) { header('Location: ' . getAdminUrl('customers/')); exit; }

// Stats
$stats = $db->selectOne(
    "SELECT COUNT(*) as order_count, COALESCE(SUM(total_amount), 0) as total_spent,
            AVG(total_amount) as avg_order
     FROM orders WHERE user_id = ? AND order_status != 'cancelled'",
    [$id]
);

// Recent orders
$orders = $db->selectAll(
    "SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC LIMIT 10",
    [$id]
);

// Reviews
$reviews = $db->selectAll(
    "SELECT * FROM reviews WHERE user_id = ? ORDER BY created_at DESC",
    [$id]
);

// Catering
$catering = $db->selectAll(
    "SELECT * FROM catering_inquiries WHERE user_id = ? ORDER BY created_at DESC",
    [$id]
);

require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/sidebar.php';
?>

<ul class="breadcrumb">
    <li><a href="<?= getAdminUrl() ?>">Dashboard</a></li>
    <li class="separator"><i class="fas fa-chevron-right"></i></li>
    <li><a href="<?= getAdminUrl('customers/') ?>">Customers</a></li>
    <li class="separator"><i class="fas fa-chevron-right"></i></li>
    <li class="current"><?= e($customer['first_name'] . ' ' . $customer['last_name']) ?></li>
</ul>

<div class="page-header">
    <div style="display:flex;align-items:center;gap:16px;">
        <div class="review-avatar" style="width:56px;height:56px;font-size:1.4rem;">
            <?= strtoupper(substr($customer['first_name'], 0, 1)) ?>
        </div>
        <div>
            <h1><?= e($customer['first_name'] . ' ' . $customer['last_name']) ?></h1>
            <p class="page-subtitle">Customer since <?= formatDate($customer['created_at']) ?></p>
        </div>
    </div>
</div>

<!-- Stats -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon blue"><i class="fas fa-shopping-bag"></i></div>
        <div class="stat-info">
            <h4>Total Orders</h4>
            <div class="stat-value"><?= $stats['order_count'] ?></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green"><i class="fas fa-peso-sign"></i></div>
        <div class="stat-info">
            <h4>Total Spent</h4>
            <div class="stat-value"><?= formatPeso($stats['total_spent']) ?></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon orange"><i class="fas fa-receipt"></i></div>
        <div class="stat-info">
            <h4>Avg. Order</h4>
            <div class="stat-value"><?= formatPeso($stats['avg_order'] ?? 0) ?></div>
        </div>
    </div>
</div>

<div class="grid-2">
    <!-- Contact Info -->
    <div class="card mb-3">
        <div class="card-header"><h3><i class="fas fa-address-card"></i> Contact Information</h3></div>
        <div class="card-body">
            <div class="detail-grid">
                <div class="detail-row">
                    <span class="detail-label">Email</span>
                    <span class="detail-value"><a href="mailto:<?= e($customer['email']) ?>"><?= e($customer['email']) ?></a></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Phone</span>
                    <span class="detail-value"><?= e($customer['phone'] ?? 'Not provided') ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Verified</span>
                    <span class="detail-value">
                        <?= $customer['is_verified'] ? '<span class="badge badge-success">Yes</span>' : '<span class="badge badge-secondary">No</span>' ?>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- Reviews -->
    <div class="card mb-3">
        <div class="card-header"><h3><i class="fas fa-star"></i> Reviews (<?= count($reviews) ?>)</h3></div>
        <div class="card-body">
            <?php if (empty($reviews)): ?>
                <p class="text-muted">No reviews submitted.</p>
            <?php else: ?>
                <?php foreach ($reviews as $rev): ?>
                <div style="border-bottom:1px solid #e2e8f0;padding:10px 0;">
                    <div>
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <i class="fas fa-star" style="font-size:.75rem;color:<?= $i <= $rev['rating'] ? '#ffd700' : '#ddd' ?>;"></i>
                        <?php endfor; ?>
                        <span class="badge badge-<?= $rev['status'] === 'approved' ? 'success' : ($rev['status'] === 'pending' ? 'warning' : 'danger') ?> badge-sm"><?= ucfirst($rev['status']) ?></span>
                    </div>
                    <p style="margin:4px 0;font-size:.85rem;"><?= e(substr($rev['review_text'], 0, 100)) ?><?= strlen($rev['review_text']) > 100 ? '...' : '' ?></p>
                    <small class="text-muted"><?= timeAgoAdmin($rev['created_at']) ?></small>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Recent Orders -->
<div class="card mb-3">
    <div class="card-header">
        <h3><i class="fas fa-shopping-bag"></i> Recent Orders</h3>
    </div>
    <?php if (empty($orders)): ?>
    <div class="card-body"><p class="text-muted">No orders yet.</p></div>
    <?php else: ?>
    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Order #</th>
                    <th>Date</th>
                    <th>Total</th>
                    <th>Payment</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $order): ?>
                <tr>
                    <td><strong>#<?= $order['order_id'] ?></strong></td>
                    <td><?= formatDate($order['created_at']) ?></td>
                    <td><?= formatPeso($order['total_amount']) ?></td>
                    <td><span class="badge badge-info"><?= strtoupper($order['payment_method']) ?></span></td>
                    <td><?= statusBadge($order['order_status']) ?></td>
                    <td>
                        <a href="<?= getAdminUrl('orders/view.php?id=' . $order['order_id']) ?>" class="btn btn-sm btn-outline">
                            <i class="fas fa-eye"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php if (!empty($catering)): ?>
<div class="card">
    <div class="card-header"><h3><i class="fas fa-concierge-bell"></i> Catering Inquiries (<?= count($catering) ?>)</h3></div>
    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Event</th>
                    <th>Date</th>
                    <th>Guests</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($catering as $cat): ?>
                <tr>
                    <td>#<?= $cat['inquiry_id'] ?></td>
                    <td><?= ucfirst(e($cat['event_type'])) ?></td>
                    <td><?= formatDate($cat['event_date']) ?></td>
                    <td><?= $cat['guest_count'] ?></td>
                    <td><span class="badge badge-<?= $cat['status'] === 'confirmed' ? 'success' : ($cat['status'] === 'new' ? 'warning' : 'info') ?>"><?= ucfirst($cat['status']) ?></span></td>
                    <td><a href="<?= getAdminUrl('catering/view.php?id=' . $cat['inquiry_id']) ?>" class="btn btn-sm btn-outline"><i class="fas fa-eye"></i></a></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
