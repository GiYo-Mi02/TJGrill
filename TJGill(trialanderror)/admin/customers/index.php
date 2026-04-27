<?php
/**
 * TJ Grill Admin — Customers List
 */
$pageTitle = 'Customers';
require_once dirname(__DIR__) . '/includes/auth-check.php';

$search = $_GET['search'] ?? '';
$sort = $_GET['sort'] ?? 'newest';

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 25;
$offset = ($page - 1) * $perPage;

$where = [];
$params = [];
if ($search) {
    $where[] = "(u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}
$whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$orderBy = match($sort) {
    'name' => 'u.first_name ASC, u.last_name ASC',
    'orders' => 'order_count DESC',
    'spent' => 'total_spent DESC',
    default => 'u.created_at DESC',
};

$customers = $db->selectAll(
    "SELECT u.*, 
            COUNT(DISTINCT o.order_id) as order_count,
            COALESCE(SUM(o.total_amount), 0) as total_spent,
            MAX(o.created_at) as last_order_date
     FROM users u
     LEFT JOIN orders o ON o.user_id = u.user_id AND o.order_status != 'cancelled'
     {$whereClause}
     GROUP BY u.user_id
     ORDER BY {$orderBy}
     LIMIT {$perPage} OFFSET {$offset}",
    $params
);

$totalCustomers = $db->selectOne(
    "SELECT COUNT(*) as cnt FROM users u {$whereClause}",
    $params
)['cnt'] ?? 0;
$totalPages = ceil($totalCustomers / $perPage);

require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/sidebar.php';
?>

<div class="page-header">
    <div>
        <h1><i class="fas fa-users"></i> Customers</h1>
        <p class="page-subtitle"><?= $totalCustomers ?> registered customers</p>
    </div>
</div>

<!-- Filters -->
<div class="filters-bar">
    <form method="get" class="filter-form">
        <div class="filter-group">
            <select name="sort" class="filter-select" onchange="this.form.submit()">
                <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest First</option>
                <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Name A-Z</option>
                <option value="orders" <?= $sort === 'orders' ? 'selected' : '' ?>>Most Orders</option>
                <option value="spent" <?= $sort === 'spent' ? 'selected' : '' ?>>Highest Spent</option>
            </select>
        </div>
        <div class="search-box">
            <i class="fas fa-search"></i>
            <input type="text" name="search" placeholder="Search customers..." value="<?= e($search) ?>">
        </div>
    </form>
</div>

<?php if (empty($customers)): ?>
<div class="empty-state">
    <i class="fas fa-users"></i>
    <h3>No Customers Found</h3>
    <p>No customers match your search criteria.</p>
</div>
<?php else: ?>

<div class="card">
    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Customer</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Orders</th>
                    <th>Total Spent</th>
                    <th>Last Order</th>
                    <th>Joined</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($customers as $cust): ?>
                <tr>
                    <td>
                        <div style="display:flex;align-items:center;gap:10px;">
                            <div class="review-avatar"><?= strtoupper(substr($cust['first_name'], 0, 1)) ?></div>
                            <strong><?= e($cust['first_name'] . ' ' . $cust['last_name']) ?></strong>
                        </div>
                    </td>
                    <td><?= e($cust['email']) ?></td>
                    <td><?= e($cust['phone'] ?? '-') ?></td>
                    <td><span class="badge badge-info"><?= $cust['order_count'] ?></span></td>
                    <td><strong><?= formatPeso($cust['total_spent']) ?></strong></td>
                    <td><?= $cust['last_order_date'] ? timeAgoAdmin($cust['last_order_date']) : '-' ?></td>
                    <td><?= formatDate($cust['created_at']) ?></td>
                    <td>
                        <a href="<?= getAdminUrl('customers/view.php?id=' . $cust['user_id']) ?>" class="btn btn-sm btn-outline">
                            <i class="fas fa-eye"></i> View
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($totalPages > 1): ?>
<div class="pagination">
    <?php if ($page > 1): ?>
    <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>" class="pagination-btn"><i class="fas fa-chevron-left"></i></a>
    <?php endif; ?>
    <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
    <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>" class="pagination-btn <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
    <?php endfor; ?>
    <?php if ($page < $totalPages): ?>
    <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>" class="pagination-btn"><i class="fas fa-chevron-right"></i></a>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php endif; ?>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
