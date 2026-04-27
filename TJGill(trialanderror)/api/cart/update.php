<?php
/**
 * PUT /api/cart/update.php
 * 
 * Update the quantity of a cart item.
 * 
 * Body: { item_id, quantity }
 */

define('APP_ROOT', dirname(dirname(__DIR__)));

require_once APP_ROOT . '/middleware/cors.php';
require_once APP_ROOT . '/classes/Response.php';
require_once APP_ROOT . '/classes/Validator.php';
require_once APP_ROOT . '/classes/Auth.php';
require_once APP_ROOT . '/classes/Cart.php';

if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
    Response::methodNotAllowed('PUT');
}

$data = Validator::getJsonInput();
$v = new Validator($data);

$v->required('item_id')->integer('item_id');
$v->required('quantity')->integer('quantity')->min('quantity', 0);

if ($v->fails()) {
    Response::validationError($v->errors());
}

$auth   = new Auth();
$cart   = new Cart();
$itemId = (int) $v->get('item_id');
$qty    = (int) $v->get('quantity');

if ($auth->isLoggedIn()) {
    $cart->updateItemQuantity($auth->getUserId(), $itemId, $qty);
    $cartData = $cart->getCart($auth->getUserId());
} else {
    // Guest session cart update
    if (isset($_SESSION['guest_cart'])) {
        foreach ($_SESSION['guest_cart'] as $i => &$item) {
            if ($item['item_id'] == $itemId) {
                if ($qty <= 0) {
                    array_splice($_SESSION['guest_cart'], $i, 1);
                } else {
                    $item['quantity'] = $qty;
                }
                break;
            }
        }
        unset($item);
    }
    $cartData = $cart->getGuestCart();
}

Response::success($cartData, 'Cart updated.');
