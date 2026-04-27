<?php
/**
 * POST /api/auth/register.php
 * 
 * Register a new user account.
 * 
 * Body: { first_name, last_name, email, password, password_confirm, phone? }
 */

define('APP_ROOT', dirname(dirname(__DIR__)));

require_once APP_ROOT . '/middleware/cors.php';
require_once APP_ROOT . '/classes/Response.php';
require_once APP_ROOT . '/classes/Validator.php';
require_once APP_ROOT . '/classes/Auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Response::methodNotAllowed('POST');
}

$data = Validator::getJsonInput();
$v = new Validator($data);

$v->required('first_name')->maxLength('first_name', 100);
$v->required('last_name')->maxLength('last_name', 100);
$v->required('email')->email('email')->maxLength('email', 255);
$v->required('password')->minLength('password', 8, 'Password');
$v->required('password_confirm');
$v->matches('password_confirm', 'password', 'Password confirmation');

if (!empty($data['phone'])) {
    $v->phone('phone');
}

if ($v->fails()) {
    Response::validationError($v->errors());
}

$auth = new Auth();
$result = $auth->register([
    'first_name' => Validator::sanitise($v->get('first_name')),
    'last_name'  => Validator::sanitise($v->get('last_name')),
    'email'      => strtolower(trim($v->get('email'))),
    'password'   => $v->get('password'),
    'phone'      => $v->get('phone'),
]);

if (!$result['success']) {
    Response::error($result['message'], 409);
}

// Auto-login after registration
$loginResult = $auth->login(strtolower(trim($v->get('email'))), $v->get('password'));

Response::created([
    'user_id' => $result['user_id'],
    'user'    => $loginResult['user'] ?? null,
], $result['message']);
