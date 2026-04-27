<?php
/**
 * TJ Grill Admin — Category Management
 */
$pageTitle = 'Categories';
require_once dirname(__DIR__) . '/includes/auth-check.php';

$message = '';
$msgType = 'success';

// Handle add
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_category'])) {
    $name = trim($_POST['name'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $sortOrder = (int)($_POST['sort_order'] ?? 0);
    $isActive = isset($_POST['is_active']) ? 1 : 0;

    if ($name) {
        $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $name));
        $slug = trim($slug, '-');
        $ex = $db->selectOne("SELECT category_id FROM categories WHERE slug = ?", [$slug]);
        if ($ex) $slug .= '-' . time();
        $db->insert('categories', [
            'name' => $name, 'slug' => $slug, 'description' => $desc ?: null,
            'sort_order' => $sortOrder, 'is_active' => $isActive,
        ]);
        $message = 'Category added successfully.';
    } else {
        $message = 'Category name is required.';
        $msgType = 'danger';
    }
}

// Handle update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_category'])) {
    $catId = (int)$_POST['category_id'];
    $name = trim($_POST['name'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $sortOrder = (int)($_POST['sort_order'] ?? 0);
    $isActive = isset($_POST['is_active']) ? 1 : 0;

    if ($name && $catId) {
        $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $name));
        $slug = trim($slug, '-');
        $ex = $db->selectOne("SELECT category_id FROM categories WHERE slug = ? AND category_id != ?", [$slug, $catId]);
        if ($ex) $slug .= '-' . time();
        $db->update('categories', [
            'name' => $name, 'slug' => $slug, 'description' => $desc ?: null,
            'sort_order' => $sortOrder, 'is_active' => $isActive,
        ], 'category_id = ?', [$catId]);
        $message = 'Category updated successfully.';
    } else {
        $message = 'Category name is required.';
        $msgType = 'danger';
    }
}

// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_category'])) {
    $catId = (int)$_POST['category_id'];
    $itemCount = $db->selectOne("SELECT COUNT(*) as cnt FROM menu_items WHERE category_id = ?", [$catId]);
    if ($itemCount && $itemCount['cnt'] > 0) {
        $message = "Cannot delete: category has {$itemCount['cnt']} menu item(s).";
        $msgType = 'danger';
    } else {
        $db->delete('categories', 'category_id = ?', [$catId]);
        $message = 'Category deleted successfully.';
    }
}

$categories = $db->selectAll(
    "SELECT c.*, (SELECT COUNT(*) FROM menu_items WHERE category_id = c.category_id) as item_count 
     FROM categories c ORDER BY c.sort_order, c.name"
);

require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/sidebar.php';
?>

<ul class="breadcrumb">
    <li><a href="<?= getAdminUrl() ?>">Dashboard</a></li>
    <li class="separator"><i class="fas fa-chevron-right"></i></li>
    <li><a href="<?= getAdminUrl('menu/') ?>">Menu Items</a></li>
    <li class="separator"><i class="fas fa-chevron-right"></i></li>
    <li class="current">Categories</li>
</ul>

<div class="page-header">
    <div>
        <h1><i class="fas fa-tags"></i> Categories</h1>
        <p class="page-subtitle">Manage menu categories</p>
    </div>
    <div class="page-actions">
        <button class="btn btn-primary" onclick="openModal('addModal')">
            <i class="fas fa-plus"></i> Add Category
        </button>
    </div>
</div>

<?php if ($message): ?>
<div class="alert alert-<?= $msgType ?>"><i class="fas fa-<?= $msgType === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i> <?= e($message) ?></div>
<?php endif; ?>

<?php if (empty($categories)): ?>
<div class="empty-state">
    <i class="fas fa-tags"></i>
    <h3>No Categories</h3>
    <p>Add your first menu category to get started.</p>
    <button class="btn btn-primary" onclick="openModal('addModal')"><i class="fas fa-plus"></i> Add Category</button>
</div>
<?php else: ?>

<div class="card">
    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Order</th>
                    <th>Name</th>
                    <th>Slug</th>
                    <th>Items</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($categories as $cat): ?>
                <tr>
                    <td><?= $cat['sort_order'] ?></td>
                    <td><strong><?= e($cat['name']) ?></strong>
                        <?php if ($cat['description']): ?>
                        <br><small class="text-muted"><?= e(substr($cat['description'], 0, 60)) ?></small>
                        <?php endif; ?>
                    </td>
                    <td><code><?= e($cat['slug']) ?></code></td>
                    <td><?= $cat['item_count'] ?></td>
                    <td><?= $cat['is_active'] ? '<span class="badge badge-success">Active</span>' : '<span class="badge badge-secondary">Inactive</span>' ?></td>
                    <td>
                        <div class="action-btns">
                            <button class="btn btn-sm btn-outline" onclick="editCategory(<?= htmlspecialchars(json_encode($cat)) ?>)" title="Edit">
                                <i class="fas fa-edit"></i>
                            </button>
                            <?php if ($cat['item_count'] == 0): ?>
                            <form method="post" style="display:inline" onsubmit="return confirm('Delete this category?');">
                                <input type="hidden" name="category_id" value="<?= $cat['category_id'] ?>">
                                <button type="submit" name="delete_category" class="btn btn-sm btn-danger" title="Delete">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<!-- Add Modal -->
<div class="modal" id="addModal">
    <div class="modal-backdrop" onclick="closeModal('addModal')"></div>
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-plus-circle"></i> Add Category</h3>
            <button class="modal-close" onclick="closeModal('addModal')">&times;</button>
        </div>
        <form method="post">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Name <span class="required">*</span></label>
                    <input type="text" name="name" class="form-input" required placeholder="e.g. Pork BBQ">
                </div>
                <div class="form-group">
                    <label class="form-label">Description</label>
                    <input type="text" name="description" class="form-input" placeholder="Optional description">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Sort Order</label>
                        <input type="number" name="sort_order" class="form-input" value="0" min="0">
                    </div>
                    <div class="form-group" style="display:flex;align-items:flex-end;padding-bottom:8px;">
                        <label class="form-checkbox">
                            <input type="checkbox" name="is_active" value="1" checked>
                            <span>Active</span>
                        </label>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('addModal')">Cancel</button>
                <button type="submit" name="add_category" class="btn btn-primary"><i class="fas fa-save"></i> Save</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Modal -->
<div class="modal" id="editModal">
    <div class="modal-backdrop" onclick="closeModal('editModal')"></div>
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-edit"></i> Edit Category</h3>
            <button class="modal-close" onclick="closeModal('editModal')">&times;</button>
        </div>
        <form method="post">
            <input type="hidden" name="category_id" id="editId">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Name <span class="required">*</span></label>
                    <input type="text" name="name" id="editName" class="form-input" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Description</label>
                    <input type="text" name="description" id="editDesc" class="form-input">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Sort Order</label>
                        <input type="number" name="sort_order" id="editSort" class="form-input" min="0">
                    </div>
                    <div class="form-group" style="display:flex;align-items:flex-end;padding-bottom:8px;">
                        <label class="form-checkbox">
                            <input type="checkbox" name="is_active" id="editActive" value="1">
                            <span>Active</span>
                        </label>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('editModal')">Cancel</button>
                <button type="submit" name="update_category" class="btn btn-primary"><i class="fas fa-save"></i> Update</button>
            </div>
        </form>
    </div>
</div>

<?php
$extraScripts = <<<'SCRIPTS'
<script>
function editCategory(cat) {
    document.getElementById('editId').value = cat.category_id;
    document.getElementById('editName').value = cat.name;
    document.getElementById('editDesc').value = cat.description || '';
    document.getElementById('editSort').value = cat.sort_order;
    document.getElementById('editActive').checked = cat.is_active == 1;
    openModal('editModal');
}
</script>
SCRIPTS;
require_once dirname(__DIR__) . '/includes/footer.php';
?>
