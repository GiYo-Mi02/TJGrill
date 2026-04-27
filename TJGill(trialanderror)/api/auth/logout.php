<?php
/**
 * POST /api/auth/logout.php
 * 
 * Destroy the current session and log out.
 */

define('APP_ROOT', dirname(dirname(__DIR__)));

require_once APP_ROOT . '/middleware/cors.php';
require_once APP_ROOT . '/classes/Response.php';
require_once APP_ROOT . '/classes/Auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Response::methodNotAllowed('POST');
}

$auth = new Auth();
$auth->logout();

Response::success(null, 'Logged out successfully.');
