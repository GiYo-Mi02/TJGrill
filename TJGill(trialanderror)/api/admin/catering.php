<?php
/**
 * GET|PUT /api/admin/catering.php
 * 
 * Admin catering inquiry management.
 *   GET → List catering inquiries with optional filters
 *   PUT → Update inquiry status
 * 
 * GET query params: ?status=pending|confirmed|completed|cancelled&limit=20&offset=0
 * PUT body: { inquiry_id, status, admin_notes? }
 */

define('APP_ROOT', dirname(dirname(__DIR__)));

require_once APP_ROOT . '/middleware/cors.php';
require_once APP_ROOT . '/middleware/admin.php';
require_once APP_ROOT . '/classes/Validator.php';
require_once APP_ROOT . '/database/Database.php';

$db = new Database();

switch ($_SERVER['REQUEST_METHOD']) {

    // ── LIST INQUIRIES ───────────────────────────────────────────
    case 'GET':
        $limit  = min(100, max(1, (int) ($_GET['limit'] ?? 20)));
        $offset = max(0, (int) ($_GET['offset'] ?? 0));

        $where  = [];
        $params = [];

        if (!empty($_GET['status'])) {
            $where[]           = 'status = :status';
            $params['status']  = $_GET['status'];
        }

        $sql = "SELECT * FROM catering_inquiries";
        if (!empty($where)) {
            $sql .= " WHERE " . implode(' AND ', $where);
        }
        $sql .= " ORDER BY event_date ASC LIMIT :limit OFFSET :offset";

        $params['limit']  = $limit;
        $params['offset'] = $offset;

        $inquiries = $db->selectAll($sql, $params);

        Response::success($inquiries);
        break;

    // ── UPDATE STATUS ────────────────────────────────────────────
    case 'PUT':
        $data = Validator::getJsonInput();

        $inquiryId = (int) ($data['inquiry_id'] ?? 0);
        if ($inquiryId <= 0) {
            Response::error('Inquiry ID is required', 400);
        }

        $validStatuses = ['new', 'reviewed', 'quoted', 'confirmed', 'declined'];
        $status = $data['status'] ?? '';
        if (!in_array($status, $validStatuses)) {
            Response::error('Invalid status. Use: ' . implode(', ', $validStatuses), 400);
        }

        $updates = ['status' => $status];

        // Optional admin notes
        if (isset($data['admin_notes'])) {
            $updates['admin_notes'] = Validator::sanitise($data['admin_notes']);
        }

        $result = $db->updateRow('catering_inquiries', $updates, 'inquiry_id = :id', ['id' => $inquiryId]);

        if ($result) {
            Response::success(null, 'Catering inquiry updated');
        } else {
            Response::error('Failed to update inquiry', 500);
        }
        break;

    default:
        Response::methodNotAllowed('GET, PUT');
}
