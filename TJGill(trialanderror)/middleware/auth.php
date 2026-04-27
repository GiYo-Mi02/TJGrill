<?php
/**
 * TJ Grill — Authentication Middleware
 * 
 * Include this file at the top of any API endpoint that requires
 * a logged-in user. Sends 401 if no valid session exists.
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

if (!$auth->isLoggedIn()) {
    Response::unauthorized('Please log in to access this resource.');
}
