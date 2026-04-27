<?php
/**
 * TJ Grill — Review Submission & Moderation
 * 
 * Handles customer review submission, retrieval, and admin moderation.
 * 
 * @author TJ Grill Development Team
 * @version 1.0.0
 */

if (!defined('APP_ROOT')) {
    define('APP_ROOT', dirname(__DIR__));
}

require_once APP_ROOT . '/database/Database.php';

class Review
{
    private Database $db;

    public function __construct(?Database $db = null)
    {
        $this->db = $db ?? new Database();
    }

    // ========================================================================
    // PUBLIC OPERATIONS
    // ========================================================================

    /**
     * Get approved reviews for public display on the homepage.
     */
    public function getApprovedReviews(int $limit = 20, int $offset = 0): array
    {
        return $this->db->selectAll(
            "SELECT review_id, reviewer_name, review_text, rating,
                    is_verified, is_featured, created_at
             FROM reviews
             WHERE status = 'approved'
             ORDER BY is_featured DESC, created_at DESC
             LIMIT ? OFFSET ?",
            [$limit, $offset]
        );
    }

    /**
     * Get the featured review.
     */
    public function getFeaturedReview(): ?array
    {
        return $this->db->selectOne(
            "SELECT review_id, reviewer_name, review_text, rating,
                    is_verified, is_featured, created_at
             FROM reviews
             WHERE status = 'approved' AND is_featured = 1
             LIMIT 1"
        );
    }

    /**
     * Submit a new review (goes to pending moderation).
     *
     * @param array    $data   [reviewer_name, review_text, rating]
     * @param int|null $userId Optional user ID if logged in
     * @return array           ['success' => bool, 'message' => string]
     */
    public function submit(array $data, ?int $userId = null): array
    {
        $id = $this->db->insert(
            "INSERT INTO reviews (user_id, reviewer_name, review_text, rating, status)
             VALUES (?, ?, ?, ?, 'pending')",
            [
                $userId,
                $data['reviewer_name'],
                $data['review_text'],
                $data['rating'],
            ]
        );

        if ($id === false) {
            return ['success' => false, 'message' => 'Failed to submit review.'];
        }

        return [
            'success'   => true,
            'review_id' => $id,
            'message'   => 'Review submitted! It will appear after moderation.',
        ];
    }

    /**
     * Get review statistics for public display.
     */
    public function getStats(): array
    {
        $stats = $this->db->selectOne(
            "SELECT COUNT(*) as total_reviews,
                    COALESCE(AVG(rating), 0) as average_rating,
                    SUM(CASE WHEN rating = 5 THEN 1 ELSE 0 END) as five_star,
                    SUM(CASE WHEN rating = 4 THEN 1 ELSE 0 END) as four_star,
                    SUM(CASE WHEN rating = 3 THEN 1 ELSE 0 END) as three_star,
                    SUM(CASE WHEN rating = 2 THEN 1 ELSE 0 END) as two_star,
                    SUM(CASE WHEN rating = 1 THEN 1 ELSE 0 END) as one_star
             FROM reviews
             WHERE status = 'approved'"
        );

        return [
            'total_reviews'  => (int) ($stats['total_reviews'] ?? 0),
            'average_rating' => round((float) ($stats['average_rating'] ?? 0), 1),
            'five_star'      => (int) ($stats['five_star'] ?? 0),
            'four_star'      => (int) ($stats['four_star'] ?? 0),
            'three_star'     => (int) ($stats['three_star'] ?? 0),
            'two_star'       => (int) ($stats['two_star'] ?? 0),
            'one_star'       => (int) ($stats['one_star'] ?? 0),
        ];
    }

    // ========================================================================
    // ADMIN OPERATIONS
    // ========================================================================

    /**
     * Get reviews pending moderation.
     */
    public function getPendingReviews(int $limit = 50, int $offset = 0): array
    {
        return $this->db->selectAll(
            "SELECT * FROM reviews WHERE status = 'pending' ORDER BY created_at DESC LIMIT ? OFFSET ?",
            [$limit, $offset]
        );
    }

    /**
     * Get all reviews for admin management.
     */
    public function getAllReviews(int $limit = 50, int $offset = 0, string $statusFilter = ''): array
    {
        $where = '1=1';
        $params = [];

        if ($statusFilter) {
            $where = 'status = ?';
            $params[] = $statusFilter;
        }

        $params[] = $limit;
        $params[] = $offset;

        return $this->db->selectAll(
            "SELECT * FROM reviews WHERE {$where} ORDER BY created_at DESC LIMIT ? OFFSET ?",
            $params
        );
    }

    /**
     * Approve or reject a review.
     *
     * @param int    $reviewId Review ID
     * @param string $action   'approved' or 'rejected'
     * @return bool            Success
     */
    public function moderate(int $reviewId, string $action): bool
    {
        if (!in_array($action, ['approved', 'rejected'], true)) {
            return false;
        }

        return $this->db->update(
            "UPDATE reviews SET status = ? WHERE review_id = ?",
            [$action, $reviewId]
        ) > 0;
    }

    /**
     * Toggle the featured flag on a review.
     */
    public function toggleFeatured(int $reviewId, bool $featured): bool
    {
        // If featuring, un-feature all others first
        if ($featured) {
            $this->db->update("UPDATE reviews SET is_featured = 0 WHERE is_featured = 1");
        }

        return $this->db->update(
            "UPDATE reviews SET is_featured = ? WHERE review_id = ?",
            [$featured ? 1 : 0, $reviewId]
        ) > 0;
    }

    /**
     * Toggle the verified badge on a review.
     */
    public function toggleVerified(int $reviewId, bool $verified): bool
    {
        return $this->db->update(
            "UPDATE reviews SET is_verified = ? WHERE review_id = ?",
            [$verified ? 1 : 0, $reviewId]
        ) > 0;
    }
}
