<?php
/**
 * TJ Grill — User Account Management
 * 
 * Handles user profile operations: fetch, update, password change.
 * 
 * @author TJ Grill Development Team
 * @version 1.0.0
 */

if (!defined('APP_ROOT')) {
    define('APP_ROOT', dirname(__DIR__));
}

require_once APP_ROOT . '/database/Database.php';

class User
{
    private Database $db;

    public function __construct(?Database $db = null)
    {
        $this->db = $db ?? new Database();
    }

    /**
     * Find a user by their ID.
     */
    public function findById(int $userId): ?array
    {
        return $this->db->selectOne(
            "SELECT user_id, first_name, last_name, email, phone, avatar, is_verified, created_at, updated_at
             FROM users WHERE user_id = ?",
            [$userId]
        );
    }

    /**
     * Find a user by their email address.
     */
    public function findByEmail(string $email): ?array
    {
        return $this->db->selectOne(
            "SELECT user_id, first_name, last_name, email, phone, avatar, is_verified, created_at, updated_at
             FROM users WHERE email = ?",
            [$email]
        );
    }

    /**
     * Update a user's profile information.
     *
     * @param int   $userId User ID
     * @param array $data   Fields to update
     * @return bool         Whether the update was successful
     */
    public function updateProfile(int $userId, array $data): bool
    {
        $allowed = ['first_name', 'last_name', 'phone', 'avatar'];
        $updateData = array_intersect_key($data, array_flip($allowed));

        if (empty($updateData)) {
            return false;
        }

        $rows = $this->db->updateRow('users', $updateData, 'user_id = ?', [$userId]);
        return $rows > 0;
    }

    /**
     * Change a user's password.
     *
     * @param int    $userId      User ID
     * @param string $oldPassword Current password
     * @param string $newPassword New password
     * @return array              ['success' => bool, 'message' => string]
     */
    public function changePassword(int $userId, string $oldPassword, string $newPassword): array
    {
        $user = $this->db->selectOne(
            "SELECT password FROM users WHERE user_id = ?",
            [$userId]
        );

        if (!$user) {
            return ['success' => false, 'message' => 'User not found.'];
        }

        if (!password_verify($oldPassword, $user['password'])) {
            return ['success' => false, 'message' => 'Current password is incorrect.'];
        }

        $hashed = password_hash($newPassword, PASSWORD_DEFAULT, ['cost' => 12]);
        $this->db->update(
            "UPDATE users SET password = ? WHERE user_id = ?",
            [$hashed, $userId]
        );

        return ['success' => true, 'message' => 'Password updated successfully.'];
    }

    /**
     * Get count of all users.
     */
    public function getTotalCount(): int
    {
        return $this->db->count('users');
    }
}
