<?php
/**
 * POST /api/catering/submit.php
 * 
 * Submit a catering inquiry. No authentication required.
 * Stores the inquiry in the catering_inquiries table and sends
 * an acknowledgement email to the customer.
 */

define('APP_ROOT', dirname(dirname(__DIR__)));

require_once APP_ROOT . '/middleware/cors.php';
require_once APP_ROOT . '/classes/Response.php';
require_once APP_ROOT . '/classes/Validator.php';
require_once APP_ROOT . '/classes/Mailer.php';
require_once APP_ROOT . '/database/Database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Response::methodNotAllowed('POST');
}

$data = Validator::getJsonInput();

// ── Validate fields ──────────────────────────────────────────────
$v = new Validator($data);
$v->required('full_name')->minLength('full_name', 2)->maxLength('full_name', 100);
$v->required('email')->email('email');
$v->required('phone')->phone('phone');
$v->required('event_date')->date('event_date')->futureDate('event_date');
$v->required('event_type')->in('event_type', ['birthday', 'wedding', 'corporate', 'fiesta', 'other'], 'Event type');
$v->required('guest_count')->integer('guest_count')->min('guest_count', 10)->max('guest_count', 5000);
$v->required('venue')->maxLength('venue', 500);
$v->maxLength('special_requests', 2000);

if ($v->fails()) {
    Response::validationError($v->errors());
}

$clean = $v->only([
    'full_name', 'email', 'phone', 'event_date', 'event_type',
    'guest_count', 'venue', 'special_requests'
]);

// ── Insert into database ─────────────────────────────────────────
$db = new Database();

$inquiryId = $db->insertRow('catering_inquiries', [
    'full_name'         => Validator::sanitise($clean['full_name']),
    'email'             => strtolower(trim($clean['email'])),
    'phone'             => Validator::sanitise($clean['phone']),
    'event_date'        => $clean['event_date'],
    'event_type'        => $clean['event_type'],
    'guest_count'       => (int) $clean['guest_count'],
    'event_location'    => Validator::sanitise($clean['venue']),
    'special_requests'  => Validator::sanitise($clean['special_requests'] ?? ''),
    'status'            => 'new',
]);

if (!$inquiryId) {
    Response::serverError('Failed to submit catering inquiry');
}

// ── Send acknowledgement email ───────────────────────────────────
$mailer = new Mailer();
$mailer->sendCateringAcknowledgement($clean['email'], $clean['full_name']);

Response::created([
    'inquiry_id' => $inquiryId,
    'message'    => 'Your catering inquiry has been submitted successfully. We will contact you within 24 hours.',
]);
