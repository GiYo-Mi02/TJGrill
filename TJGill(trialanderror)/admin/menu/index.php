<?php
/**
 * TJ Grill Admin — Menu Items List
 */
$pageTitle = 'Menu Items';
require_once dirname(__DIR__) . '/includes/auth-check.php';

// Handle availability toggle
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_availability'])) {
    $itemId = (int)$_POST['item_id'];
    $newStatus = (int)$_POST['new_status'];
    $db->update('menu_items', ['is_available' => $newStatus], 'item_id = ?', [$itemId]);
    header('Location: ' . $_SERVER['REQUEST_URI']);
    exit;
}

// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_item'])) {
    $itemId = (int)$_POST['item_id'];
    $db->delete('menu_items', 'item_id = ?', [$itemId]);
    header('Location: ' . getAdminUrl('menu/') . '?deleted=1');
    exit;
}

// Filters
$categoryFilter = $_GET['category'] ?? '';
$search = $_GET['search'] ?? '';
$status = $_GET['status'] ?? '';

// Get categories for tabs
$categories = $db->selectAll("SELECT * FROM categories ORDER BY sort_order ASC");

// Build query
$where = [];
$params = [];

if ($categoryFilter) {
    $where[] = "mi.category_id = ?";
    $params[] = (int)$categoryFilter;
}
if ($search) {
    $where[] = "(mi.name LIKE ? OR mi.short_description LIKE ?)";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}
if ($status === 'available') {
    $where[] = "mi.is_available = 1";
} elseif ($status === 'unavailable') {
    $where[] = "mi.is_available = 0";
}

$whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$items = $db->selectAll(
    "SELECT mi.*, c.name as category_name 
     FROM menu_items mi 
     LEFT JOIN categories c ON mi.category_id = c.category_id 
     {$whereClause} 
     ORDER BY c.sort_order, mi.sort_order, mi.name ASC",
    $params
);

$totalItems = count($items);
$availableCount = 0;
$unavailableCount = 0;
foreach ($items as $item) {
    if ($item['is_available']) $availableCount++;
    else $unavailableCount++;
}

require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/sidebar.php';
?>

<?php if (isset($_GET['deleted'])): ?>
<div class="alert alert-success"><i class="fas fa-check-circle"></i> Menu item deleted successfully.</div>
<?php endif; ?>
<?php if (isset($_GET['added'])): ?>
<div class="alert alert-success"><i class="fas fa-check-circle"></i> Menu item added successfully.</div>
<?php endif; ?>
<?php if (isset($_GET['updated'])): ?>
<div class="alert alert-success"><i class="fas fa-check-circle"></i> Menu item updated successfully.</div>
<?php endif; ?>

<div class="page-header">
    <div>
        <h1><i class="fas fa-utensils"></i> Menu Items</h1>
        <p class="page-subtitle"><?= $totalItems ?> items total</p>
    </div>
    <div class="page-actions">
        <a href="<?= getAdminUrl('menu/categories.php') ?>" class="btn btn-outline">
            <i class="fas fa-tags"></i> Categories
        </a>
        <a href="<?= getAdminUrl('menu/add.php') ?>" class="btn btn-primary">
            <i class="fas fa-plus"></i> Add Item
        </a>
    </div>
</div>

<!-- Category Tabs -->
<div class="tab-filters">
    <a href="<?= getAdminUrl('menu/') ?>" class="tab-filter <?= !$categoryFilter ? 'active' : '' ?>">
        All <span class="tab-count"><?= $totalItems ?></span>
    </a>
    <?php foreach ($categories as $cat): ?>
    <a href="?category=<?= $cat['category_id'] ?>" 
       class="tab-filter <?= $categoryFilter == $cat['category_id'] ? 'active' : '' ?>">
        <?= e($cat['name']) ?>
    </a>
    <?php endforeach; ?>
</div>

<!-- Filters -->
<div class="filters-bar">
    <form method="get" class="filter-form">
        <?php if ($categoryFilter): ?>
        <input type="hidden" name="category" value="<?= e($categoryFilter) ?>">
        <?php endif; ?>
        <div class="filter-group">
            <select name="status" class="filter-select" onchange="this.form.submit()">
                <option value="">All Status</option>
                <option value="available" <?= $status === 'available' ? 'selected' : '' ?>>Available (<?= $availableCount ?>)</option>
                <option value="unavailable" <?= $status === 'unavailable' ? 'selected' : '' ?>>Unavailable (<?= $unavailableCount ?>)</option>
            </select>
        </div>
        <div class="search-box">
            <i class="fas fa-search"></i>
            <input type="text" name="search" placeholder="Search menu items..." value="<?= e($search) ?>">
        </div>
    </form>
</div>

<?php if (empty($items)): ?>
<div class="empty-state">
    <i class="fas fa-utensils"></i>
    <h3>No Menu Items Found</h3>
    <p>No items match your current filters.</p>
    <a href="<?= getAdminUrl('menu/add.php') ?>" class="btn btn-primary"><i class="fas fa-plus"></i> Add First Item</a>
</div>
<?php else: ?>

<div class="menu-grid">
    <?php foreach ($items as $item): ?>
    <div class="menu-card <?= !$item['is_available'] ? 'unavailable' : '' ?>">
        <div class="menu-card-image">
            <?php if ($item['image_url']): ?>
                <img src="<?= getAdminUrl('../' . e($item['image_url'])) ?>" alt="<?= e($item['name']) ?>">
            <?php else: ?>
                <div class="menu-card-placeholder"><i class="fas fa-image"></i></div>
            <?php endif; ?>
            <?php if (!$item['is_available']): ?>
                <span class="badge badge-danger menu-card-badge">Unavailable</span>
            <?php endif; ?>
            <?php if ($item['is_featured']): ?>
                <span class="badge badge-accent menu-card-badge-top">Featured</span>
            <?php endif; ?>
        </div>
        <div class="menu-card-body">
            <div class="menu-card-category"><?= e($item['category_name'] ?? 'Uncategorized') ?></div>
            <h4 class="menu-card-title"><?= e($item['name']) ?></h4>
            <p class="menu-card-desc"><?= e($item['short_description'] ?? '') ?></p>
            <div class="menu-card-price">
                <?= formatPeso($item['price']) ?>
                <?php if ($item['price_unit']): ?>
                    <span class="price-unit"><?= e($item['price_unit']) ?></span>
                <?php endif; ?>
            </div>
        </div>
        <div class="menu-card-footer">
            <a href="<?= getAdminUrl('menu/edit.php?id=' . $item['item_id']) ?>" class="btn btn-sm btn-outline" title="Edit">
                <i class="fas fa-edit"></i> Edit
            </a>
            <label class="stock-toggle" title="<?= $item['is_available'] ? 'In Stock' : 'Out of Stock' ?>">
                <input type="checkbox" class="toggle-input" data-item-id="<?= $item['item_id'] ?>"
                       <?= $item['is_available'] ? 'checked' : '' ?>>
                <span class="toggle-slider"></span>
                <span class="stock-label"><?= $item['is_available'] ? 'In Stock' : 'Out of Stock' ?></span>
            </label>
            <form method="post" style="display:inline" onsubmit="return confirm('Delete this item?');">
                <input type="hidden" name="item_id" value="<?= $item['item_id'] ?>">
                <button type="submit" name="delete_item" class="btn btn-sm btn-danger" title="Delete">
                    <i class="fas fa-trash"></i>
                </button>
            </form>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<?php endif; ?>

<?php
$extraScripts = <<<'JS'
<script>
document.querySelectorAll('.toggle-input').forEach(toggle => {
    toggle.addEventListener('change', function() {
        const itemId = this.dataset.itemId;
        const isAvailable = this.checked ? 1 : 0;
        const label = this.closest('.stock-toggle').querySelector('.stock-label');
        const card = this.closest('.menu-card');

        fetch('../../api/admin/toggle_menu_item.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ item_id: parseInt(itemId), is_available: isAvailable })
        }).then(r => r.json()).then(data => {
            if (data.success) {
                label.textContent = isAvailable ? 'In Stock' : 'Out of Stock';
                if (card) {
                    card.classList.toggle('unavailable', !isAvailable);
                }
            } else {
                this.checked = !this.checked;
                Swal.fire('Error', data.message || 'Failed to update.', 'error');
            }
        }).catch(() => {
            this.checked = !this.checked;
            Swal.fire('Error', 'Network error.', 'error');
        });
    });
});
</script>
JS;
?>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
