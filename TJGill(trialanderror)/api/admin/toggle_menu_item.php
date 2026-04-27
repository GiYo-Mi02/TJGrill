<?php
/**
 * POST /api/admin/toggle_menu_item.php
 * 
 * Toggle menu item availability. Admin session guarded.
 * Body: { item_id: 5, is_available: 1 }
 */
define('APP_ROOT', dirname(dirname(__DIR__)));

require_once APP_ROOT . '/middleware/cors.php';
require_once APP_ROOT . '/middleware/admin.php';
require_once APP_ROOT . '/classes/Validator.php';
require_once APP_ROOT . '/database/Database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Response::methodNotAllowed('POST');
}

$data = Validator::getJsonInput();

$itemId = (int) ($data['item_id'] ?? 0);
$isAvailable = (int) ($data['is_available'] ?? 0);

if ($itemId <= 0) {
    Response::error('Item ID is required.', 400);
}

if (!in_array($isAvailable, [0, 1], true)) {
    Response::error('Invalid availability value.', 400);
}

$db = new Database();
$rows = $db->updateRow('menu_items', ['is_available' => $isAvailable], 'item_id = ?', [$itemId]);

if ($rows > 0) {
    Response::success(
        ['item_id' => $itemId, 'is_available' => $isAvailable],
        $isAvailable ? 'Item marked as available.' : 'Item marked as unavailable.'
    );
} else {
    Response::error('Item not found or no change.', 404);
}
