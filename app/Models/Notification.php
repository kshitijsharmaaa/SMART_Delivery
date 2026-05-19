<?php

namespace App\Models;

use App\Core\Database;

class Notification
{
    public static function create(int $userId, ?int $orderId, string $title, string $message): void
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO notifications (user_id, order_id, title, message) VALUES (:user_id, :order_id, :title, :message)'
        );
        $statement->execute([
            'user_id' => $userId,
            'order_id' => $orderId,
            'title' => $title,
            'message' => $message,
        ]);
    }

    public static function listForUser(int $userId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT * FROM notifications WHERE user_id = :user_id ORDER BY created_at DESC LIMIT 10'
        );
        $statement->execute(['user_id' => $userId]);
        return $statement->fetchAll();
    }

    public static function unreadCount(int $userId): int
    {
        $statement = Database::connection()->prepare(
            'SELECT COUNT(*) FROM notifications WHERE user_id = :user_id AND is_read = 0'
        );
        $statement->execute(['user_id' => $userId]);
        return (int) $statement->fetchColumn();
    }

    public static function markAllRead(int $userId): void
    {
        $statement = Database::connection()->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = :user_id');
        $statement->execute(['user_id' => $userId]);
    }
}
