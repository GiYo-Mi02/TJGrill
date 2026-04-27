<?php
/**
 * TJ Grill Admin — Add Menu Item
 */
$pageTitle = 'Add Menu Item';
require_once dirname(__DIR__) . '/includes/auth-check.php';

$categories = $db->selectAll("SELECT * FROM categories WHERE is_active = 1 ORDER BY sort_order, name");

$errors = [];
$old = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = $_POST;
    $name = trim($_POST['name'] ?? '');
    $categoryId = (int)($_POST['category_id'] ?? 0);
    $price = (float)($_POST['price'] ?? 0);
    $priceUnit = trim($_POST['price_unit'] ?? '');
    $shortDesc = trim($_POST['short_description'] ?? '');
    $fullDesc = trim($_POST['full_description'] ?? '');
    $isAvailable = isset($_POST['is_available']) ? 1 : 0;
    $isFeatured = isset($_POST['is_featured']) ? 1 : 0;
    $sortOrder = (int)($_POST['sort_order'] ?? 0);

    // Validate
    if (!$name) $errors[] = 'Item name is required.';
    if (!$categoryId) $errors[] = 'Please select a category.';
    if ($price <= 0) $errors[] = 'Price must be greater than zero.';

    // Generate slug
    $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $name));
    $slug = trim($slug, '-');
    $existing = $db->selectOne("SELECT item_id FROM menu_items WHERE slug = ?", [$slug]);
    if ($existing) $slug .= '-' . time();

    // Handle image upload
    $imageUrl = '';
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
                $imageUrl = 'assets/images/menu/' . $filename;
            } else {
                $errors[] = 'Failed to upload image.';
            }
        }
    }

    if (empty($errors)) {
        $db->insert('menu_items', [
            'category_id' => $categoryId,
            'name' => $name,
            'slug' => $slug,
            'short_description' => $shortDesc ?: null,
            'full_description' => $fullDesc ?: null,
            'price' => $price,
            'price_unit' => $priceUnit ?: null,
            'image_url' => $imageUrl ?: null,
            'is_available' => $isAvailable,
            'is_featured' => $isFeatured,
            'sort_order' => $sortOrder,
        ]);
        header('Location: ' . getAdminUrl('menu/') . '?added=1');
        exit;
    }
}

require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/sidebar.php';
?>

<ul class="breadcrumb">
    <li><a href="<?= getAdminUrl() ?>">Dashboard</a></li>
    <li class="separator"><i class="fas fa-chevron-right"></i></li>
    <li><a href="<?= getAdminUrl('menu/') ?>">Menu Items</a></li>
    <li class="separator"><i class="fas fa-chevron-right"></i></li>
    <li class="current">Add Item</li>
</ul>

<div class="page-header">
    <div>
        <h1><i class="fas fa-plus-circle"></i> Add Menu Item</h1>
        <p class="page-subtitle">Create a new menu item for TJ Grill</p>
    </div>
</div>

<?php if ($errors): ?>
<div class="alert alert-danger">
    <i class="fas fa-exclamation-circle"></i>
    <ul style="margin:0;padding-left:20px;">
        <?php foreach ($errors as $error): ?>
        <li><?= e($error) ?></li>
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
                           value="<?= e($old['name'] ?? '') ?>" placeholder="e.g. Pork BBQ Skewers">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label" for="category_id">Category <span class="required">*</span></label>
                        <select id="category_id" name="category_id" class="form-select" required>
                            <option value="">Select Category</option>
                            <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['category_id'] ?>" <?= ($old['category_id'] ?? '') == $cat['category_id'] ? 'selected' : '' ?>>
                                <?= e($cat['name']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="sort_order">Sort Order</label>
                        <input type="number" id="sort_order" name="sort_order" class="form-input" 
                               value="<?= e($old['sort_order'] ?? '0') ?>" min="0">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="short_description">Short Description</label>
                    <input type="text" id="short_description" name="short_description" class="form-input" 
                           value="<?= e($old['short_description'] ?? '') ?>" placeholder="Brief card description" maxlength="500">
                </div>
                <div class="form-group">
                    <label class="form-label" for="full_description">Full Description</label>
                    <textarea id="full_description" name="full_description" class="form-textarea" rows="5"
                              placeholder="Detailed description for the modal popup"><?= e($old['full_description'] ?? '') ?></textarea>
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
                                   value="<?= e($old['price'] ?? '') ?>" step="0.01" min="0.01" placeholder="0.00">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="price_unit">Unit</label>
                            <input type="text" id="price_unit" name="price_unit" class="form-input" 
                                   value="<?= e($old['price_unit'] ?? '') ?>" placeholder="e.g. /pc, /kg">
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header"><h3><i class="fas fa-image"></i> Image</h3></div>
                <div class="card-body">
                    <div class="form-group">
                        <label class="form-label">Item Image</label>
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
                        <input type="checkbox" name="is_available" value="1" <?= ($old['is_available'] ?? '1') ? 'checked' : '' ?>>
                        <span>Available for ordering</span>
                    </label>
                    <label class="form-checkbox">
                        <input type="checkbox" name="is_featured" value="1" <?= ($old['is_featured'] ?? '') ? 'checked' : '' ?>>
                        <span>Featured item (shown on homepage)</span>
                    </label>
                </div>
            </div>
        </div>
    </div>

    <div class="form-actions mt-3">
        <a href="<?= getAdminUrl('menu/') ?>" class="btn btn-outline">Cancel</a>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Item</button>
    </div>
</form>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
