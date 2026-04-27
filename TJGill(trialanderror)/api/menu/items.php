<?php
/**
 * GET /api/menu/items.php
 * 
 * Query params:
 *   ?category={slug}   — Get items in a category
 *   ?featured=true     — Get featured items only
 *   (none)             — Get all available items grouped by category
 */

define('APP_ROOT', dirname(dirname(__DIR__)));

require_once APP_ROOT . '/middleware/cors.php';
require_once APP_ROOT . '/classes/Response.php';
require_once APP_ROOT . '/classes/MenuItem.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    Response::methodNotAllowed('GET');
}

$menu = new MenuItem();

// Category filter
if (!empty($_GET['category'])) {
    $slug = preg_replace('/[^a-z0-9\-]/', '', strtolower($_GET['category']));
    $items = $menu->getItemsByCategory($slug);
    Response::success($items);
}

// Featured filter
if (isset($_GET['featured']) && $_GET['featured'] === 'true') {
    $items = $menu->getFeaturedItems();
    Response::success($items);
}

// All items grouped
$items = $menu->getAllAvailableItems();
Response::success($items);
