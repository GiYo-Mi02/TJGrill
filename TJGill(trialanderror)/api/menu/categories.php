<?php
/**
 * GET /api/menu/categories.php
 * 
 * Fetch all active menu categories.
 */

define('APP_ROOT', dirname(dirname(__DIR__)));

require_once APP_ROOT . '/middleware/cors.php';
require_once APP_ROOT . '/classes/Response.php';
require_once APP_ROOT . '/classes/MenuItem.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    Response::methodNotAllowed('GET');
}

$menu = new MenuItem();
$categories = $menu->getActiveCategories();

Response::success($categories);
