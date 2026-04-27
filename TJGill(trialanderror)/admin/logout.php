<?php
/**
 * TJ Grill Admin — Logout
 */
if (!defined('APP_ROOT')) {
    define('APP_ROOT', dirname(__DIR__));
}

require_once APP_ROOT . '/classes/Auth.php';

$auth = new Auth();
$auth->logout();

$config = require APP_ROOT . '/config/app.php';
header('Location: ' . rtrim($config['app_url'], '/') . '/admin/login.php');
exit;
