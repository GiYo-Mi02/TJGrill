<?php
/**
 * TJ Grill — Authentication & Session Management
 * 
 * Handles user/admin login, registration, session management,
 * CSRF token generation, and rate limiting on login attempts.
 * 
 * @author TJ Grill Development Team
 * @version 1.0.0
 */

if (!defined('APP_ROOT')) {
    define('APP_ROOT', dirname(__DIR__));
}

require_once APP_ROOT . '/database/Database.php';

class Auth
{
    private Database $db;
    private array $config;

    public function __construct(?Database $db = null)
    {
        $this->db = $db ?? new Database();
        $this->config = require APP_ROOT . '/config/app.php';
        $this->startSession();
    }

    // ========================================================================
    // SESSION MANAGEMENT
    // ========================================================================

    /**
     * Start or resume a secure session.
     */
    private function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $lifetime = $this->config['session_lifetime'] ?? 7200;

        session_name($this->config['session_name'] ?? 'TJGRILL_SESSION');
        session_set_cookie_params([
            'lifetime' => $lifetime,
            'path'     => '/',
            'domain'   => '',
            'secure'   => $this->config['session_secure'] ?? false,
            'httponly'  => true,
            'samesite'  => 'Lax',
        ]);

        session_start();

        // Regenerate ID periodically to prevent fixation
        if (!isset($_SESSION['_created'])) {
            $_SESSION['_created'] = time();
        } elseif (time() - $_SESSION['_created'] > 1800) {
            session_regenerate_id(true);
            $_SESSION['_created'] = time();
        }
    }

    // ========================================================================
    // USER AUTHENTICATION
    // ========================================================================

    /**
     * Register a new user account.
     *
     * @param array $data [first_name, last_name, email, password, phone?]
     * @return array      ['success' => bool, 'user_id' => int|null, 'message' => string]
     */
    public function register(array $data): array
    {
        // Check for existing email
        $existing = $this->db->selectOne(
            "SELECT user_id FROM users WHERE email = ?",
            [$data['email']]
        );

        if ($existing) {
            return ['success' => false, 'user_id' => null, 'message' => 'Email already registered.'];
        }

        $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT, [
            'cost' => $this->config['bcrypt_cost'] ?? 12,
        ]);

        $userId = $this->db->insert(
            "INSERT INTO users (first_name, last_name, email, password, phone) VALUES (?, ?, ?, ?, ?)",
            [
                $data['first_name'],
                $data['last_name'],
                $data['email'],
                $hashedPassword,
                $data['phone'] ?? null,
            ]
        );

        if ($userId === false) {
            return ['success' => false, 'user_id' => null, 'message' => 'Registration failed. Please try again.'];
        }

        // Auto-create a cart for the new user
        $this->db->insert("INSERT INTO cart (user_id) VALUES (?)", [$userId]);

        return ['success' => true, 'user_id' => $userId, 'message' => 'Account created successfully.'];
    }

    /**
     * Authenticate a user by email and password.
     *
     * @param string $email    User email
     * @param string $password Plain-text password
     * @return array           ['success' => bool, 'user' => array|null, 'message' => string]
     */
    public function login(string $email, string $password): array
    {
        // Rate limiting check
        if ($this->isLockedOut($email)) {
            $remaining = $this->getLockoutRemaining($email);
            return [
                'success' => false,
                'user'    => null,
                'message' => "Too many login attempts. Try again in {$remaining} minutes.",
            ];
        }

        $user = $this->db->selectOne(
            "SELECT * FROM users WHERE email = ?",
            [$email]
        );

        if (!$user || !password_verify($password, $user['password'])) {
            $this->recordFailedAttempt($email);
            return ['success' => false, 'user' => null, 'message' => 'Invalid email or password.'];
        }

        // Clear failed attempts on successful login
        $this->clearFailedAttempts($email);

        // Regenerate session ID to prevent fixation
        session_regenerate_id(true);

        // Store user in session
        $_SESSION['user_id']    = $user['user_id'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_name']  = $user['first_name'] . ' ' . $user['last_name'];
        $_SESSION['user_role']  = 'customer';
        $_SESSION['logged_in']  = true;
        $_SESSION['_created']   = time();

        // Remove password from returned data
        unset($user['password']);

        return ['success' => true, 'user' => $user, 'message' => 'Login successful.'];
    }

    /**
     * Authenticate an admin by email and password.
     *
     * @param string $email    Admin email
     * @param string $password Plain-text password
     * @return array           ['success' => bool, 'admin' => array|null, 'message' => string]
     */
    public function adminLogin(string $email, string $password): array
    {
        if ($this->isLockedOut('admin_' . $email)) {
            $remaining = $this->getLockoutRemaining('admin_' . $email);
            return [
                'success' => false,
                'admin'   => null,
                'message' => "Too many login attempts. Try again in {$remaining} minutes.",
            ];
        }

        $admin = $this->db->selectOne(
            "SELECT * FROM admins WHERE email = ?",
            [$email]
        );

        if (!$admin || !password_verify($password, $admin['password'])) {
            $this->recordFailedAttempt('admin_' . $email);
            return ['success' => false, 'admin' => null, 'message' => 'Invalid admin credentials.'];
        }

        $this->clearFailedAttempts('admin_' . $email);
        session_regenerate_id(true);

        $_SESSION['admin_id']    = $admin['admin_id'];
        $_SESSION['admin_email'] = $admin['email'];
        $_SESSION['admin_name']  = $admin['full_name'];
        $_SESSION['admin_role']  = $admin['role'];
        $_SESSION['is_admin']    = true;
        $_SESSION['_created']    = time();

        unset($admin['password']);

        return ['success' => true, 'admin' => $admin, 'message' => 'Admin login successful.'];
    }

    /**
     * Destroy the current session (logout).
     */
    public function logout(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();
    }

    // ========================================================================
    // AUTHORISATION CHECKS
    // ========================================================================

    /**
     * Check if a user is currently logged in.
     */
    public function isLoggedIn(): bool
    {
        return !empty($_SESSION['logged_in']) && !empty($_SESSION['user_id']);
    }

    /**
     * Check if an admin is currently logged in.
     */
    public function isAdmin(): bool
    {
        return !empty($_SESSION['is_admin']) && !empty($_SESSION['admin_id']);
    }

    /**
     * Check if the admin is a super_admin.
     */
    public function isSuperAdmin(): bool
    {
        return $this->isAdmin() && ($_SESSION['admin_role'] ?? '') === 'super_admin';
    }

    /**
     * Get the current logged-in user ID.
     */
    public function getUserId(): ?int
    {
        return $_SESSION['user_id'] ?? null;
    }

    /**
     * Get the current logged-in admin ID.
     */
    public function getAdminId(): ?int
    {
        return $_SESSION['admin_id'] ?? null;
    }

    /**
     * Get full user data for the current session user.
     */
    public function getCurrentUser(): ?array
    {
        if (!$this->isLoggedIn()) {
            return null;
        }

        $user = $this->db->selectOne(
            "SELECT user_id, first_name, last_name, email, phone, avatar, is_verified, created_at
             FROM users WHERE user_id = ?",
            [$_SESSION['user_id']]
        );

        return $user;
    }

    // ========================================================================
    // CSRF TOKEN
    // ========================================================================

    /**
     * Generate or return an existing CSRF token for the session.
     */
    public function getCsrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    /**
     * Validate a submitted CSRF token against the session token.
     */
    public function validateCsrfToken(string $token): bool
    {
        if (empty($_SESSION['csrf_token'])) {
            return false;
        }
        return hash_equals($_SESSION['csrf_token'], $token);
    }

    // ========================================================================
    // RATE LIMITING (session-based)
    // ========================================================================

    /**
     * Record a failed login attempt for an identifier.
     */
    private function recordFailedAttempt(string $identifier): void
    {
        $key = 'login_attempts_' . md5($identifier);
        if (!isset($_SESSION[$key])) {
            $_SESSION[$key] = ['count' => 0, 'first_at' => time()];
        }
        $_SESSION[$key]['count']++;
        $_SESSION[$key]['last_at'] = time();
    }

    /**
     * Check if an identifier is locked out due to too many attempts.
     */
    private function isLockedOut(string $identifier): bool
    {
        $key = 'login_attempts_' . md5($identifier);
        $maxAttempts = $this->config['max_login_attempts'] ?? 5;
        $lockoutDuration = $this->config['lockout_duration'] ?? 900;

        if (!isset($_SESSION[$key])) {
            return false;
        }

        $attempts = $_SESSION[$key];
        if ($attempts['count'] >= $maxAttempts) {
            if (time() - $attempts['last_at'] < $lockoutDuration) {
                return true;
            }
            // Lockout expired, reset
            unset($_SESSION[$key]);
        }

        return false;
    }

    /**
     * Get remaining lockout time in minutes.
     */
    private function getLockoutRemaining(string $identifier): int
    {
        $key = 'login_attempts_' . md5($identifier);
        $lockoutDuration = $this->config['lockout_duration'] ?? 900;

        if (!isset($_SESSION[$key])) {
            return 0;
        }

        $elapsed = time() - $_SESSION[$key]['last_at'];
        $remaining = $lockoutDuration - $elapsed;
        return max(1, (int) ceil($remaining / 60));
    }

    /**
     * Clear failed attempts after a successful login.
     */
    private function clearFailedAttempts(string $identifier): void
    {
        $key = 'login_attempts_' . md5($identifier);
        unset($_SESSION[$key]);
    }
}
