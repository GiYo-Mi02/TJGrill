<?php
/**
 * TJ Grill — Database Connection Configuration
 * 
 * Returns a configured PDO instance using settings from config/app.php.
 * Uses singleton pattern to maintain a single database connection.
 * 
 * @author TJ Grill Development Team
 * @version 1.0.0
 */

if (!defined('APP_ROOT')) {
    define('APP_ROOT', dirname(__DIR__));
}

$config = require APP_ROOT . '/config/app.php';

/**
 * Get or create a PDO database connection (singleton).
 *
 * @return PDO The database connection instance
 * @throws RuntimeException If connection fails
 */
function getDbConnection(): PDO
{
    static $pdo = null;

    if ($pdo !== null) {
        return $pdo;
    }

    $config = require APP_ROOT . '/config/app.php';

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        $config['db_host'],
        $config['db_port'],
        $config['db_name'],
        $config['db_charset']
    );

    $options = [
        // Throw exceptions on errors for clean error handling
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,

        // Return associative arrays by default
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,

        // Use real prepared statements (not emulated) for security
        PDO::ATTR_EMULATE_PREPARES   => false,

        // Enforce utf8mb4 character set on the connection
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",

        // Persistent connections for performance in Apache/XAMPP
        PDO::ATTR_PERSISTENT         => true,

        // Set connection timeout to 10 seconds
        PDO::ATTR_TIMEOUT            => 10,
    ];

    try {
        $pdo = new PDO($dsn, $config['db_user'], $config['db_pass'], $options);
        return $pdo;
    } catch (PDOException $e) {
        // Log the error but never expose details to the user
        $logDir = APP_ROOT . '/logs';
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
        error_log(
            date('[Y-m-d H:i:s]') . " DB Connection Error: " . $e->getMessage() . PHP_EOL,
            3,
            $logDir . '/error.log'
        );

        if ($config['app_debug']) {
            throw new RuntimeException('Database connection failed: ' . $e->getMessage());
        }

        throw new RuntimeException('Database connection failed. Please try again later.');
    }
}
