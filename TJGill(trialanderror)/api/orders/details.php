<?php
/**
 * GET /api/orders/details.php
 * 
 * Get detailed information for a single order.
 * Requires authentication — only returns orders belonging to the current user.
 * 
 * Query params: ?order_id=5
 */

define('APP_ROOT', dirname(dirname(__DIR__)));

require_once APP_ROOT . '/middleware/cors.php';
require_once APP_ROOT . '/middleware/auth.php';
require_once APP_ROOT . '/classes/Order.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    Response::methodNotAllowed('GET');
}

$orderId = isset($_GET['order_id']) ? (int) $_GET['order_id'] : 0;
if ($orderId <= 0) {
    Response::error('Order ID is required', 400);
}

$order = new Order();
$details = $order->getOrderDetails($orderId, $auth->getUserId());

if (!$details) {
    Response::notFound('Order not found');
}

Response::success($details);
