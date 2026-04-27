<?php
/**
 * TJ Grill Admin — Store Settings
 */
$pageTitle = 'Store Settings';
require_once dirname(__DIR__) . '/includes/auth-check.php';

$message = '';

// Handle save
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_settings'])) {
    $settings = $_POST['settings'] ?? [];
    foreach ($settings as $key => $value) {
        $key = preg_replace('/[^a-z0-9_]/', '', $key);
        $existing = $db->selectOne("SELECT setting_id FROM store_settings WHERE setting_key = ?", [$key]);
        if ($existing) {
            $db->update('store_settings', ['setting_value' => $value], 'setting_key = ?', [$key]);
        } else {
            $db->insert('store_settings', ['setting_key' => $key, 'setting_value' => $value]);
        }
    }
    $message = 'Settings saved successfully.';
}

// Load all settings
$settingsRaw = $db->selectAll("SELECT * FROM store_settings ORDER BY setting_key");
$settings = [];
foreach ($settingsRaw as $s) {
    $settings[$s['setting_key']] = $s['setting_value'];
}

// Helper
function getSetting($key, $default = '') {
    global $settings;
    return $settings[$key] ?? $default;
}

require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/sidebar.php';
?>

<div class="page-header">
    <div>
        <h1><i class="fas fa-cog"></i> Store Settings</h1>
        <p class="page-subtitle">Manage store information and configuration</p>
    </div>
    <div class="page-actions">
        <a href="<?= getAdminUrl('settings/admins.php') ?>" class="btn btn-outline"><i class="fas fa-users-cog"></i> Admin Users</a>
    </div>
</div>

<?php if ($message): ?>
<div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= e($message) ?></div>
<?php endif; ?>

<form method="post">
    <!-- Store Info -->
    <div class="card mb-3">
        <div class="card-header"><h3><i class="fas fa-store"></i> Store Information</h3></div>
        <div class="card-body">
            <div class="form-group">
                <label class="form-label">Store Name</label>
                <input type="text" name="settings[store_name]" class="form-input" 
                       value="<?= e(getSetting('store_name', 'TJ Grill - Authentic Filipino BBQ')) ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Store Address</label>
                <textarea name="settings[store_address]" class="form-textarea" rows="2"><?= e(getSetting('store_address')) ?></textarea>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Phone Number</label>
                    <input type="text" name="settings[store_phone]" class="form-input" 
                           value="<?= e(getSetting('store_phone')) ?>" placeholder="+63 XXX XXX XXXX">
                </div>
                <div class="form-group">
                    <label class="form-label">Email Address</label>
                    <input type="email" name="settings[store_email]" class="form-input" 
                           value="<?= e(getSetting('store_email')) ?>">
                </div>
            </div>
        </div>
    </div>

    <!-- Operating Hours -->
    <div class="card mb-3">
        <div class="card-header"><h3><i class="fas fa-clock"></i> Operating Hours</h3></div>
        <div class="card-body">
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Weekday Hours</label>
                    <input type="text" name="settings[hours_weekday]" class="form-input" 
                           value="<?= e(getSetting('hours_weekday', '10:00 AM - 9:00 PM')) ?>" placeholder="10:00 AM - 9:00 PM">
                </div>
                <div class="form-group">
                    <label class="form-label">Weekend Hours</label>
                    <input type="text" name="settings[hours_weekend]" class="form-input" 
                           value="<?= e(getSetting('hours_weekend', '9:00 AM - 10:00 PM')) ?>" placeholder="9:00 AM - 10:00 PM">
                </div>
            </div>
        </div>
    </div>

    <!-- Delivery -->
    <div class="card mb-3">
        <div class="card-header"><h3><i class="fas fa-truck"></i> Delivery Settings</h3></div>
        <div class="card-body">
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Delivery Fee (₱)</label>
                    <input type="number" name="settings[delivery_fee]" class="form-input" step="0.01" min="0"
                           value="<?= e(getSetting('delivery_fee', '50')) ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Minimum Order (₱)</label>
                    <input type="number" name="settings[minimum_order]" class="form-input" step="0.01" min="0"
                           value="<?= e(getSetting('minimum_order', '200')) ?>">
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Free Delivery Threshold (₱)</label>
                <input type="number" name="settings[free_delivery_threshold]" class="form-input" step="0.01" min="0"
                       value="<?= e(getSetting('free_delivery_threshold', '1000')) ?>">
                <small class="form-hint">Orders above this amount get free delivery. Set 0 to disable.</small>
            </div>
            <div class="form-group">
                <label class="form-label">Delivery Areas</label>
                <textarea name="settings[delivery_areas]" class="form-textarea" rows="3" 
                          placeholder="List delivery areas, one per line"><?= e(getSetting('delivery_areas')) ?></textarea>
            </div>
        </div>
    </div>

    <!-- Social Media -->
    <div class="card mb-3">
        <div class="card-header"><h3><i class="fas fa-share-alt"></i> Social Media Links</h3></div>
        <div class="card-body">
            <div class="form-group">
                <label class="form-label"><i class="fab fa-facebook"></i> Facebook</label>
                <input type="url" name="settings[social_facebook]" class="form-input" 
                       value="<?= e(getSetting('social_facebook')) ?>" placeholder="https://facebook.com/...">
            </div>
            <div class="form-group">
                <label class="form-label"><i class="fab fa-instagram"></i> Instagram</label>
                <input type="url" name="settings[social_instagram]" class="form-input" 
                       value="<?= e(getSetting('social_instagram')) ?>" placeholder="https://instagram.com/...">
            </div>
            <div class="form-group">
                <label class="form-label"><i class="fab fa-tiktok"></i> TikTok</label>
                <input type="url" name="settings[social_tiktok]" class="form-input" 
                       value="<?= e(getSetting('social_tiktok')) ?>" placeholder="https://tiktok.com/@...">
            </div>
        </div>
    </div>

    <div class="form-actions">
        <button type="submit" name="save_settings" class="btn btn-primary"><i class="fas fa-save"></i> Save Settings</button>
    </div>
</form>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
