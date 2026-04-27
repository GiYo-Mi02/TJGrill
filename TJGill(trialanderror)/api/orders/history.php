<?php
/**
 * GET /api/orders/history.php
 * 
 * Get the current user's order history.
 * 
 * Query params: ?limit=20&offset=0
 */

define('APP_ROOT', dirname(dirname(__DIR__)));

require_once APP_ROOT . '/middleware/cors.php';
require_once APP_ROOT . '/middleware/auth.php';
require_once APP_ROOT . '/classes/Order.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    Response::methodNotAllowed('GET');
}

$limit  = min(50, max(1, (int) ($_GET['limit'] ?? 20)));
$offset = max(0, (int) ($_GET['offset'] ?? 0));

$order = new Order();
$orders = $order->getUserOrders($auth->getUserId(), $limit, $offset);

Response::success($orders);
