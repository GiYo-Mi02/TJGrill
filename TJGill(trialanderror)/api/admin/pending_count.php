<?php
/**
 * GET /api/admin/pending_count.php
 * 
 * Returns JSON count of pending orders. Admin session guarded.
 */
define('APP_ROOT', dirname(dirname(__DIR__)));

require_once APP_ROOT . '/middleware/cors.php';
require_once APP_ROOT . '/middleware/admin.php';
require_once APP_ROOT . '/database/Database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    Response::methodNotAllowed('GET');
}

$db = new Database();
$count = $db->count('orders', "order_status = 'pending'");

Response::success(['count' => $count]);
