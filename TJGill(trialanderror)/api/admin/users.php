<?php
/**
 * GET /api/admin/users.php
 * 
 * Admin user listing.
 *   GET → List registered users with pagination
 * 
 * Query params: ?search=john&limit=20&offset=0
 */

define('APP_ROOT', dirname(dirname(__DIR__)));

require_once APP_ROOT . '/middleware/cors.php';
require_once APP_ROOT . '/middleware/admin.php';
require_once APP_ROOT . '/database/Database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    Response::methodNotAllowed('GET');
}

$db     = new Database();
$limit  = min(100, max(1, (int) ($_GET['limit'] ?? 20)));
$offset = max(0, (int) ($_GET['offset'] ?? 0));

$where  = [];
$params = [];

if (!empty($_GET['search'])) {
    $search          = '%' . $_GET['search'] . '%';
    $where[]         = '(first_name LIKE :search OR last_name LIKE :search2 OR email LIKE :search3)';
    $params['search']  = $search;
    $params['search2'] = $search;
    $params['search3'] = $search;
}

$sql = "SELECT user_id, first_name, last_name, email, phone, is_verified, created_at
        FROM users";
if (!empty($where)) {
    $sql .= " WHERE " . implode(' AND ', $where);
}
$sql .= " ORDER BY created_at DESC LIMIT :limit OFFSET :offset";

$params['limit']  = $limit;
$params['offset'] = $offset;

$users = $db->selectAll($sql, $params);

$totalCount = (int) $db->selectValue("SELECT COUNT(*) FROM users");

Response::success([
    'users' => $users,
    'total' => $totalCount,
]);
