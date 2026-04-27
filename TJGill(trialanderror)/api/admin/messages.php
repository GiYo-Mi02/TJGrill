<?php
/**
 * GET|PUT /api/admin/messages.php
 * 
 * Admin contact message management.
 *   GET → List messages with optional filters
 *   PUT → Mark as read/unread
 * 
 * GET query params: ?filter=unread|all&limit=20&offset=0
 * PUT body: { message_id, is_read: 1|0 }
 */

define('APP_ROOT', dirname(dirname(__DIR__)));

require_once APP_ROOT . '/middleware/cors.php';
require_once APP_ROOT . '/middleware/admin.php';
require_once APP_ROOT . '/classes/Validator.php';
require_once APP_ROOT . '/database/Database.php';

$db = new Database();

switch ($_SERVER['REQUEST_METHOD']) {

    // ── LIST MESSAGES ────────────────────────────────────────────
    case 'GET':
        $filter = $_GET['filter'] ?? 'all';
        $limit  = min(100, max(1, (int) ($_GET['limit'] ?? 20)));
        $offset = max(0, (int) ($_GET['offset'] ?? 0));

        $where  = [];
        $params = [];

        if ($filter === 'unread') {
            $where[] = 'is_read = 0';
        }

        $sql = "SELECT * FROM contact_messages";
        if (!empty($where)) {
            $sql .= " WHERE " . implode(' AND ', $where);
        }
        $sql .= " ORDER BY created_at DESC LIMIT :limit OFFSET :offset";

        $params['limit']  = $limit;
        $params['offset'] = $offset;

        $messages = $db->selectAll($sql, $params);

        // Get unread count
        $unreadCount = (int) $db->selectValue(
            "SELECT COUNT(*) FROM contact_messages WHERE is_read = 0"
        );

        Response::success([
            'messages'     => $messages,
            'unread_count' => $unreadCount,
        ]);
        break;

    // ── MARK READ/UNREAD ─────────────────────────────────────────
    case 'PUT':
        $data = Validator::getJsonInput();

        $messageId = (int) ($data['message_id'] ?? 0);
        if ($messageId <= 0) {
            Response::error('Message ID is required', 400);
        }

        $isRead = isset($data['is_read']) ? (int) $data['is_read'] : 1;

        $result = $db->updateRow(
            'contact_messages',
            ['is_read' => $isRead],
            'message_id = :id',
            ['id' => $messageId]
        );

        if ($result) {
            Response::success(null, $isRead ? 'Marked as read' : 'Marked as unread');
        } else {
            Response::error('Failed to update message', 500);
        }
        break;

    default:
        Response::methodNotAllowed('GET, PUT');
}
