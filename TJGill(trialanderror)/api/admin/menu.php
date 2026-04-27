<?php
/**
 * GET|POST|PUT|DELETE /api/admin/menu.php
 * 
 * Admin menu management (CRUD for menu items).
 *   GET    → List all items (including unavailable)
 *   POST   → Create a new menu item
 *   PUT    → Update an existing item
 *   DELETE → Soft-delete / mark unavailable
 * 
 * GET query params: ?category_id=1&include_unavailable=1
 * PUT/DELETE body: { item_id, ... }
 */

define('APP_ROOT', dirname(dirname(__DIR__)));

require_once APP_ROOT . '/middleware/cors.php';
require_once APP_ROOT . '/middleware/admin.php';
require_once APP_ROOT . '/classes/MenuItem.php';
require_once APP_ROOT . '/classes/Validator.php';

$menuItem = new MenuItem();

switch ($_SERVER['REQUEST_METHOD']) {

    // ── LIST ALL ITEMS ───────────────────────────────────────────
    case 'GET':
        $categoryId = isset($_GET['category_id']) ? (int) $_GET['category_id'] : null;
        $items = $menuItem->getAllItemsAdmin($categoryId);
        Response::success($items);
        break;

    // ── CREATE ITEM ──────────────────────────────────────────────
    case 'POST':
        $data = Validator::getJsonInput();

        $v = new Validator($data);
        $v->required('category_id')->integer('category_id');
        $v->required('name')->minLength('name', 2)->maxLength('name', 200);
        $v->required('price')->numeric('price')->min('price', 0);
        $v->maxLength('description', 1000);
        $v->maxLength('image', 500);

        if ($v->fails()) {
            Response::validationError($v->errors());
        }

        $clean = $v->only(['category_id', 'name', 'slug', 'description', 'price', 'image']);

        // Auto-generate slug from name if not provided
        $slug = !empty($clean['slug'])
            ? $clean['slug']
            : strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $clean['name']), '-'));

        $itemId = $menuItem->createItem([
            'category_id' => (int) $clean['category_id'],
            'name'        => Validator::sanitise($clean['name']),
            'slug'        => $slug,
            'description' => Validator::sanitise($clean['description'] ?? ''),
            'price'       => (float) $clean['price'],
            'image'       => Validator::sanitise($clean['image'] ?? ''),
            'is_available' => 1,
            'is_featured'  => (int) ($data['is_featured'] ?? 0),
        ]);

        if (!$itemId) {
            Response::serverError('Failed to create menu item');
        }

        Response::created(['item_id' => $itemId], 'Menu item created');
        break;

    // ── UPDATE ITEM ──────────────────────────────────────────────
    case 'PUT':
        $data = Validator::getJsonInput();

        $itemId = (int) ($data['item_id'] ?? 0);
        if ($itemId <= 0) {
            Response::error('Item ID is required', 400);
        }

        // Build allowed fields
        $allowed = ['name', 'slug', 'description', 'price', 'image', 'is_available', 'is_featured', 'category_id'];
        $updates = [];
        foreach ($allowed as $field) {
            if (isset($data[$field])) {
                $updates[$field] = $data[$field];
            }
        }

        if (empty($updates)) {
            Response::error('No fields to update', 400);
        }

        // Sanitise text fields
        foreach (['name', 'slug', 'description', 'image'] as $textField) {
            if (isset($updates[$textField])) {
                $updates[$textField] = Validator::sanitise($updates[$textField]);
            }
        }

        $result = $menuItem->updateItem($itemId, $updates);

        if ($result) {
            Response::success(null, 'Menu item updated');
        } else {
            Response::error('Failed to update menu item', 500);
        }
        break;

    // ── DELETE / TOGGLE AVAILABILITY ─────────────────────────────
    case 'DELETE':
        $data = Validator::getJsonInput();

        $itemId = (int) ($data['item_id'] ?? 0);
        if ($itemId <= 0) {
            Response::error('Item ID is required', 400);
        }

        // Soft delete: toggles is_available to 0
        $result = $menuItem->deleteItem($itemId);

        if ($result) {
            Response::success(null, 'Menu item removed');
        } else {
            Response::error('Failed to delete menu item', 500);
        }
        break;

    default:
        Response::methodNotAllowed('GET, POST, PUT, DELETE');
}
