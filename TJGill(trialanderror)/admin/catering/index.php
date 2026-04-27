<?php
/**
 * TJ Grill Admin — Catering Inquiries List
 */
$pageTitle = 'Catering Inquiries';
require_once dirname(__DIR__) . '/includes/auth-check.php';

// Handle status update via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $inquiryId = (int)$_POST['inquiry_id'];
    $newStatus = $_POST['new_status'];
    $validStatuses = ['new', 'reviewed', 'quoted', 'confirmed', 'declined'];
    if (in_array($newStatus, $validStatuses)) {
        $db->update('catering_inquiries', ['status' => $newStatus], 'inquiry_id = ?', [$inquiryId]);
    }
    header('Location: ' . $_SERVER['REQUEST_URI']);
    exit;
}

// Status filter
$statusFilter = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';

// Counts
$counts = [];
$countRows = $db->selectAll("SELECT status, COUNT(*) as cnt FROM catering_inquiries GROUP BY status");
foreach ($countRows as $r) $counts[$r['status']] = (int)$r['cnt'];
$totalCount = array_sum($counts);

// Build query
$where = [];
$params = [];
if ($statusFilter) {
    $where[] = "status = ?";
    $params[] = $statusFilter;
}
if ($search) {
    $where[] = "(full_name LIKE ? OR email LIKE ? OR phone LIKE ?)";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}
$whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Pagination
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

$inquiries = $db->selectAll(
    "SELECT * FROM catering_inquiries {$whereClause} ORDER BY created_at DESC LIMIT {$perPage} OFFSET {$offset}",
    $params
);

$totalFiltered = $db->selectOne(
    "SELECT COUNT(*) as cnt FROM catering_inquiries {$whereClause}",
    $params
)['cnt'] ?? 0;
$totalPages = ceil($totalFiltered / $perPage);

require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/sidebar.php';
?>

<div class="page-header">
    <div>
        <h1><i class="fas fa-concierge-bell"></i> Catering Inquiries</h1>
        <p class="page-subtitle"><?= $totalCount ?> total inquiries</p>
    </div>
    <div class="page-actions">
        <a href="<?= getAdminUrl('catering/calendar.php') ?>" class="btn btn-outline">
            <i class="fas fa-calendar-alt"></i> Calendar View
        </a>
    </div>
</div>

<!-- Status Tabs -->
<div class="tab-filters">
    <a href="<?= getAdminUrl('catering/') ?>" class="tab-filter <?= !$statusFilter ? 'active' : '' ?>">
        All <span class="tab-count"><?= $totalCount ?></span>
    </a>
    <?php foreach (['new','reviewed','quoted','confirmed','declined'] as $s): ?>
    <a href="?status=<?= $s ?>" class="tab-filter <?= $statusFilter === $s ? 'active' : '' ?>">
        <?= ucfirst($s) ?> <span class="tab-count"><?= $counts[$s] ?? 0 ?></span>
    </a>
    <?php endforeach; ?>
</div>

<!-- Search -->
<div class="filters-bar">
    <form method="get" class="filter-form">
        <?php if ($statusFilter): ?>
        <input type="hidden" name="status" value="<?= e($statusFilter) ?>">
        <?php endif; ?>
        <div class="search-box">
            <i class="fas fa-search"></i>
            <input type="text" name="search" placeholder="Search by name, email, phone..." value="<?= e($search) ?>">
        </div>
    </form>
</div>

<?php if (empty($inquiries)): ?>
<div class="empty-state">
    <i class="fas fa-concierge-bell"></i>
    <h3>No Inquiries Found</h3>
    <p>No catering inquiries match your current filters.</p>
</div>
<?php else: ?>

<div class="card">
    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Customer</th>
                    <th>Event Type</th>
                    <th>Event Date</th>
                    <th>Guests</th>
                    <th>Status</th>
                    <th>Quoted</th>
                    <th>Submitted</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($inquiries as $inq): ?>
                <tr>
                    <td><strong>#<?= $inq['inquiry_id'] ?></strong></td>
                    <td>
                        <div><?= e($inq['full_name']) ?></div>
                        <small class="text-muted"><?= e($inq['email']) ?></small>
                    </td>
                    <td><span class="badge badge-info"><?= ucfirst(e($inq['event_type'])) ?></span></td>
                    <td><?= formatDate($inq['event_date']) ?></td>
                    <td><?= $inq['guest_count'] ?></td>
                    <td>
                        <?php
                        $statusMap = [
                            'new' => 'warning', 'reviewed' => 'info',
                            'quoted' => 'primary', 'confirmed' => 'success', 'declined' => 'danger'
                        ];
                        ?>
                        <span class="badge badge-<?= $statusMap[$inq['status']] ?? 'secondary' ?>"><?= ucfirst($inq['status']) ?></span>
                    </td>
                    <td><?= $inq['quoted_price'] ? formatPeso($inq['quoted_price']) : '-' ?></td>
                    <td><?= timeAgoAdmin($inq['created_at']) ?></td>
                    <td>
                        <a href="<?= getAdminUrl('catering/view.php?id=' . $inq['inquiry_id']) ?>" class="btn btn-sm btn-outline" title="View Details">
                            <i class="fas fa-eye"></i>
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
