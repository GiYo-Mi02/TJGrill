<?php
/**
 * POST /api/auth/login.php
 * 
 * Authenticate a user or admin by email and password.
 * 
 * Body: { email, password, type? }  (type = 'admin' for admin login)
 */

define('APP_ROOT', dirname(dirname(__DIR__)));

require_once APP_ROOT . '/middleware/cors.php';
require_once APP_ROOT . '/classes/Response.php';
require_once APP_ROOT . '/classes/Validator.php';
require_once APP_ROOT . '/classes/Auth.php';
require_once APP_ROOT . '/classes/Cart.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Response::methodNotAllowed('POST');
}

$data = Validator::getJsonInput();
$v = new Validator($data);

$v->required('email')->email('email');
$v->required('password');

if ($v->fails()) {
    Response::validationError($v->errors());
}

$auth  = new Auth();
$email = strtolower(trim($v->get('email')));
$pass  = $v->get('password');
$type  = $v->get('type') ?? 'user';

if ($type === 'admin') {
    $result = $auth->adminLogin($email, $pass);
    if (!$result['success']) {
        Response::error($result['message'], 401);
    }
    Response::success($result['admin'], $result['message']);
}

// Regular user login
$result = $auth->login($email, $pass);

if (!$result['success']) {
    Response::error($result['message'], 401);
}

// Migrate guest cart to database on login
$cart = new Cart();
$cart->migrateGuestCart($result['user']['user_id']);

Response::success([
    'user'       => $result['user'],
    'csrf_token' => $auth->getCsrfToken(),
], $result['message']);
