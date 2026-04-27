<?php
/**
 * TJ Grill — Order Processing & Validation
 * 
 * Handles order placement, history retrieval, status management,
 * and order number generation. Uses database transactions to
 * ensure atomic order creation.
 * 
 * @author TJ Grill Development Team
 * @version 1.0.0
 */

if (!defined('APP_ROOT')) {
    define('APP_ROOT', dirname(__DIR__));
}

require_once APP_ROOT . '/database/Database.php';

class Order
{
    private Database $db;

    public function __construct(?Database $db = null)
    {
        $this->db = $db ?? new Database();
    }

    // ========================================================================
    // ORDER PLACEMENT
    // ========================================================================

    /**
     * Place a new order inside a transaction.
     *
     * @param array $orderData  Delivery & payment info
     * @param array $cartItems  Array of cart items with item_id, name, price, quantity, image_url
     * @param int|null $userId  Logged-in user ID or null for guest
     * @return array            ['success' => bool, 'order' => array|null, 'message' => string]
     */
    public function placeOrder(array $orderData, array $cartItems, ?int $userId = null): array
    {
        if (empty($cartItems)) {
            return ['success' => false, 'order' => null, 'message' => 'Cart is empty.'];
        }

        try {
            return $this->db->transaction(function (Database $db) use ($orderData, $cartItems, $userId) {

                // Calculate financial totals
                $subtotal = 0;
                foreach ($cartItems as $item) {
                    $subtotal += round($item['price'] * $item['quantity'], 2);
                }

                $deliveryFee = $orderData['delivery_fee'] ?? 50.00;
                $totalAmount = round($subtotal + $deliveryFee, 2);
                $orderNumber = $this->generateOrderNumber();

                // Insert the order
                $orderId = $db->insert(
                    "INSERT INTO orders
                     (user_id, order_number, first_name, last_name, email, phone,
                      street_address, barangay, city, landmark,
                      delivery_date, delivery_time,
                      subtotal, delivery_fee, total_amount,
                      payment_method, special_instructions)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                    [
                        $userId,
                        $orderNumber,
                        $orderData['first_name'],
                        $orderData['last_name'],
                        $orderData['email'],
                        $orderData['phone'],
                        $orderData['street_address'],
                        $orderData['barangay'],
                        $orderData['city'],
                        $orderData['landmark'] ?? null,
                        $orderData['delivery_date'],
                        $orderData['delivery_time'],
                        $subtotal,
                        $deliveryFee,
                        $totalAmount,
                        $orderData['payment_method'] ?? 'cod',
                        $orderData['special_instructions'] ?? null,
                    ]
                );

                if ($orderId === false) {
                    throw new \RuntimeException('Failed to create order.');
                }

                // Insert order items as snapshots
                foreach ($cartItems as $item) {
                    $lineTotal = round($item['price'] * $item['quantity'], 2);
                    $db->insert(
                        "INSERT INTO order_items
                         (order_id, item_id, item_name, unit_price, quantity, line_total, image_url)
                         VALUES (?, ?, ?, ?, ?, ?, ?)",
                        [
                            $orderId,
                            $item['item_id'] ?? null,
                            $item['name'] ?? $item['item_name'] ?? 'Unknown Item',
                            $item['price'] ?? $item['unit_price'] ?? 0,
                            $item['quantity'],
                            $lineTotal,
                            $item['image_url'] ?? $item['thumbnail_url'] ?? $item['image'] ?? null,
                        ]
                    );
                }

                $order = [
                    'order_id'     => $orderId,
                    'order_number' => $orderNumber,
                    'subtotal'     => $subtotal,
                    'delivery_fee' => $deliveryFee,
                    'total_amount' => $totalAmount,
                ];

                return ['success' => true, 'order' => $order, 'message' => 'Order placed successfully!'];
            });
        } catch (\Throwable $e) {
            $this->logError($e);
            return ['success' => false, 'order' => null, 'message' => 'Failed to place order. Please try again.'];
        }
    }

    // ========================================================================
    // ORDER RETRIEVAL
    // ========================================================================

    /**
     * Get a user's order history (most recent first).
     */
    public function getUserOrders(int $userId, int $limit = 20, int $offset = 0): array
    {
        return $this->db->selectAll(
            "SELECT order_id, order_number, total_amount, order_status, payment_status,
                    delivery_date, delivery_time, created_at
             FROM orders
             WHERE user_id = ?
             ORDER BY created_at DESC
             LIMIT ? OFFSET ?",
            [$userId, $limit, $offset]
        );
    }

    /**
     * Get full order details including items.
     */
    public function getOrderDetails(int $orderId, ?int $userId = null): ?array
    {
        $params = [$orderId];
        $userClause = '';

        if ($userId !== null) {
            $userClause = ' AND user_id = ?';
            $params[] = $userId;
        }

        $order = $this->db->selectOne(
            "SELECT * FROM orders WHERE order_id = ?{$userClause}",
            $params
        );

        if (!$order) {
            return null;
        }

        $order['items'] = $this->db->selectAll(
            "SELECT * FROM order_items WHERE order_id = ? ORDER BY order_item_id ASC",
            [$orderId]
        );

        return $order;
    }

    /**
     * Track an order by its order number (public, no auth required).
     */
    public function trackOrder(string $orderNumber): ?array
    {
        $order = $this->db->selectOne(
            "SELECT order_id, order_number, first_name, order_status, payment_status,
                    delivery_date, delivery_time, total_amount, created_at
             FROM orders WHERE order_number = ?",
            [$orderNumber]
        );

        if (!$order) {
            return null;
        }

        $order['items'] = $this->db->selectAll(
            "SELECT item_name, quantity, unit_price, line_total, image_url
             FROM order_items WHERE order_id = ?",
            [$order['order_id']]
        );

        return $order;
    }

    // ========================================================================
    // ADMIN OPERATIONS
    // ========================================================================

    /**
     * Get all orders with optional filters for the admin dashboard.
     */
    public function getAllOrders(array $filters = [], int $limit = 50, int $offset = 0): array
    {
        $where = '1=1';
        $params = [];

        if (!empty($filters['status'])) {
            $where .= ' AND order_status = ?';
            $params[] = $filters['status'];
        }

        if (!empty($filters['date'])) {
            $where .= ' AND delivery_date = ?';
            $params[] = $filters['date'];
        }

        if (!empty($filters['payment_status'])) {
            $where .= ' AND payment_status = ?';
            $params[] = $filters['payment_status'];
        }

        if (!empty($filters['search'])) {
            $where .= ' AND (order_number LIKE ? OR first_name LIKE ? OR last_name LIKE ? OR email LIKE ?)';
            $search = '%' . $filters['search'] . '%';
            $params = array_merge($params, [$search, $search, $search, $search]);
        }

        $params[] = $limit;
        $params[] = $offset;

        return $this->db->selectAll(
            "SELECT order_id, order_number, first_name, last_name, email,
                    total_amount, order_status, payment_status, payment_method,
                    delivery_date, delivery_time, created_at
             FROM orders
             WHERE {$where}
             ORDER BY created_at DESC
             LIMIT ? OFFSET ?",
            $params
        );
    }

    /**
     * Update the status of an order.
     */
    public function updateStatus(int $orderId, string $status): bool
    {
        $validStatuses = ['pending', 'confirmed', 'preparing', 'out_for_delivery', 'delivered', 'cancelled'];
        if (!in_array($status, $validStatuses, true)) {
            return false;
        }

        return $this->db->update(
            "UPDATE orders SET order_status = ? WHERE order_id = ?",
            [$status, $orderId]
        ) > 0;
    }

    /**
     * Update the payment status of an order.
     */
    public function updatePaymentStatus(int $orderId, string $status): bool
    {
        $valid = ['pending', 'paid', 'failed', 'refunded'];
        if (!in_array($status, $valid, true)) {
            return false;
        }

        return $this->db->update(
            "UPDATE orders SET payment_status = ? WHERE order_id = ?",
            [$status, $orderId]
        ) > 0;
    }

    /**
     * Get orders scheduled for delivery on a specific date.
     */
    public function getDailyOrders(string $date): array
    {
        return $this->db->selectAll(
            "SELECT o.order_id, o.order_number, o.first_name, o.last_name,
                    o.phone, o.street_address, o.barangay, o.city, o.landmark,
                    o.delivery_time, o.total_amount, o.order_status, o.payment_method
             FROM orders o
             WHERE o.delivery_date = ? AND o.order_status != 'cancelled'
             ORDER BY o.delivery_time ASC",
            [$date]
        );
    }

    /**
     * Get order counts by status (for dashboard stats).
     */
    public function getStatusCounts(): array
    {
        $rows = $this->db->selectAll(
            "SELECT order_status, COUNT(*) as count FROM orders GROUP BY order_status"
        );

        $counts = [];
        foreach ($rows as $row) {
            $counts[$row['order_status']] = (int) $row['count'];
        }
        return $counts;
    }

    /**
     * Get today's revenue total.
     */
    public function getTodayRevenue(): float
    {
        $result = $this->db->selectValue(
            "SELECT COALESCE(SUM(total_amount), 0)
             FROM orders
             WHERE DATE(created_at) = CURDATE()
             AND order_status NOT IN ('cancelled')
             AND payment_status != 'failed'"
        );
        return round((float) $result, 2);
    }

    /**
     * Get total order count for today.
     */
    public function getTodayOrderCount(): int
    {
        return $this->db->count('orders', 'DATE(created_at) = CURDATE()');
    }

    // ========================================================================
    // INTERNAL
    // ========================================================================

    /**
     * Generate a unique order number like TJG-XXXXXX.
     */
    private function generateOrderNumber(): string
    {
        do {
            $number = 'TJG-' . strtoupper(substr(md5(uniqid((string) mt_rand(), true)), 0, 6));
            $exists = $this->db->selectValue(
                "SELECT COUNT(*) FROM orders WHERE order_number = ?",
                [$number]
            );
        } while ($exists > 0);

        return $number;
    }

    /**
     * Log an error to the error log.
     */
    private function logError(\Throwable $e): void
    {
        $logDir = APP_ROOT . '/logs';
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
        error_log(
            date('[Y-m-d H:i:s]') . " Order Error: " . $e->getMessage() . ' | ' . $e->getTraceAsString() . PHP_EOL,
            3,
            $logDir . '/error.log'
        );
    }
}
