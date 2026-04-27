<?php
/**
 * TJ Grill — Menu Item Operations
 * 
 * Handles fetching categories and menu items from the database.
 * Replaces the hardcoded HTML menu cards with dynamic queries.
 * 
 * @author TJ Grill Development Team
 * @version 1.0.0
 */

if (!defined('APP_ROOT')) {
    define('APP_ROOT', dirname(__DIR__));
}

require_once APP_ROOT . '/database/Database.php';

class MenuItem
{
    private Database $db;

    public function __construct(?Database $db = null)
    {
        $this->db = $db ?? new Database();
    }

    // ========================================================================
    // CATEGORIES
    // ========================================================================

    /**
     * Get all active categories ordered by sort_order.
     */
    public function getActiveCategories(): array
    {
        return $this->db->selectAll(
            "SELECT category_id, name, slug, description, sort_order
             FROM categories
             WHERE is_active = 1
             ORDER BY sort_order ASC"
        );
    }

    /**
     * Get a single category by slug.
     */
    public function getCategoryBySlug(string $slug): ?array
    {
        return $this->db->selectOne(
            "SELECT * FROM categories WHERE slug = ? AND is_active = 1",
            [$slug]
        );
    }

    // ========================================================================
    // MENU ITEMS
    // ========================================================================

    /**
     * Get all available items in a category by slug.
     */
    public function getItemsByCategory(string $slug): array
    {
        return $this->db->selectAll(
            "SELECT mi.item_id, mi.name, mi.slug, mi.short_description, mi.full_description,
                    mi.price, mi.price_unit, mi.image_url, mi.thumbnail_url,
                    mi.is_featured, mi.sort_order, c.name AS category_name, c.slug AS category_slug
             FROM menu_items mi
             JOIN categories c ON mi.category_id = c.category_id
             WHERE c.slug = ? AND mi.is_available = 1 AND c.is_active = 1
             ORDER BY mi.sort_order ASC",
            [$slug]
        );
    }

    /**
     * Get all available menu items grouped by category.
     */
    public function getAllAvailableItems(): array
    {
        $items = $this->db->selectAll(
            "SELECT mi.item_id, mi.name, mi.slug, mi.short_description, mi.full_description,
                    mi.price, mi.price_unit, mi.image_url, mi.thumbnail_url,
                    mi.is_featured, mi.sort_order, c.name AS category_name, c.slug AS category_slug
             FROM menu_items mi
             JOIN categories c ON mi.category_id = c.category_id
             WHERE mi.is_available = 1 AND c.is_active = 1
             ORDER BY c.sort_order ASC, mi.sort_order ASC"
        );

        // Group by category slug
        $grouped = [];
        foreach ($items as $item) {
            $grouped[$item['category_slug']][] = $item;
        }
        return $grouped;
    }

    /**
     * Get featured menu items (for homepage display).
     */
    public function getFeaturedItems(): array
    {
        return $this->db->selectAll(
            "SELECT mi.item_id, mi.name, mi.slug, mi.short_description,
                    mi.price, mi.price_unit, mi.image_url, mi.thumbnail_url,
                    c.name AS category_name, c.slug AS category_slug
             FROM menu_items mi
             JOIN categories c ON mi.category_id = c.category_id
             WHERE mi.is_featured = 1 AND mi.is_available = 1 AND c.is_active = 1
             ORDER BY mi.sort_order ASC"
        );
    }

    /**
     * Get a single item by its ID.
     */
    public function getItemById(int $itemId): ?array
    {
        return $this->db->selectOne(
            "SELECT mi.*, c.name AS category_name, c.slug AS category_slug
             FROM menu_items mi
             JOIN categories c ON mi.category_id = c.category_id
             WHERE mi.item_id = ?",
            [$itemId]
        );
    }

    /**
     * Get a single item by its slug.
     */
    public function getItemBySlug(string $slug): ?array
    {
        return $this->db->selectOne(
            "SELECT mi.*, c.name AS category_name, c.slug AS category_slug
             FROM menu_items mi
             JOIN categories c ON mi.category_id = c.category_id
             WHERE mi.slug = ?",
            [$slug]
        );
    }

    // ========================================================================
    // ADMIN OPERATIONS
    // ========================================================================

    /**
     * Get all items (including unavailable) for admin management.
     */
    public function getAllItemsAdmin(): array
    {
        return $this->db->selectAll(
            "SELECT mi.*, c.name AS category_name, c.slug AS category_slug
             FROM menu_items mi
             JOIN categories c ON mi.category_id = c.category_id
             ORDER BY c.sort_order ASC, mi.sort_order ASC"
        );
    }

    /**
     * Create a new menu item.
     *
     * @param array $data Item data
     * @return int|false   New item ID or false
     */
    public function createItem(array $data)
    {
        return $this->db->insert(
            "INSERT INTO menu_items (category_id, name, slug, short_description, full_description,
                                     price, price_unit, image_url, thumbnail_url, is_available, is_featured, sort_order)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [
                $data['category_id'],
                $data['name'],
                $data['slug'],
                $data['short_description'] ?? null,
                $data['full_description'] ?? null,
                $data['price'],
                $data['price_unit'] ?? null,
                $data['image_url'] ?? null,
                $data['thumbnail_url'] ?? null,
                $data['is_available'] ?? 1,
                $data['is_featured'] ?? 0,
                $data['sort_order'] ?? 0,
            ]
        );
    }

    /**
     * Update an existing menu item.
     */
    public function updateItem(int $itemId, array $data): bool
    {
        $allowed = [
            'category_id', 'name', 'slug', 'short_description', 'full_description',
            'price', 'price_unit', 'image_url', 'thumbnail_url',
            'is_available', 'is_featured', 'sort_order',
        ];
        $updateData = array_intersect_key($data, array_flip($allowed));

        if (empty($updateData)) {
            return false;
        }

        return $this->db->updateRow('menu_items', $updateData, 'item_id = ?', [$itemId]) > 0;
    }

    /**
     * Delete a menu item.
     */
    public function deleteItem(int $itemId): bool
    {
        return $this->db->delete("DELETE FROM menu_items WHERE item_id = ?", [$itemId]) > 0;
    }

    /**
     * Toggle item availability.
     */
    public function toggleAvailability(int $itemId, bool $available): bool
    {
        return $this->db->update(
            "UPDATE menu_items SET is_available = ? WHERE item_id = ?",
            [$available ? 1 : 0, $itemId]
        ) > 0;
    }
}
