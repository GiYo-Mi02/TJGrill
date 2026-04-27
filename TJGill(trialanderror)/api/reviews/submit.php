<?php
/**
 * POST /api/reviews/submit.php
 * 
 * Submit a customer review. No authentication required
 * (guests can leave reviews). Each review goes through
 * admin moderation before appearing on the site.
 */

define('APP_ROOT', dirname(dirname(__DIR__)));

require_once APP_ROOT . '/middleware/cors.php';
require_once APP_ROOT . '/classes/Response.php';
require_once APP_ROOT . '/classes/Validator.php';
require_once APP_ROOT . '/classes/Review.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Response::methodNotAllowed('POST');
}

$data = Validator::getJsonInput();

// ── Validate ─────────────────────────────────────────────────────
$v = new Validator($data);
$v->required('customer_name')->minLength('customer_name', 2)->maxLength('customer_name', 100);
$v->required('rating')->integer('rating')->min('rating', 1)->max('rating', 5);
$v->required('comment')->minLength('comment', 10)->maxLength('comment', 1000);
$v->maxLength('location', 100);

if ($v->fails()) {
    Response::validationError($v->errors());
}

$clean = $v->only(['customer_name', 'rating', 'comment', 'location']);

// ── Rate limiting — 1 review per IP per 24 hours ─────────────────
$db = new \Database();
$ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
$recentCount = (int) $db->selectValue(
    "SELECT COUNT(*) FROM reviews
     WHERE ip_address = :ip AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)",
    ['ip' => $ip]
);

if ($recentCount >= 1) {
    Response::tooManyRequests('You can only submit one review per day');
}

// ── Submit ───────────────────────────────────────────────────────
$review = new Review();
$result = $review->submit([
    'reviewer_name' => Validator::sanitise($clean['customer_name']),
    'review_text'   => Validator::sanitise($clean['comment']),
    'rating'        => (int) $clean['rating'],
]);

if (!$result['success']) {
    Response::serverError('Failed to submit review');
}

Response::created([
    'review_id' => $result['review_id'],
    'message'   => 'Thank you for your review! It will appear on the site after moderation.',
]);
