<?php
/**
 * GET|PUT /api/admin/settings.php
 * 
 * Admin store settings management.
 *   GET → List all store settings
 *   PUT → Update one or more settings
 * 
 * PUT body: { settings: { "delivery_fee": "50", "store_phone": "..." } }
 */

define('APP_ROOT', dirname(dirname(__DIR__)));

require_once APP_ROOT . '/middleware/cors.php';
require_once APP_ROOT . '/middleware/admin.php';
require_once APP_ROOT . '/classes/Validator.php';
require_once APP_ROOT . '/database/Database.php';

$db = new Database();

switch ($_SERVER['REQUEST_METHOD']) {

    // ── LIST ALL SETTINGS ────────────────────────────────────────
    case 'GET':
        $rows = $db->selectAll(
            "SELECT setting_id, setting_key, setting_value, description, updated_at
             FROM store_settings ORDER BY setting_key ASC"
        );
        Response::success($rows);
        break;

    // ── UPDATE SETTINGS ──────────────────────────────────────────
    case 'PUT':
        $data = Validator::getJsonInput();

        $settings = $data['settings'] ?? [];
        if (empty($settings) || !is_array($settings)) {
            Response::error('Settings object is required', 400);
        }

        $updated = 0;

        $db->transaction(function () use ($db, $settings, &$updated) {
            foreach ($settings as $key => $value) {
                $key   = Validator::sanitise($key);
                $value = Validator::sanitise($value);

                // Upsert each setting
                $exists = $db->selectValue(
                    "SELECT COUNT(*) FROM store_settings WHERE setting_key = :key",
                    ['key' => $key]
                );

                if ($exists) {
                    $db->updateRow(
                        'store_settings',
                        ['setting_value' => $value],
                        'setting_key = :key',
                        ['key' => $key]
                    );
                } else {
                    $db->insertRow('store_settings', [
                        'setting_key'   => $key,
                        'setting_value' => $value,
                    ]);
                }

                $updated++;
            }
        });

        Response::success(null, "{$updated} setting(s) updated");
        break;

    default:
        Response::methodNotAllowed('GET, PUT');
}
