<?php
/**
 * POST /api/auth/change-password.php
 * 
 * Change the current user's password.
 * Body: { current_password, new_password }
 */
define('APP_ROOT', dirname(dirname(__DIR__)));

require_once APP_ROOT . '/middleware/cors.php';
require_once APP_ROOT . '/middleware/auth.php';
require_once APP_ROOT . '/classes/User.php';
require_once APP_ROOT . '/classes/Validator.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Response::methodNotAllowed('POST');
}

$data = Validator::getJsonInput();
$v = new Validator($data);
$v->required('current_password', 'Current password');
$v->required('new_password', 'New password')->minLength('new_password', 8, 'New password');

if ($v->fails()) {
    Response::validationError($v->errors());
}

$user = new User();
$result = $user->changePassword(
    $auth->getUserId(),
    $v->get('current_password'),
    $v->get('new_password')
);

if ($result['success']) {
    Response::success(null, $result['message']);
} else {
    Response::error($result['message'], 400);
}
