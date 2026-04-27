<?php
/**
 * GET    /api/cart/get.php    — Get current user's cart
 * 
 * Returns the cart with items, quantities, and subtotal.
 * Supports both logged-in users (DB cart) and guests (session cart).
 */

define('APP_ROOT', dirname(dirname(__DIR__)));

require_once APP_ROOT . '/middleware/cors.php';
require_once APP_ROOT . '/classes/Response.php';
require_once APP_ROOT . '/classes/Auth.php';
require_once APP_ROOT . '/classes/Cart.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    Response::methodNotAllowed('GET');
}

$auth = new Auth();
$cart = new Cart();

if ($auth->isLoggedIn()) {
    $data = $cart->getCart($auth->getUserId());
} else {
    $data = $cart->getGuestCart();
}

Response::success($data);
