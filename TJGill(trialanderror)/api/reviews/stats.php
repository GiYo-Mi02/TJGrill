<?php
/**
 * GET /api/reviews/stats.php
 * 
 * Get aggregate review statistics (average rating, count by star).
 * Public — no authentication required.
 */

define('APP_ROOT', dirname(dirname(__DIR__)));

require_once APP_ROOT . '/middleware/cors.php';
require_once APP_ROOT . '/classes/Response.php';
require_once APP_ROOT . '/classes/Review.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    Response::methodNotAllowed('GET');
}

$review = new Review();
$stats  = $review->getStats();

Response::success($stats);
