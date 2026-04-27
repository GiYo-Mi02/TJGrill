<?php
/**
 * GET /api/catering/availability.php
 * 
 * Check catering availability for a given date.
 * Returns whether the date is available and how many events
 * are already booked. No authentication required.
 * 
 * Query params: ?date=2025-07-15
 */

define('APP_ROOT', dirname(dirname(__DIR__)));

require_once APP_ROOT . '/middleware/cors.php';
require_once APP_ROOT . '/classes/Response.php';
require_once APP_ROOT . '/database/Database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    Response::methodNotAllowed('GET');
}

$date = trim($_GET['date'] ?? '');
if (empty($date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    Response::error('A valid date (YYYY-MM-DD) is required', 400);
}

// Must be a future date
if (strtotime($date) <= strtotime('today')) {
    Response::error('Date must be in the future', 400);
}

$db = new Database();

// Count confirmed & new inquiries for this date
$booked = (int) $db->selectValue(
    "SELECT COUNT(*) FROM catering_inquiries
     WHERE event_date = :date AND status IN ('new', 'reviewed', 'quoted', 'confirmed')",
    ['date' => $date]
);

// Business rule: max 3 events per day
$maxPerDay  = 3;
$available  = $booked < $maxPerDay;

Response::success([
    'date'      => $date,
    'available' => $available,
    'booked'    => $booked,
    'remaining' => max(0, $maxPerDay - $booked),
]);
