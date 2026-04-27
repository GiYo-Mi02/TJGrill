<?php
/**
 * DELETE /api/cart/clear.php
 * 
 * Empty the entire cart.
 */

define('APP_ROOT', dirname(dirname(__DIR__)));

require_once APP_ROOT . '/middleware/cors.php';
require_once APP_ROOT . '/classes/Response.php';
require_once APP_ROOT . '/classes/Auth.php';
require_once APP_ROOT . '/classes/Cart.php';

if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    Response::methodNotAllowed('DELETE');
}

$auth = new Auth();
$cart = new Cart();

if ($auth->isLoggedIn()) {
    $cart->clearCart($auth->getUserId());
} else {
    $_SESSION['guest_cart'] = [];
}

Response::success(null, 'Cart cleared.');
