<?php
/**
 * TJ Grill — Shopping Cart Logic
 * 
 * Server-side cart management that replaces the localStorage approach.
 * For logged-in users carts are persisted to the database.
 * Guest carts fall back to session storage.
 * 
 * @author TJ Grill Development Team
 * @version 1.0.0
 */

if (!defined('APP_ROOT')) {
    define('APP_ROOT', dirname(__DIR__));
}

require_once APP_ROOT . '/database/Database.php';

class Cart
{
    private Database $db;

    public function __construct(?Database $db = null)
    {
        $this->db = $db ?? new Database();
    }

    // ========================================================================
    // CART RETRIEVAL
    // ========================================================================

    /**
     * Get a user's cart with all items and menu details.
     *
     * @param int $userId Logged-in user ID
     * @return array      Cart data with items array and totals
     */
    public function getCart(int $userId): array
    {
        // Ensure the user has a cart row
        $cart = $this->getOrCreateCart($userId);

        $items = $this->db->selectAll(
            "SELECT ci.cart_item_id, ci.item_id, ci.quantity,
                    mi.name, mi.price, mi.price_unit, mi.image_url, mi.thumbnail_url,
                    mi.is_available
             FROM cart_items ci
             JOIN menu_items mi ON ci.item_id = mi.item_id
             WHERE ci.cart_id = ?
             ORDER BY ci.created_at ASC",
            [$cart['cart_id']]
        );

        $subtotal = 0;
        foreach ($items as &$item) {
            $item['line_total'] = round($item['price'] * $item['quantity'], 2);
            $subtotal += $item['line_total'];
        }
        unset($item);

        return [
            'cart_id'   => $cart['cart_id'],
            'items'     => $items,
            'subtotal'  => round($subtotal, 2),
            'count'     => array_sum(array_column($items, 'quantity')),
        ];
    }

    // ========================================================================
    // CART OPERATIONS
    // ========================================================================

    /**
     * Add an item to the user's cart (or increment quantity).
     *
     * @param int $userId User ID
     * @param int $itemId Menu item ID
     * @param int $qty    Quantity to add (default 1)
     * @return bool       Success
     */
    public function addItem(int $userId, int $itemId, int $qty = 1): bool
    {
        $cart = $this->getOrCreateCart($userId);

        // Verify the menu item exists and is available
        $menuItem = $this->db->selectOne(
            "SELECT item_id FROM menu_items WHERE item_id = ? AND is_available = 1",
            [$itemId]
        );

        if (!$menuItem) {
            return false;
        }

        // Use ON DUPLICATE KEY UPDATE to handle existing items
        return $this->db->execute(
            "INSERT INTO cart_items (cart_id, item_id, quantity)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE quantity = quantity + VALUES(quantity)",
            [$cart['cart_id'], $itemId, $qty]
        );
    }

    /**
     * Update the quantity of a specific cart item.
     *
     * @param int $userId User ID
     * @param int $itemId Menu item ID
     * @param int $qty    New absolute quantity
     * @return bool       Success
     */
    public function updateItemQuantity(int $userId, int $itemId, int $qty): bool
    {
        if ($qty <= 0) {
            return $this->removeItem($userId, $itemId);
        }

        $cart = $this->getOrCreateCart($userId);

        return $this->db->update(
            "UPDATE cart_items SET quantity = ? WHERE cart_id = ? AND item_id = ?",
            [$qty, $cart['cart_id'], $itemId]
        ) > 0;
    }

    /**
     * Remove an item from the cart entirely.
     *
     * @param int $userId User ID
     * @param int $itemId Menu item ID
     * @return bool       Success
     */
    public function removeItem(int $userId, int $itemId): bool
    {
        $cart = $this->getOrCreateCart($userId);

        return $this->db->delete(
            "DELETE FROM cart_items WHERE cart_id = ? AND item_id = ?",
            [$cart['cart_id'], $itemId]
        ) > 0;
    }

    /**
     * Clear all items from the user's cart.
     *
     * @param int $userId User ID
     * @return bool       Success
     */
    public function clearCart(int $userId): bool
    {
        $cart = $this->getOrCreateCart($userId);

        $this->db->delete(
            "DELETE FROM cart_items WHERE cart_id = ?",
            [$cart['cart_id']]
        );
        return true;
    }

    // ========================================================================
    // GUEST CART (session-based)
    // ========================================================================

    /**
     * Get the guest cart from session.
     */
    public function getGuestCart(): array
    {
        $items = $_SESSION['guest_cart'] ?? [];
        $subtotal = 0;
        $count = 0;

        foreach ($items as &$item) {
            $item['line_total'] = round($item['price'] * $item['quantity'], 2);
            $subtotal += $item['line_total'];
            $count += $item['quantity'];
        }
        unset($item);

        return [
            'cart_id'  => null,
            'items'    => $items,
            'subtotal' => round($subtotal, 2),
            'count'    => $count,
        ];
    }

    /**
     * Add an item to the guest session cart.
     */
    public function addGuestItem(array $itemData, int $qty = 1): bool
    {
        if (!isset($_SESSION['guest_cart'])) {
            $_SESSION['guest_cart'] = [];
        }

        $itemId = $itemData['item_id'];
        foreach ($_SESSION['guest_cart'] as &$item) {
            if ($item['item_id'] == $itemId) {
                $item['quantity'] += $qty;
                return true;
            }
        }
        unset($item);

        $_SESSION['guest_cart'][] = [
            'item_id'       => $itemId,
            'name'          => $itemData['name'],
            'price'         => $itemData['price'],
            'price_unit'    => $itemData['price_unit'] ?? null,
            'image_url'     => $itemData['image_url'] ?? null,
            'thumbnail_url' => $itemData['thumbnail_url'] ?? null,
            'quantity'      => $qty,
            'is_available'  => 1,
        ];

        return true;
    }

    /**
     * Migrate guest session cart to a logged-in user's database cart.
     */
    public function migrateGuestCart(int $userId): void
    {
        $guestItems = $_SESSION['guest_cart'] ?? [];

        foreach ($guestItems as $item) {
            $this->addItem($userId, $item['item_id'], $item['quantity']);
        }

        unset($_SESSION['guest_cart']);
    }

    // ========================================================================
    // INTERNAL
    // ========================================================================

    /**
     * Get the cart row for a user, creating one if it doesn't exist.
     */
    private function getOrCreateCart(int $userId): array
    {
        $cart = $this->db->selectOne(
            "SELECT cart_id, user_id FROM cart WHERE user_id = ?",
            [$userId]
        );

        if (!$cart) {
            $cartId = $this->db->insert(
                "INSERT INTO cart (user_id) VALUES (?)",
                [$userId]
            );
            $cart = ['cart_id' => $cartId, 'user_id' => $userId];
        }

        return $cart;
    }
}
