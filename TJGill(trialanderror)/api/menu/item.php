<?php
/**
 * GET /api/menu/item.php?id={item_id}
 * 
 * Get a single menu item's full details.
 */

define('APP_ROOT', dirname(dirname(__DIR__)));

require_once APP_ROOT . '/middleware/cors.php';
require_once APP_ROOT . '/classes/Response.php';
require_once APP_ROOT . '/classes/MenuItem.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    Response::methodNotAllowed('GET');
}

$itemId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$itemId) {
    Response::error('Item ID is required.', 400);
}

$menu = new MenuItem();
$item = $menu->getItemById($itemId);

if (!$item) {
    Response::notFound('Menu item not found.');
}

Response::success($item);
