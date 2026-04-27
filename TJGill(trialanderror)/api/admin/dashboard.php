<?php
/**
 * GET /api/admin/dashboard.php
 * 
 * Returns dashboard overview stats for the admin panel.
 * Requires admin authentication.
 */

define('APP_ROOT', dirname(dirname(__DIR__)));

require_once APP_ROOT . '/middleware/cors.php';
require_once APP_ROOT . '/middleware/admin.php';
require_once APP_ROOT . '/classes/Order.php';
require_once APP_ROOT . '/classes/Review.php';
require_once APP_ROOT . '/classes/User.php';
require_once APP_ROOT . '/database/Database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    Response::methodNotAllowed('GET');
}

$order  = new Order();
$review = new Review();
$user   = new User();
$db     = new Database();

// ── Gather dashboard metrics ─────────────────────────────────────
$statusCounts    = $order->getStatusCounts();
$todayRevenue    = $order->getTodayRevenue();
$todayOrders     = $order->getTodayOrderCount();
$pendingReviews  = count($review->getPendingReviews());
$totalUsers      = $user->getTotalCount();

$pendingCatering = (int) $db->selectValue(
    "SELECT COUNT(*) FROM catering_inquiries WHERE status = 'new'"
);

$unreadMessages = (int) $db->selectValue(
    "SELECT COUNT(*) FROM contact_messages WHERE is_read = 0"
);

// Recent 5 orders
$recentOrders = $order->getAllOrders([], 5, 0);

Response::success([
    'today' => [
        'orders'  => $todayOrders,
        'revenue' => $todayRevenue,
    ],
    'order_status_counts'  => $statusCounts,
    'pending_reviews'      => $pendingReviews,
    'pending_catering'     => $pendingCatering,
    'unread_messages'      => $unreadMessages,
    'total_users'          => $totalUsers,
    'recent_orders'        => $recentOrders,
]);
