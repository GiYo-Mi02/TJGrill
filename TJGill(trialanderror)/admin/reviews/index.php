<?php
/**
 * TJ Grill Admin — Reviews (with status filter)
 */
$pageTitle = 'Reviews';
require_once dirname(__DIR__) . '/includes/auth-check.php';

// Determine status filter from URL
$path = basename($_SERVER['PHP_SELF'], '.php');
$statusFilter = '';
if ($path === 'pending') $statusFilter = 'pending';
elseif ($path === 'approved') $statusFilter = 'approved';
elseif ($path === 'rejected') $statusFilter = 'rejected';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reviewId = (int)($_POST['review_id'] ?? 0);
    if (isset($_POST['approve'])) {
        $db->update('reviews', ['status' => 'approved'], 'review_id = ?', [$reviewId]);
    } elseif (isset($_POST['reject'])) {
        $db->update('reviews', ['status' => 'rejected'], 'review_id = ?', [$reviewId]);
    } elseif (isset($_POST['toggle_featured'])) {
        $current = $db->selectOne("SELECT is_featured FROM reviews WHERE review_id = ?", [$reviewId]);
        $db->update('reviews', ['is_featured' => $current['is_featured'] ? 0 : 1], 'review_id = ?', [$reviewId]);
    } elseif (isset($_POST['toggle_verified'])) {
        $current = $db->selectOne("SELECT is_verified FROM reviews WHERE review_id = ?", [$reviewId]);
        $db->update('reviews', ['is_verified' => $current['is_verified'] ? 0 : 1], 'review_id = ?', [$reviewId]);
    } elseif (isset($_POST['delete_review'])) {
        $db->delete('reviews', 'review_id = ?', [$reviewId]);
    }
    header('Location: ' . $_SERVER['REQUEST_URI']);
    exit;
}

// Counts
$counts = [];
$countRows = $db->selectAll("SELECT status, COUNT(*) as cnt FROM reviews GROUP BY status");
foreach ($countRows as $r) $counts[$r['status']] = (int)$r['cnt'];
$totalCount = array_sum($counts);

// Query
$where = [];
$params = [];
$search = $_GET['search'] ?? '';
$ratingFilter = $_GET['rating'] ?? '';

if ($statusFilter) { $where[] = "r.status = ?"; $params[] = $statusFilter; }
if ($search) { $where[] = "(r.reviewer_name LIKE ? OR r.review_text LIKE ?)"; $params[] = "%{$search}%"; $params[] = "%{$search}%"; }
if ($ratingFilter) { $where[] = "r.rating = ?"; $params[] = (int)$ratingFilter; }

$whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

$reviews = $db->selectAll(
    "SELECT r.* FROM reviews r {$whereClause} ORDER BY r.created_at DESC LIMIT {$perPage} OFFSET {$offset}",
    $params
);

$totalFiltered = $db->selectOne("SELECT COUNT(*) as cnt FROM reviews r {$whereClause}", $params)['cnt'] ?? 0;
$totalPages = ceil($totalFiltered / $perPage);

// Average rating
$avgRating = $db->selectOne("SELECT AVG(rating) as avg_r FROM reviews WHERE status = 'approved'")['avg_r'] ?? 0;

require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/sidebar.php';
?>

<div class="page-header">
    <div>
        <h1><i class="fas fa-star"></i> Reviews</h1>
        <p class="page-subtitle">
            <?= $totalCount ?> total &mdash; Average rating: <?= number_format($avgRating, 1) ?>/5
        </p>
    </div>
</div>

<!-- Status Tabs -->
<div class="tab-filters">
    <a href="<?= getAdminUrl('reviews/') ?>" class="tab-filter <?= !$statusFilter ? 'active' : '' ?>">
        All <span class="tab-count"><?= $totalCount ?></span>
    </a>
    <a href="<?= getAdminUrl('reviews/pending.php') ?>" class="tab-filter <?= $statusFilter === 'pending' ? 'active' : '' ?>">
        Pending <span class="tab-count"><?= $counts['pending'] ?? 0 ?></span>
    </a>
    <a href="<?= getAdminUrl('reviews/approved.php') ?>" class="tab-filter <?= $statusFilter === 'approved' ? 'active' : '' ?>">
        Approved <span class="tab-count"><?= $counts['approved'] ?? 0 ?></span>
    </a>
    <a href="<?= getAdminUrl('reviews/rejected.php') ?>" class="tab-filter <?= $statusFilter === 'rejected' ? 'active' : '' ?>">
        Rejected <span class="tab-count"><?= $counts['rejected'] ?? 0 ?></span>
    </a>
</div>

<!-- Filters -->
<div class="filters-bar">
    <form method="get" class="filter-form">
        <div class="filter-group">
            <select name="rating" class="filter-select" onchange="this.form.submit()">
                <option value="">All Ratings</option>
                <?php for ($i = 5; $i >= 1; $i--): ?>
                <option value="<?= $i ?>" <?= $ratingFilter == $i ? 'selected' : '' ?>><?= $i ?> Star<?= $i > 1 ? 's' : '' ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <div class="search-box">
            <i class="fas fa-search"></i>
            <input type="text" name="search" placeholder="Search reviews..." value="<?= e($search) ?>">
        </div>
    </form>
</div>

<?php if (empty($reviews)): ?>
<div class="empty-state">
    <i class="fas fa-star"></i>
    <h3>No Reviews Found</h3>
    <p>No reviews match your current filters.</p>
</div>
<?php else: ?>

<div class="review-list">
    <?php foreach ($reviews as $review): ?>
    <div class="review-card">
        <div class="review-card-header">
            <div class="review-card-author">
                <div class="review-avatar"><?= strtoupper(substr($review['reviewer_name'], 0, 1)) ?></div>
                <div>
                    <strong><?= e($review['reviewer_name']) ?></strong>
                    <?php if ($review['is_verified']): ?>
                        <span class="badge badge-success badge-sm"><i class="fas fa-check"></i> Verified</span>
                    <?php endif; ?>
                    <?php if ($review['is_featured']): ?>
                        <span class="badge badge-accent badge-sm"><i class="fas fa-star"></i> Featured</span>
                    <?php endif; ?>
                    <div class="text-muted" style="font-size:.8rem;"><?= timeAgoAdmin($review['created_at']) ?></div>
                </div>
            </div>
            <div>
                <span class="badge badge-<?= $review['status'] === 'approved' ? 'success' : ($review['status'] === 'pending' ? 'warning' : 'danger') ?>">
                    <?= ucfirst($review['status']) ?>
                </span>
            </div>
        </div>
        <div class="review-card-stars">
            <?php for ($i = 1; $i <= 5; $i++): ?>
                <i class="fas fa-star" style="color:<?= $i <= $review['rating'] ? '#ffd700' : '#ddd' ?>;"></i>
            <?php endfor; ?>
        </div>
        <div class="review-card-text"><?= nl2br(e($review['review_text'])) ?></div>
        <div class="review-card-actions">
            <?php if ($review['status'] !== 'approved'): ?>
            <form method="post" style="display:inline">
                <input type="hidden" name="review_id" value="<?= $review['review_id'] ?>">
                <button type="submit" name="approve" class="btn btn-sm btn-success"><i class="fas fa-check"></i> Approve</button>
            </form>
            <?php endif; ?>
            <?php if ($review['status'] !== 'rejected'): ?>
            <form method="post" style="display:inline">
                <input type="hidden" name="review_id" value="<?= $review['review_id'] ?>">
                <button type="submit" name="reject" class="btn btn-sm btn-warning"><i class="fas fa-ban"></i> Reject</button>
            </form>
            <?php endif; ?>
            <form method="post" style="display:inline">
                <input type="hidden" name="review_id" value="<?= $review['review_id'] ?>">
                <button type="submit" name="toggle_featured" class="btn btn-sm btn-outline" title="Toggle Featured">
                    <i class="fas fa-star"></i>
                </button>
            </form>
            <form method="post" style="display:inline">
                <input type="hidden" name="review_id" value="<?= $review['review_id'] ?>">
                <button type="submit" name="toggle_verified" class="btn btn-sm btn-outline" title="Toggle Verified">
                    <i class="fas fa-check-circle"></i>
                </button>
            </form>
            <form method="post" style="display:inline" onsubmit="return confirm('Delete this review?');">
                <input type="hidden" name="review_id" value="<?= $review['review_id'] ?>">
                <button type="submit" name="delete_review" class="btn btn-sm btn-danger"><i class="fas fa-trash"></i></button>
            </form>
        </div>
    </div>
    <?php endforeach; ?>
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
