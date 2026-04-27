<?php
/**
 * POST /api/admin/bulk_update_orders.php
 * 
 * Bulk update order statuses. Admin session guarded.
 * Body: { order_ids: [1,2,3], status: "confirmed" }
 */
define('APP_ROOT', dirname(dirname(__DIR__)));

require_once APP_ROOT . '/middleware/cors.php';
require_once APP_ROOT . '/middleware/admin.php';
require_once APP_ROOT . '/classes/Order.php';
require_once APP_ROOT . '/classes/Validator.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Response::methodNotAllowed('POST');
}

$data = Validator::getJsonInput();

$orderIds = $data['order_ids'] ?? [];
$status = $data['status'] ?? '';

if (empty($orderIds) || !is_array($orderIds)) {
    Response::error('At least one order must be selected.', 400);
}

$validStatuses = ['pending', 'confirmed', 'preparing', 'out_for_delivery', 'delivered', 'cancelled'];
if (!in_array($status, $validStatuses, true)) {
    Response::error('Invalid status.', 400);
}

$order = new Order();
$updated = 0;

foreach ($orderIds as $id) {
    $id = (int) $id;
    if ($id > 0 && $order->updateStatus($id, $status)) {
        $updated++;
    }
}

if ($updated > 0) {
    Response::success(
        ['updated' => $updated],
        "{$updated} order(s) updated to " . str_replace('_', ' ', $status) . "."
    );
} else {
    Response::error('No orders were updated.', 400);
}
