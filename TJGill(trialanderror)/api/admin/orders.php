<?php
/**
 * GET|PUT /api/admin/orders.php
 * 
 * Admin order management.
 *   GET  → List all orders with optional filters
 *   PUT  → Update order status or payment status
 * 
 * GET query params: ?status=pending&payment_status=unpaid&date=2025-07-15&search=TJG-&limit=20&offset=0
 * PUT body: { order_id, status?, payment_status? }
 */

define('APP_ROOT', dirname(dirname(__DIR__)));

require_once APP_ROOT . '/middleware/cors.php';
require_once APP_ROOT . '/middleware/admin.php';
require_once APP_ROOT . '/classes/Order.php';
require_once APP_ROOT . '/classes/Validator.php';

$order = new Order();

switch ($_SERVER['REQUEST_METHOD']) {

    // ── LIST ORDERS ──────────────────────────────────────────────
    case 'GET':
        $filters = [];
        if (!empty($_GET['status'])) {
            $filters['status'] = $_GET['status'];
        }
        if (!empty($_GET['payment_status'])) {
            $filters['payment_status'] = $_GET['payment_status'];
        }
        if (!empty($_GET['date'])) {
            $filters['date'] = $_GET['date'];
        }
        if (!empty($_GET['search'])) {
            $filters['search'] = $_GET['search'];
        }

        $limit  = min(100, max(1, (int) ($_GET['limit'] ?? 20)));
        $offset = max(0, (int) ($_GET['offset'] ?? 0));

        $orders = $order->getAllOrders($filters, $limit, $offset);

        Response::success($orders);
        break;

    // ── UPDATE ORDER ─────────────────────────────────────────────
    case 'PUT':
        $data = Validator::getJsonInput();

        $orderId = (int) ($data['order_id'] ?? 0);
        if ($orderId <= 0) {
            Response::error('Order ID is required', 400);
        }

        $updated = false;

        // Update order status
        if (!empty($data['status'])) {
            $validStatuses = ['pending', 'confirmed', 'preparing', 'out_for_delivery', 'delivered', 'cancelled'];
            if (!in_array($data['status'], $validStatuses)) {
                Response::error('Invalid status', 400);
            }
            $updated = $order->updateStatus($orderId, $data['status']);
        }

        // Update payment status
        if (!empty($data['payment_status'])) {
            $validPayment = ['pending', 'paid', 'failed', 'refunded'];
            if (!in_array($data['payment_status'], $validPayment)) {
                Response::error('Invalid payment status', 400);
            }
            $updated = $order->updatePaymentStatus($orderId, $data['payment_status']);
        }

        if ($updated) {
            Response::success(null, 'Order updated successfully');
        } else {
            Response::error('Failed to update order', 500);
        }
        break;

    default:
        Response::methodNotAllowed('GET, PUT');
}
