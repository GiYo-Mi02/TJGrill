<?php
/**
 * GET /api/settings/public.php
 * 
 * Returns public site settings (business name, hours, contact info, etc.)
 * pulled from the site_settings table.
 * No authentication required.
 */

define('APP_ROOT', dirname(dirname(__DIR__)));

require_once APP_ROOT . '/middleware/cors.php';
require_once APP_ROOT . '/classes/Response.php';
require_once APP_ROOT . '/database/Database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    Response::methodNotAllowed('GET');
}

$db = new Database();

// Fetch all settings
$rows = $db->selectAll(
    "SELECT setting_key, setting_value FROM store_settings"
);

// Convert rows to key-value object
$settings = [];
foreach ($rows as $row) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

Response::success($settings);
