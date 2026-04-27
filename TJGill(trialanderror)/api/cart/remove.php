<?php
/**
 * DELETE /api/cart/remove.php
 * 
 * Remove an item from the cart.
 * 
 * Body: { item_id }
 */

define('APP_ROOT', dirname(dirname(__DIR__)));

require_once APP_ROOT . '/middleware/cors.php';
require_once APP_ROOT . '/classes/Response.php';
require_once APP_ROOT . '/classes/Validator.php';
require_once APP_ROOT . '/classes/Auth.php';
require_once APP_ROOT . '/classes/Cart.php';

if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    Response::methodNotAllowed('DELETE');
}

$data = Validator::getJsonInput();
$v = new Validator($data);

$v->required('item_id')->integer('item_id');

if ($v->fails()) {
    Response::validationError($v->errors());
}

$auth   = new Auth();
$cart   = new Cart();
$itemId = (int) $v->get('item_id');

if ($auth->isLoggedIn()) {
    $cart->removeItem($auth->getUserId(), $itemId);
    $cartData = $cart->getCart($auth->getUserId());
} else {
    if (isset($_SESSION['guest_cart'])) {
        $_SESSION['guest_cart'] = array_values(
            array_filter($_SESSION['guest_cart'], fn($item) => $item['item_id'] != $itemId)
        );
    }
    $cartData = $cart->getGuestCart();
}

Response::success($cartData, 'Item removed from cart.');
