<?php

namespace App\Models;

use App\Core\Database;
use PDOException;

class SupportTicket
{
    public static function create(array $data): int
    {
        $pdo = Database::connection();
        $pdo->prepare(
            'INSERT INTO support_tickets (customer_id, order_id, subject, message)
             VALUES (:customer_id, :order_id, :subject, :message)'
        )->execute([
            'customer_id' => (int) $data['customer_id'],
            'order_id'    => !empty($data['order_id']) ? (int) $data['order_id'] : null,
            'subject'     => $data['subject'],
            'message'     => $data['message'],
        ]);
        return (int) $pdo->lastInsertId();
    }

    public static function listByCustomer(int $customerId): array
    {
        try {
            $stmt = Database::connection()->prepare(
                'SELECT t.*, o.order_number
                 FROM support_tickets t
                 LEFT JOIN orders o ON o.id = t.order_id
                 WHERE t.customer_id = :customer_id
                 ORDER BY t.created_at DESC'
            );
            $stmt->execute(['customer_id' => $customerId]);
            return $stmt->fetchAll();
        } catch (PDOException) {
            return [];
        }
    }

    public static function listAll(): array
    {
        try {
            $stmt = Database::connection()->query(
                'SELECT t.*, u.name AS customer_name, u.email AS customer_email, o.order_number
                 FROM support_tickets t
                 JOIN users u ON u.id = t.customer_id
                 LEFT JOIN orders o ON o.id = t.order_id
                 ORDER BY FIELD(t.status, \'open\', \'in_progress\', \'resolved\', \'closed\'), t.created_at DESC'
            );
            return $stmt->fetchAll();
        } catch (PDOException) {
            return [];
        }
    }

    public static function findById(int $id): ?array
    {
        try {
            $stmt = Database::connection()->prepare(
                'SELECT t.*, u.name AS customer_name, u.email AS customer_email, o.order_number
                 FROM support_tickets t
                 JOIN users u ON u.id = t.customer_id
                 LEFT JOIN orders o ON o.id = t.order_id
                 WHERE t.id = :id
                 LIMIT 1'
            );
            $stmt->execute(['id' => $id]);
            $row = $stmt->fetch();
            return $row ?: null;
        } catch (PDOException) {
            return null;
        }
    }

    public static function adminReply(int $id, string $reply, string $status): void
    {
        Database::connection()->prepare(
            'UPDATE support_tickets
             SET admin_reply = :reply, status = :status, replied_at = NOW(), updated_at = NOW()
             WHERE id = :id'
        )->execute(['reply' => $reply, 'status' => $status, 'id' => $id]);
    }

    public static function countOpen(): int
    {
        try {
            return (int) Database::connection()
                ->query("SELECT COUNT(*) FROM support_tickets WHERE status IN ('open','in_progress')")
                ->fetchColumn();
        } catch (PDOException) {
            return 0;
        }
    }
}
