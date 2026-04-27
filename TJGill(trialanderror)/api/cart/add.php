<?php
/**
 * POST /api/cart/add.php
 * 
 * Add an item to the cart.
 * 
 * Body: { item_id, quantity? }
 */

define('APP_ROOT', dirname(dirname(__DIR__)));

require_once APP_ROOT . '/middleware/cors.php';
require_once APP_ROOT . '/classes/Response.php';
require_once APP_ROOT . '/classes/Validator.php';
require_once APP_ROOT . '/classes/Auth.php';
require_once APP_ROOT . '/classes/Cart.php';
require_once APP_ROOT . '/classes/MenuItem.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Response::methodNotAllowed('POST');
}

$data = Validator::getJsonInput();
$v = new Validator($data);

$v->required('item_id')->integer('item_id');

if ($v->fails()) {
    Response::validationError($v->errors());
}

$itemId = (int) $v->get('item_id');
$qty    = max(1, (int) ($v->get('quantity') ?? 1));
$auth   = new Auth();
$cart   = new Cart();

if ($auth->isLoggedIn()) {
    $success = $cart->addItem($auth->getUserId(), $itemId, $qty);
    if (!$success) {
        Response::error('Item not found or unavailable.', 404);
    }
    $cartData = $cart->getCart($auth->getUserId());
} else {
    // Guest: look up item details, add to session
    $menu = new MenuItem();
    $item = $menu->getItemById($itemId);
    if (!$item || !$item['is_available']) {
        Response::error('Item not found or unavailable.', 404);
    }
    $cart->addGuestItem($item, $qty);
    $cartData = $cart->getGuestCart();
}

Response::success($cartData, 'Item added to cart.');
