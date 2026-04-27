<?php
/**
 * TJ Grill Admin — Edit Menu Item
 */
$pageTitle = 'Edit Menu Item';
require_once dirname(__DIR__) . '/includes/auth-check.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: ' . getAdminUrl('menu/')); exit; }

$item = $db->selectOne("SELECT * FROM menu_items WHERE item_id = ?", [$id]);
if (!$item) { header('Location: ' . getAdminUrl('menu/')); exit; }

$categories = $db->selectAll("SELECT * FROM categories WHERE is_active = 1 ORDER BY sort_order, name");

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $categoryId = (int)($_POST['category_id'] ?? 0);
    $price = (float)($_POST['price'] ?? 0);
    $priceUnit = trim($_POST['price_unit'] ?? '');
    $shortDesc = trim($_POST['short_description'] ?? '');
    $fullDesc = trim($_POST['full_description'] ?? '');
    $isAvailable = isset($_POST['is_available']) ? 1 : 0;
    $isFeatured = isset($_POST['is_featured']) ? 1 : 0;
    $sortOrder = (int)($_POST['sort_order'] ?? 0);

    if (!$name) $errors[] = 'Item name is required.';
    if (!$categoryId) $errors[] = 'Please select a category.';
    if ($price <= 0) $errors[] = 'Price must be greater than zero.';

    // Slug
    $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $name));
    $slug = trim($slug, '-');
    $existing = $db->selectOne("SELECT item_id FROM menu_items WHERE slug = ? AND item_id != ?", [$slug, $id]);
    if ($existing) $slug .= '-' . time();

    // Image upload
    $imageUrl = $item['image_url'];
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $allowed = ['image/jpeg', 'image/png', 'image/webp'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $_FILES['image']['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mime, $allowed)) {
            $errors[] = 'Image must be JPEG, PNG, or WebP.';
        } elseif ($_FILES['image']['size'] > 5 * 1024 * 1024) {
            $errors[] = 'Image must be under 5MB.';
        } else {
            $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $filename = $slug . '-' . time() . '.' . $ext;
            $uploadDir = dirname(__DIR__, 2) . '/assets/images/menu/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
            if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $filename)) {
                // Delete old image
                if ($item['image_url']) {
                    $oldPath = dirname(__DIR__, 2) . '/' . $item['image_url'];
                    if (file_exists($oldPath)) unlink($oldPath);
                }
                $imageUrl = 'assets/images/menu/' . $filename;
            } else {
                $errors[] = 'Failed to upload image.';
            }
        }
    }

    // Remove image
    if (isset($_POST['remove_image']) && $_POST['remove_image'] === '1') {
        if ($item['image_url']) {
            $oldPath = dirname(__DIR__, 2) . '/' . $item['image_url'];
            if (file_exists($oldPath)) unlink($oldPath);
        }
        $imageUrl = null;
    }

    if (empty($errors)) {
        $db->update('menu_items', [
            'category_id' => $categoryId,
            'name' => $name,
            'slug' => $slug,
            'short_description' => $shortDesc ?: null,
            'full_description' => $fullDesc ?: null,
            'price' => $price,
            'price_unit' => $priceUnit ?: null,
            'image_url' => $imageUrl,
            'is_available' => $isAvailable,
            'is_featured' => $isFeatured,
            'sort_order' => $sortOrder,
        ], 'item_id = ?', [$id]);
        header('Location: ' . getAdminUrl('menu/') . '?updated=1');
        exit;
    }

    // Update item for form repopulation
    $item = array_merge($item, $_POST);
}

require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/sidebar.php';
?>

<ul class="breadcrumb">
    <li><a href="<?= getAdminUrl() ?>">Dashboard</a></li>
    <li class="separator"><i class="fas fa-chevron-right"></i></li>
    <li><a href="<?= getAdminUrl('menu/') ?>">Menu Items</a></li>
    <li class="separator"><i class="fas fa-chevron-right"></i></li>
    <li class="current">Edit: <?= e($item['name']) ?></li>
</ul>

<div class="page-header">
    <div>
        <h1><i class="fas fa-edit"></i> Edit Menu Item</h1>
        <p class="page-subtitle"><?= e($item['name']) ?></p>
    </div>
    <div class="page-actions">
        <form method="post" action="<?= getAdminUrl('menu/') ?>" style="display:inline" onsubmit="return confirm('Delete this item permanently?');">
            <input type="hidden" name="item_id" value="<?= $item['item_id'] ?>">
            <button type="submit" name="delete_item" class="btn btn-danger"><i class="fas fa-trash"></i> Delete</button>
        </form>
    </div>
</div>

<?php if ($errors): ?>
<div class="alert alert-danger">
    <i class="fas fa-exclamation-circle"></i>
    <ul style="margin:0;padding-left:20px;">
        <?php foreach ($errors as $e): ?>
        <li><?= e($e) ?></li>
        <?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" class="admin-form">
    <div class="grid-2">
        <div class="card">
            <div class="card-header"><h3><i class="fas fa-info-circle"></i> Item Details</h3></div>
            <div class="card-body">
                <div class="form-group">
                    <label class="form-label" for="name">Item Name <span class="required">*</span></label>
                    <input type="text" id="name" name="name" class="form-input" required 
                           value="<?= e($item['name']) ?>">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label" for="category_id">Category <span class="required">*</span></label>
                        <select id="category_id" name="category_id" class="form-select" required>
                            <option value="">Select Category</option>
                            <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['category_id'] ?>" <?= $item['category_id'] == $cat['category_id'] ? 'selected' : '' ?>>
                                <?= e($cat['name']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="sort_order">Sort Order</label>
                        <input type="number" id="sort_order" name="sort_order" class="form-input" 
                               value="<?= e($item['sort_order'] ?? '0') ?>" min="0">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="short_description">Short Description</label>
                    <input type="text" id="short_description" name="short_description" class="form-input" 
                           value="<?= e($item['short_description'] ?? '') ?>" maxlength="500">
                </div>
                <div class="form-group">
                    <label class="form-label" for="full_description">Full Description</label>
                    <textarea id="full_description" name="full_description" class="form-textarea" rows="5"><?= e($item['full_description'] ?? '') ?></textarea>
                </div>
            </div>
        </div>

        <div>
            <div class="card mb-3">
                <div class="card-header"><h3><i class="fas fa-peso-sign"></i> Pricing</h3></div>
                <div class="card-body">
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="price">Price (₱) <span class="required">*</span></label>
                            <input type="number" id="price" name="price" class="form-input" required
                                   value="<?= e($item['price']) ?>" step="0.01" min="0.01">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="price_unit">Unit</label>
                            <input type="text" id="price_unit" name="price_unit" class="form-input" 
                                   value="<?= e($item['price_unit'] ?? '') ?>" placeholder="e.g. /pc, /kg">
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header"><h3><i class="fas fa-image"></i> Image</h3></div>
                <div class="card-body">
                    <?php if ($item['image_url']): ?>
                    <div class="current-image mb-2">
                        <img src="<?= getAdminUrl('../' . e($item['image_url'])) ?>" alt="" style="max-width:200px;border-radius:8px;">
                        <label class="form-checkbox mt-1">
                            <input type="checkbox" name="remove_image" value="1">
                            <span>Remove current image</span>
                        </label>
                    </div>
                    <?php endif; ?>
                    <div class="form-group">
                        <label class="form-label">Replace Image</label>
                        <input type="file" name="image" class="form-input" accept="image/jpeg,image/png,image/webp"
                               onchange="previewImage(this, document.getElementById('imagePreview'))">
                        <small class="form-hint">JPEG, PNG, or WebP. Max 5MB.</small>
                        <div id="imagePreview" class="image-preview mt-2"></div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h3><i class="fas fa-cog"></i> Options</h3></div>
                <div class="card-body">
                    <label class="form-checkbox">
                        <input type="checkbox" name="is_available" value="1" <?= $item['is_available'] ? 'checked' : '' ?>>
                        <span>Available for ordering</span>
                    </label>
                    <label class="form-checkbox">
                        <input type="checkbox" name="is_featured" value="1" <?= $item['is_featured'] ? 'checked' : '' ?>>
                        <span>Featured item</span>
                    </label>
                </div>
            </div>
        </div>
    </div>

    <div class="form-actions mt-3">
        <a href="<?= getAdminUrl('menu/') ?>" class="btn btn-outline">Cancel</a>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update Item</button>
    </div>
</form>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
