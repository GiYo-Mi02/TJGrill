<?php
/**
 * GET  /api/auth/profile.php  — Get current user profile
 * PUT  /api/auth/profile.php  — Update current user profile
 * 
 * Body (PUT): { first_name?, last_name?, phone? }
 */

define('APP_ROOT', dirname(dirname(__DIR__)));

require_once APP_ROOT . '/middleware/cors.php';
require_once APP_ROOT . '/middleware/auth.php';
require_once APP_ROOT . '/classes/User.php';
require_once APP_ROOT . '/classes/Validator.php';

$method = $_SERVER['REQUEST_METHOD'];
$userId = $auth->getUserId();

if ($method === 'GET') {
    $user = new User();
    $profile = $user->findById($userId);

    if (!$profile) {
        Response::notFound('User not found.');
    }

    Response::success($profile);
}

if ($method === 'PUT') {
    $data = Validator::getJsonInput();
    $v = new Validator($data);

    if (isset($data['first_name'])) {
        $v->maxLength('first_name', 100);
    }
    if (isset($data['last_name'])) {
        $v->maxLength('last_name', 100);
    }
    if (!empty($data['phone'])) {
        $v->phone('phone');
    }

    if ($v->fails()) {
        Response::validationError($v->errors());
    }

    $user = new User();
    $updateData = [];
    foreach (['first_name', 'last_name', 'phone'] as $field) {
        if (isset($data[$field])) {
            $updateData[$field] = Validator::sanitise($v->get($field));
        }
    }

    if (empty($updateData)) {
        Response::error('No fields to update.', 400);
    }

    $user->updateProfile($userId, $updateData);
    $updated = $user->findById($userId);

    // Update session name
    if (isset($updateData['first_name']) || isset($updateData['last_name'])) {
        $_SESSION['user_name'] = ($updated['first_name'] ?? '') . ' ' . ($updated['last_name'] ?? '');
    }

    Response::success($updated, 'Profile updated successfully.');
}

Response::methodNotAllowed('GET, PUT');
