<?php
/**
 * GET|PUT /api/admin/reviews.php
 * 
 * Admin review moderation.
 *   GET → List reviews (pending, all, etc.)
 *   PUT → Moderate a review (approve/reject/feature/verify)
 * 
 * GET query params: ?filter=pending|all&limit=20&offset=0
 * PUT body: { review_id, action: "approve"|"reject"|"feature"|"unfeature"|"verify"|"unverify" }
 */

define('APP_ROOT', dirname(dirname(__DIR__)));

require_once APP_ROOT . '/middleware/cors.php';
require_once APP_ROOT . '/middleware/admin.php';
require_once APP_ROOT . '/classes/Review.php';
require_once APP_ROOT . '/classes/Validator.php';

$review = new Review();

switch ($_SERVER['REQUEST_METHOD']) {

    // ── LIST REVIEWS ─────────────────────────────────────────────
    case 'GET':
        $filter = $_GET['filter'] ?? 'pending';
        $limit  = min(100, max(1, (int) ($_GET['limit'] ?? 20)));
        $offset = max(0, (int) ($_GET['offset'] ?? 0));

        if ($filter === 'pending') {
            $reviews = $review->getPendingReviews($limit, $offset);
        } else {
            $reviews = $review->getAllReviews($limit, $offset);
        }

        Response::success($reviews);
        break;

    // ── MODERATE REVIEW ──────────────────────────────────────────
    case 'PUT':
        $data = Validator::getJsonInput();

        $reviewId = (int) ($data['review_id'] ?? 0);
        if ($reviewId <= 0) {
            Response::error('Review ID is required', 400);
        }

        $action = $data['action'] ?? '';
        $result = false;

        switch ($action) {
            case 'approve':
                $result = $review->moderate($reviewId, 'approved');
                break;

            case 'reject':
                $result = $review->moderate($reviewId, 'rejected');
                break;

            case 'feature':
                $result = $review->toggleFeatured($reviewId, true);
                break;

            case 'unfeature':
                $result = $review->toggleFeatured($reviewId, false);
                break;

            case 'verify':
                $result = $review->toggleVerified($reviewId, true);
                break;

            case 'unverify':
                $result = $review->toggleVerified($reviewId, false);
                break;

            default:
                Response::error('Invalid action. Use: approve, reject, feature, unfeature, verify, unverify', 400);
        }

        if ($result) {
            Response::success(null, 'Review updated');
        } else {
            Response::error('Failed to update review', 500);
        }
        break;

    default:
        Response::methodNotAllowed('GET, PUT');
}
