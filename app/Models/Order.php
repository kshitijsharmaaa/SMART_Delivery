<?php

namespace App\Models;

use App\Core\Database;

class Order
{
    public static function create(array $data): int
    {
        $pdo = Database::connection();
        $statement = $pdo->prepare(
            'INSERT INTO orders (
                order_number, customer_id, driver_id, item_name, category, quantity, freshness_score,
                sender_name, sender_phone, receiver_name, receiver_phone,
                pickup_address, delivery_address, special_instructions, status,
                customer_available, handling_badges, delay_cause, delay_reason,
                current_lat, current_lng, current_location_label, estimated_delivery_at, delivered_at,
                unavailable_items_handled, coupon_code, coupon_discount, grand_total,
                delivery_lat, delivery_lng
            ) VALUES (
                :order_number, :customer_id, :driver_id, :item_name, :category, :quantity, :freshness_score,
                :sender_name, :sender_phone, :receiver_name, :receiver_phone,
                :pickup_address, :delivery_address, :special_instructions, :status,
                :customer_available, :handling_badges, :delay_cause, :delay_reason,
                :current_lat, :current_lng, :current_location_label, :estimated_delivery_at, :delivered_at,
                :unavailable_items_handled, :coupon_code, :coupon_discount, :grand_total,
                :delivery_lat, :delivery_lng
            )'
        );
        $data['coupon_code']     = $data['coupon_code']     ?? null;
        $data['coupon_discount'] = $data['coupon_discount'] ?? 0;
        $data['grand_total']     = $data['grand_total']     ?? null;
        // FIX: customer destination coordinates (null when not captured)
        $data['delivery_lat']    = isset($data['delivery_lat']) && $data['delivery_lat'] !== '' ? (float) $data['delivery_lat'] : null;
        $data['delivery_lng']    = isset($data['delivery_lng']) && $data['delivery_lng'] !== '' ? (float) $data['delivery_lng'] : null;
        $statement->execute($data);
        return (int) $pdo->lastInsertId();
    }

    public static function listByCustomer(int $customerId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT o.*, d.name AS driver_name
             FROM orders o
             LEFT JOIN users d ON d.id = o.driver_id
             WHERE o.customer_id = :customer_id
             ORDER BY o.created_at DESC'
        );
        $statement->execute(['customer_id' => $customerId]);
        return $statement->fetchAll();
    }

    public static function listForAdmin(): array
    {
        $statement = Database::connection()->query(
            'SELECT o.*, c.name AS customer_name, d.name AS driver_name
             FROM orders o
             JOIN users c ON c.id = o.customer_id
             LEFT JOIN users d ON d.id = o.driver_id
             ORDER BY o.created_at DESC'
        );
        return $statement->fetchAll();
    }

    public static function listForDriver(int $driverId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT o.*, c.name AS customer_name
             FROM orders o
             JOIN users c ON c.id = o.customer_id
             WHERE o.driver_id = :driver_id
             ORDER BY o.updated_at DESC'
        );
        $statement->execute(['driver_id' => $driverId]);
        return $statement->fetchAll();
    }

    public static function findById(int $id): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT o.*, c.name AS customer_name, c.email AS customer_email, c.phone AS customer_phone,
                    d.name AS driver_name, d.email AS driver_email, d.phone AS driver_phone
             FROM orders o
             JOIN users c ON c.id = o.customer_id
             LEFT JOIN users d ON d.id = o.driver_id
             WHERE o.id = :id
             LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $order = $statement->fetch();

        return $order ?: null;
    }

    public static function dashboardStats(): array
    {
        $pdo = Database::connection();
        return [
            'total_orders' => (int) $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn(),
            'active_orders' => (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status <> 'Delivered'")->fetchColumn(),
            'delayed_orders' => (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'Delayed'")->fetchColumn(),
            'delivered_orders' => (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'Delivered'")->fetchColumn(),
        ];
    }

    public static function updateOrder(int $orderId, array $data): void
    {
        if ($data === []) {
            return;
        }

        $fields = [];
        $params = ['id' => $orderId];

        foreach ($data as $column => $value) {
            $fields[] = $column . ' = :' . $column;
            $params[$column] = $value;
        }

        $sql = 'UPDATE orders SET ' . implode(', ', $fields) . ', updated_at = CURRENT_TIMESTAMP WHERE id = :id';
        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);
    }

    public static function addTrackingUpdate(int $orderId, array $data): void
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO tracking_updates (order_id, status, location_label, latitude, longitude, note, created_by)
             VALUES (:order_id, :status, :location_label, :latitude, :longitude, :note, :created_by)'
        );
        $statement->execute([
            'order_id' => $orderId,
            'status' => $data['status'],
            'location_label' => $data['location_label'],
            'latitude' => $data['latitude'],
            'longitude' => $data['longitude'],
            'note' => $data['note'],
            'created_by' => $data['created_by'],
        ]);
    }

    public static function trackingFeed(int $orderId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT status, location_label, latitude, longitude, note, created_at
             FROM tracking_updates
             WHERE order_id = :order_id
             ORDER BY created_at ASC, id ASC'
        );
        $statement->execute(['order_id' => $orderId]);
        return $statement->fetchAll();
    }

    public static function addHistory(int $orderId, string $eventType, string $description, ?int $createdBy): void
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO delivery_history (order_id, event_type, description, created_by)
             VALUES (:order_id, :event_type, :description, :created_by)'
        );
        $statement->execute([
            'order_id' => $orderId,
            'event_type' => $eventType,
            'description' => $description,
            'created_by' => $createdBy,
        ]);
    }

    public static function history(int $orderId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT dh.*, u.name AS actor_name
             FROM delivery_history dh
             LEFT JOIN users u ON u.id = dh.created_by
             WHERE dh.order_id = :order_id
             ORDER BY dh.created_at DESC, dh.id DESC'
        );
        $statement->execute(['order_id' => $orderId]);
        return $statement->fetchAll();
    }

    public static function latestSubstitution(int $orderId): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT * FROM substitution_requests WHERE order_id = :order_id ORDER BY id DESC LIMIT 1'
        );
        $statement->execute(['order_id' => $orderId]);
        $request = $statement->fetch();

        return $request ?: null;
    }

    public static function createSubstitutionRequest(int $orderId, array $data): void
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO substitution_requests (order_id, original_item, suggested_item, reason, status)
             VALUES (:order_id, :original_item, :suggested_item, :reason, :status)'
        );
        $statement->execute([
            'order_id' => $orderId,
            'original_item' => $data['original_item'],
            'suggested_item' => $data['suggested_item'],
            'reason' => $data['reason'],
            'status' => 'pending',
        ]);
    }

    public static function respondToSubstitution(int $orderId, string $status): void
    {
        $statement = Database::connection()->prepare(
            "UPDATE substitution_requests
             SET status = :status, responded_at = CURRENT_TIMESTAMP
             WHERE order_id = :order_id AND status = 'pending'
             ORDER BY id DESC LIMIT 1"
        );
        $statement->execute([
            'order_id' => $orderId,
            'status' => $status,
        ]);
    }

    // ── Driver quick-action helpers ───────────────────────────────────────────

    public static function driverAccept(int $orderId, int $driverId): void
    {
        Database::connection()->prepare(
            "UPDATE orders
             SET driver_accepted = 1, driver_accepted_at = NOW(), updated_at = NOW()
             WHERE id = :id AND driver_id = :driver_id"
        )->execute(['id' => $orderId, 'driver_id' => $driverId]);
    }

    public static function driverPickUp(int $orderId, int $driverId): void
    {
        Database::connection()->prepare(
            "UPDATE orders
             SET status = 'Out for Delivery', picked_up_at = NOW(), updated_at = NOW()
             WHERE id = :id AND driver_id = :driver_id"
        )->execute(['id' => $orderId, 'driver_id' => $driverId]);
    }

    /**
     * Return products this customer has ordered most frequently.
     * Used for the "Buy Again / Order Again" smart section.
     * Joins order_items → products, filters available items first,
     * orders by purchase frequency DESC then most-recent purchase DESC.
     */
    public static function getFrequentProductsByUser(int $userId, int $limit = 8): array
    {
        try {
            $stmt = Database::connection()->prepare(
                "SELECT
                    p.id, p.name, p.price, p.image_url, p.availability, p.stock,
                    c.name AS category_name, c.icon AS category_icon,
                    COUNT(oi.id)         AS order_count,
                    MAX(o.created_at)    AS last_ordered_at
                 FROM order_items oi
                 JOIN orders   o ON o.id = oi.order_id
                 JOIN products p ON p.id = oi.product_id
                 JOIN categories c ON c.id = p.category_id
                 WHERE o.customer_id = :user_id
                 GROUP BY p.id, p.name, p.price, p.image_url, p.availability, p.stock,
                          c.name, c.icon
                 ORDER BY order_count DESC, last_ordered_at DESC
                 LIMIT :lim"
            );
            $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);
            $stmt->bindValue(':lim',     $limit,  \PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (\PDOException) {
            return [];
        }
    }

    /**
     * Revenue total for admin analytics.
     */
    public static function totalRevenue(): float
    {
        try {
            return (float) Database::connection()
                ->query("SELECT COALESCE(SUM(oi.price * oi.quantity), 0)
                         FROM order_items oi
                         JOIN orders o ON o.id = oi.order_id
                         WHERE o.status = 'Delivered'")
                ->fetchColumn();
        } catch (\PDOException) {
            return 0.0;
        }
    }

    /**
     * Count of orders placed today.
     */
    public static function todayOrderCount(): int
    {
        try {
            return (int) Database::connection()
                ->query("SELECT COUNT(*) FROM orders WHERE DATE(created_at) = CURDATE()")
                ->fetchColumn();
        } catch (\PDOException) {
            return 0;
        }
    }
}
