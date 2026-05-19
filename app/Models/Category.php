<?php

namespace App\Models;

use App\Core\Database;
use PDOException;

class Category
{
    public static function all(): array
    {
        try {
            $statement = Database::connection()->query('SELECT * FROM categories ORDER BY name ASC');
            return $statement->fetchAll();
        } catch (PDOException) {
            return [];
        }
    }

    public static function findById(int $id): ?array
    {
        try {
            $statement = Database::connection()->prepare('SELECT * FROM categories WHERE id = :id LIMIT 1');
            $statement->execute(['id' => $id]);
            $category = $statement->fetch();
            return $category ?: null;
        } catch (PDOException) {
            return null;
        }
    }

    // ── Admin CRUD ────────────────────────────────────────────────────────────

    public static function create(string $name, string $icon = ''): int
    {
        $pdo = Database::connection();
        $pdo->prepare('INSERT INTO categories (name, icon) VALUES (:name, :icon)')
            ->execute(['name' => $name, 'icon' => $icon ?: null]);
        return (int) $pdo->lastInsertId();
    }

    public static function update(int $id, string $name, string $icon = ''): void
    {
        Database::connection()->prepare(
            'UPDATE categories SET name = :name, icon = :icon WHERE id = :id'
        )->execute(['name' => $name, 'icon' => $icon ?: null, 'id' => $id]);
    }

    public static function delete(int $id): void
    {
        Database::connection()->prepare('DELETE FROM categories WHERE id = :id')
            ->execute(['id' => $id]);
    }

    public static function productCount(int $id): int
    {
        try {
            $stmt = Database::connection()->prepare(
                'SELECT COUNT(*) FROM products WHERE category_id = :id'
            );
            $stmt->execute(['id' => $id]);
            return (int) $stmt->fetchColumn();
        } catch (PDOException) {
            return 0;
        }
    }
}
