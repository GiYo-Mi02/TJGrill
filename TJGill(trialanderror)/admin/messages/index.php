<?php
/**
 * TJ Grill Admin — Contact Messages
 */
$pageTitle = 'Messages';
require_once dirname(__DIR__) . '/includes/auth-check.php';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $msgId = (int)($_POST['message_id'] ?? 0);
    if (isset($_POST['mark_read'])) {
        $db->update('contact_messages', ['is_read' => 1], 'message_id = ?', [$msgId]);
    } elseif (isset($_POST['mark_unread'])) {
        $db->update('contact_messages', ['is_read' => 0], 'message_id = ?', [$msgId]);
    } elseif (isset($_POST['delete_message'])) {
        $db->delete('contact_messages', 'message_id = ?', [$msgId]);
    }
    header('Location: ' . $_SERVER['REQUEST_URI']);
    exit;
}

// Filters
$filter = $_GET['filter'] ?? '';
$search = $_GET['search'] ?? '';

$where = [];
$params = [];
if ($filter === 'unread') { $where[] = "is_read = 0"; }
elseif ($filter === 'read') { $where[] = "is_read = 1"; }
if ($search) {
    $where[] = "(full_name LIKE ? OR email LIKE ? OR subject LIKE ? OR message LIKE ?)";
    $params = array_merge($params, ["%{$search}%", "%{$search}%", "%{$search}%", "%{$search}%"]);
}
$whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

$messages = $db->selectAll(
    "SELECT * FROM contact_messages {$whereClause} ORDER BY is_read ASC, created_at DESC LIMIT {$perPage} OFFSET {$offset}",
    $params
);

$totalFiltered = $db->selectOne("SELECT COUNT(*) as cnt FROM contact_messages {$whereClause}", $params)['cnt'] ?? 0;
$totalPages = ceil($totalFiltered / $perPage);

$unreadCount = $db->selectOne("SELECT COUNT(*) as cnt FROM contact_messages WHERE is_read = 0")['cnt'] ?? 0;
$totalCount = $db->selectOne("SELECT COUNT(*) as cnt FROM contact_messages")['cnt'] ?? 0;

require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/sidebar.php';
?>

<div class="page-header">
    <div>
        <h1><i class="fas fa-envelope"></i> Messages</h1>
        <p class="page-subtitle"><?= $unreadCount ?> unread of <?= $totalCount ?> total</p>
    </div>
</div>

<!-- Filter Tabs -->
<div class="tab-filters">
    <a href="<?= getAdminUrl('messages/') ?>" class="tab-filter <?= !$filter ? 'active' : '' ?>">
        All <span class="tab-count"><?= $totalCount ?></span>
    </a>
    <a href="?filter=unread" class="tab-filter <?= $filter === 'unread' ? 'active' : '' ?>">
        Unread <span class="tab-count"><?= $unreadCount ?></span>
    </a>
    <a href="?filter=read" class="tab-filter <?= $filter === 'read' ? 'active' : '' ?>">
        Read <span class="tab-count"><?= $totalCount - $unreadCount ?></span>
    </a>
</div>

<div class="filters-bar">
    <form method="get" class="filter-form">
        <?php if ($filter): ?>
        <input type="hidden" name="filter" value="<?= e($filter) ?>">
        <?php endif; ?>
        <div class="search-box">
            <i class="fas fa-search"></i>
            <input type="text" name="search" placeholder="Search messages..." value="<?= e($search) ?>">
        </div>
    </form>
</div>

<?php if (empty($messages)): ?>
<div class="empty-state">
    <i class="fas fa-envelope-open"></i>
    <h3>No Messages</h3>
    <p>No contact messages match your filters.</p>
</div>
<?php else: ?>

<div class="message-list">
    <?php foreach ($messages as $msg): ?>
    <div class="card mb-2 <?= !$msg['is_read'] ? 'message-unread' : '' ?>">
        <div class="card-body" style="display:flex;justify-content:space-between;align-items:flex-start;gap:16px;">
            <div style="flex:1;min-width:0;">
                <div style="display:flex;align-items:center;gap:10px;margin-bottom:6px;">
                    <?php if (!$msg['is_read']): ?>
                        <span class="badge badge-primary badge-sm">New</span>
                    <?php endif; ?>
                    <strong><?= e($msg['full_name']) ?></strong>
                    <span class="text-muted" style="font-size:.8rem;">&lt;<?= e($msg['email']) ?>&gt;</span>
                    <span class="text-muted" style="font-size:.8rem;margin-left:auto;"><?= timeAgoAdmin($msg['created_at']) ?></span>
                </div>
                <?php if ($msg['subject']): ?>
                <div style="font-weight:600;margin-bottom:4px;"><?= e($msg['subject']) ?></div>
                <?php endif; ?>
                <div class="text-muted" style="font-size:.9rem;"><?= e(substr($msg['message'], 0, 200)) ?><?= strlen($msg['message']) > 200 ? '...' : '' ?></div>
                
                <!-- Expandable full message -->
                <details style="margin-top:8px;">
                    <summary style="cursor:pointer;font-size:.85rem;color:#d93025;font-weight:500;">
                        <i class="fas fa-chevron-down"></i> Read Full Message
                    </summary>
                    <div style="padding:12px;background:#f8fafc;border-radius:6px;margin-top:8px;font-size:.9rem;">
                        <?= nl2br(e($msg['message'])) ?>
                    </div>
                </details>
            </div>
            <div class="action-btns" style="flex-shrink:0;">
                <a href="mailto:<?= e($msg['email']) ?>?subject=Re:%20<?= rawurlencode($msg['subject'] ?? 'Your message to TJ Grill') ?>" 
                   class="btn btn-sm btn-primary" title="Reply">
                    <i class="fas fa-reply"></i>
                </a>
                <form method="post" style="display:inline">
                    <input type="hidden" name="message_id" value="<?= $msg['message_id'] ?>">
                    <?php if (!$msg['is_read']): ?>
                    <button type="submit" name="mark_read" class="btn btn-sm btn-outline" title="Mark Read">
                        <i class="fas fa-check"></i>
                    </button>
                    <?php else: ?>
                    <button type="submit" name="mark_unread" class="btn btn-sm btn-outline" title="Mark Unread">
                        <i class="fas fa-envelope"></i>
                    </button>
                    <?php endif; ?>
                </form>
                <form method="post" style="display:inline" onsubmit="return confirm('Delete this message?');">
                    <input type="hidden" name="message_id" value="<?= $msg['message_id'] ?>">
                    <button type="submit" name="delete_message" class="btn btn-sm btn-danger" title="Delete">
                        <i class="fas fa-trash"></i>
                    </button>
                </form>
            </div>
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

<?php
$extraScripts = <<<'STYLES'
<style>
.message-unread{border-left:3px solid #d93025!important;}
</style>
STYLES;
require_once dirname(__DIR__) . '/includes/footer.php';
?>
