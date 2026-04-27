<?php
/**
 * GET /api/orders/track.php
 * 
 * Public order tracking — no authentication required.
 * Looks up order by order number.
 * 
 * Query params: ?order_number=TJG-ABC123
 */

define('APP_ROOT', dirname(dirname(__DIR__)));

require_once APP_ROOT . '/middleware/cors.php';
require_once APP_ROOT . '/classes/Response.php';
require_once APP_ROOT . '/classes/Order.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    Response::methodNotAllowed('GET');
}

$orderNumber = trim($_GET['order_number'] ?? '');
if (empty($orderNumber)) {
    Response::error('Order number is required', 400);
}

// Basic format check: TJG-XXXXXX
if (!preg_match('/^TJG-[A-Z0-9]{6}$/i', $orderNumber)) {
    Response::error('Invalid order number format', 400);
}

$order = new Order();
$tracking = $order->trackOrder(strtoupper($orderNumber));

if (!$tracking) {
    Response::notFound('Order not found');
}

Response::success($tracking);
