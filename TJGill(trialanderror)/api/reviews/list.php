<?php
/**
 * GET /api/reviews/list.php
 * 
 * Get approved customer reviews.
 * Public — no authentication required.
 * 
 * Query params: ?limit=10&offset=0&featured=true
 */

define('APP_ROOT', dirname(dirname(__DIR__)));

require_once APP_ROOT . '/middleware/cors.php';
require_once APP_ROOT . '/classes/Response.php';
require_once APP_ROOT . '/classes/Review.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    Response::methodNotAllowed('GET');
}

$review = new Review();

// If requesting only featured review
if (isset($_GET['featured']) && $_GET['featured'] === 'true') {
    $featured = $review->getFeaturedReview();
    Response::success($featured);
}

$limit  = min(50, max(1, (int) ($_GET['limit'] ?? 10)));
$offset = max(0, (int) ($_GET['offset'] ?? 0));

$reviews = $review->getApprovedReviews($limit, $offset);

Response::success($reviews);
