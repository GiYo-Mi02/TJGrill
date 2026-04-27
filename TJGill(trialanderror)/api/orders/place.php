<?php
/**
 * POST /api/orders/place.php
 * 
 * Process checkout and create a new order.
 * Works for both logged-in users and guests.
 * 
 * Body: {
 *   first_name, last_name, email, phone,
 *   street_address, barangay, city, landmark?,
 *   delivery_date, delivery_time,
 *   payment_method, special_instructions?,
 *   items? (for guest checkout: array of {item_id, name, price, quantity, image_url})
 * }
 */

define('APP_ROOT', dirname(dirname(__DIR__)));

require_once APP_ROOT . '/middleware/cors.php';
require_once APP_ROOT . '/classes/Response.php';
require_once APP_ROOT . '/classes/Validator.php';
require_once APP_ROOT . '/classes/Auth.php';
require_once APP_ROOT . '/classes/Cart.php';
require_once APP_ROOT . '/classes/Order.php';
require_once APP_ROOT . '/classes/Mailer.php';
require_once APP_ROOT . '/database/Database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Response::methodNotAllowed('POST');
}

$data = Validator::getJsonInput();
$v = new Validator($data);

// Validate delivery information
$v->required('first_name')->maxLength('first_name', 100);
$v->required('last_name')->maxLength('last_name', 100);
$v->required('email')->email('email');
$v->required('phone');
$v->required('street_address')->maxLength('street_address', 500);
$v->required('barangay')->maxLength('barangay', 200);
$v->required('city')->maxLength('city', 200);

// Validate scheduling
$v->required('delivery_date')->date('delivery_date')->futureDate('delivery_date');
$v->required('delivery_time');

// Validate payment
$v->in('payment_method', ['cod', 'gcash', 'bank'], 'Payment method');

if ($v->fails()) {
    Response::validationError($v->errors());
}

$auth = new Auth();
$userId = $auth->isLoggedIn() ? $auth->getUserId() : null;

// Get cart items
$cartItems = [];

if ($userId) {
    $cart = new Cart();
    $cartData = $cart->getCart($userId);
    $cartItems = $cartData['items'];
} elseif (!empty($data['items'])) {
    // Guest checkout: items sent in the request body
    $cartItems = $data['items'];
} else {
    // Guest checkout: items from session
    $cartItems = $_SESSION['guest_cart'] ?? [];
}

if (empty($cartItems)) {
    Response::error('Your cart is empty. Please add items before placing an order.');
}

// Fetch delivery fee from store settings
$db = new Database();
$deliveryFee = $db->selectValue(
    "SELECT setting_value FROM store_settings WHERE setting_key = 'delivery_fee'"
);
$deliveryFee = $deliveryFee ? (float) $deliveryFee : 50.00;

// Build order data
$orderData = [
    'first_name'           => Validator::sanitise($v->get('first_name')),
    'last_name'            => Validator::sanitise($v->get('last_name')),
    'email'                => strtolower(trim($v->get('email'))),
    'phone'                => Validator::sanitise($v->get('phone')),
    'street_address'       => Validator::sanitise($v->get('street_address')),
    'barangay'             => Validator::sanitise($v->get('barangay')),
    'city'                 => Validator::sanitise($v->get('city')),
    'landmark'             => $v->get('landmark') ? Validator::sanitise($v->get('landmark')) : null,
    'delivery_date'        => $v->get('delivery_date'),
    'delivery_time'        => $v->get('delivery_time'),
    'payment_method'       => $v->get('payment_method') ?? 'cod',
    'special_instructions' => $v->get('special_instructions') ? Validator::sanitise($v->get('special_instructions')) : null,
    'delivery_fee'         => $deliveryFee,
];

$order = new Order();
$result = $order->placeOrder($orderData, $cartItems, $userId);

if (!$result['success']) {
    Response::serverError($result['message']);
}

// Clear the cart after successful order
if ($userId) {
    $cart = new Cart();
    $cart->clearCart($userId);
} else {
    $_SESSION['guest_cart'] = [];
}

// Send confirmation email
try {
    $mailer = new Mailer();
    $emailData = array_merge($result['order'], $orderData);
    $emailData['items'] = $cartItems;
    $mailer->sendOrderConfirmation($emailData);
} catch (\Throwable $e) {
    // Email failure should not break the order
}

Response::created($result['order'], $result['message']);
