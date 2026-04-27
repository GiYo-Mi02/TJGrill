<?php
/**
 * TJ Grill — Admin Authorisation Middleware
 * 
 * Include this file at the top of any admin API endpoint.
 * Sends 401/403 if the request is not from a logged-in admin.
 * 
 * @author TJ Grill Development Team
 * @version 1.0.0
 */

if (!defined('APP_ROOT')) {
    define('APP_ROOT', dirname(dirname(__DIR__)));
}

require_once APP_ROOT . '/classes/Response.php';
require_once APP_ROOT . '/classes/Auth.php';

$auth = new Auth();

if (!$auth->isAdmin()) {
    Response::forbidden('Admin access required.');
}
