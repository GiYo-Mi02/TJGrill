<?php
/**
 * POST /api/contact/submit.php
 * 
 * Submit a contact / general inquiry form.
 * No authentication required. Stores message in a contact_messages
 * table and optionally emails the admin.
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

// ── Validate ─────────────────────────────────────────────────────
$v = new Validator($data);
$v->required('name')->minLength('name', 2)->maxLength('name', 100);
$v->required('email')->email('email');
$v->required('subject')->minLength('subject', 3)->maxLength('subject', 200);
$v->required('message')->minLength('message', 10)->maxLength('message', 2000);

if ($v->fails()) {
    Response::validationError($v->errors());
}

$clean = $v->only(['name', 'email', 'subject', 'message']);

// ── Store in database ────────────────────────────────────────────
$db = new Database();

$msgId = $db->insertRow('contact_messages', [
    'full_name'  => Validator::sanitise($clean['name']),
    'email'      => strtolower(trim($clean['email'])),
    'subject'    => Validator::sanitise($clean['subject']),
    'message'    => Validator::sanitise($clean['message']),
    'is_read'    => 0,
]);

if (!$msgId) {
    Response::serverError('Failed to send message');
}

// ── Notify admin via email (logged in dev mode) ──────────────────
$mailer = new Mailer();
$mailer->send(
    'admin@tjgrill.com',
    'New Contact Message: ' . $clean['subject'],
    "<p><strong>From:</strong> {$clean['name']} ({$clean['email']})</p>" .
    "<p><strong>Subject:</strong> {$clean['subject']}</p>" .
    "<hr><p>" . nl2br(htmlspecialchars($clean['message'])) . "</p>"
);

Response::created([
    'message' => 'Your message has been sent. We will get back to you soon!',
]);
