<?php
/**
 * TJ Grill — Application Configuration
 * 
 * Central configuration file for all application settings.
 * Loads environment variables from .env file if available.
 * 
 * @author TJ Grill Development Team
 * @version 1.0.0
 */

// Prevent direct access
if (!defined('APP_ROOT')) {
    define('APP_ROOT', dirname(__DIR__));
}

// Load .env file if it exists
$envFile = APP_ROOT . '/config/.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if (empty($line) || $line[0] === '#') {
            continue;
        }
        if (strpos($line, '=') !== false) {
            list($key, $value) = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value, " \t\n\r\0\x0B\"'");
            $_ENV[$key] = $value;
            putenv("$key=$value");
        }
    }
}

/**
 * Helper to retrieve environment variables with a default fallback.
 */
if (!function_exists('env')) {
    function env(string $key, $default = null)
    {
        $value = getenv($key);
        if ($value === false) {
            return $_ENV[$key] ?? $default;
        }
        // Cast common string booleans
        if ($value === 'true') return true;
        if ($value === 'false') return false;
        if ($value === 'null') return null;
        return $value;
    }
}

// ============================================================================
// APPLICATION SETTINGS
// ============================================================================

return [
    // --- App ---
    'app_name'    => env('APP_NAME', 'TJ Grill'),
    'app_env'     => env('APP_ENV', 'development'),
    'app_debug'   => env('APP_DEBUG', true),
    'app_url'     => env('APP_URL', 'http://localhost/TJGill(trialanderror) (2)/TJGill(trialanderror)'),
    'app_key'     => env('APP_KEY', 'tj-grill-secret-key-change-in-production'),

    // --- Database ---
    'db_host'     => env('DB_HOST', 'localhost'),
    'db_port'     => env('DB_PORT', '3306'),
    'db_name'     => env('DB_NAME', 'tjgrill_db'),
    'db_user'     => env('DB_USER', 'root'),
    'db_pass'     => env('DB_PASS', ''),
    'db_charset'  => 'utf8mb4',

    // --- Session ---
    'session_name'     => env('SESSION_NAME', 'TJGRILL_SESSION'),
    'session_lifetime' => env('SESSION_LIFETIME', 7200), // 2 hours
    'session_secure'   => env('SESSION_SECURE', false),

    // --- Security ---
    'bcrypt_cost'        => 12,
    'max_login_attempts' => 5,
    'lockout_duration'   => 900, // 15 minutes
    'csrf_token_name'    => 'csrf_token',

    // --- Upload ---
    'upload_max_size'  => 5 * 1024 * 1024, // 5MB
    'upload_dir'       => APP_ROOT . '/assets/images/uploads/',
    'allowed_types'    => ['image/jpeg', 'image/png', 'image/webp', 'image/gif'],

    // --- Logging ---
    'log_dir'   => APP_ROOT . '/logs/',
    'log_file'  => APP_ROOT . '/logs/error.log',
    'log_level' => env('LOG_LEVEL', 'debug'),

    // --- Mail (future) ---
    'mail_from_name'    => env('MAIL_FROM_NAME', 'TJ Grill'),
    'mail_from_address' => env('MAIL_FROM_ADDRESS', 'noreply@tjgrill.com'),

    // --- Pagination ---
    'per_page' => 20,
];
