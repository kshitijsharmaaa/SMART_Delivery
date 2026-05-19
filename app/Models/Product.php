<?php

namespace App\Models;

use App\Core\Database;
use PDOException;

class Product
{
    public static function featured(int $limit = 12): array
    {
        try {
            $statement = Database::connection()->prepare(
                "SELECT p.*, c.name AS category_name, c.icon AS category_icon
                 FROM products p
                 JOIN categories c ON c.id = p.category_id
                 ORDER BY p.created_at DESC, p.name ASC
                 LIMIT :limit"
            );
            $statement->bindValue(':limit', $limit, \PDO::PARAM_INT);
            $statement->execute();
            return $statement->fetchAll();
        } catch (PDOException) {
            return [];
        }
    }

    public static function allForAdmin(): array
    {
        try {
            $statement = Database::connection()->query(
                'SELECT p.*, c.name AS category_name, c.icon AS category_icon
                 FROM products p
                 JOIN categories c ON c.id = p.category_id
                 ORDER BY c.name ASC, p.name ASC'
            );
            return $statement->fetchAll();
        } catch (PDOException) {
            return [];
        }
    }

    public static function byCategory(int $categoryId): array
    {
        try {
            $statement = Database::connection()->prepare(
                "SELECT p.*, c.name AS category_name, c.icon AS category_icon
                 FROM products p
                 JOIN categories c ON c.id = p.category_id
                 WHERE p.category_id = :category_id
                 ORDER BY p.name ASC"
            );
            $statement->execute(['category_id' => $categoryId]);
            return $statement->fetchAll();
        } catch (PDOException) {
            return [];
        }
    }

    public static function search(string $query): array
    {
        try {
            $statement = Database::connection()->prepare(
                "SELECT p.*, c.name AS category_name, c.icon AS category_icon
                 FROM products p
                 JOIN categories c ON c.id = p.category_id
                 WHERE (p.name LIKE :query OR p.description LIKE :query)
                 ORDER BY p.name ASC"
            );
            $statement->execute(['query' => '%' . $query . '%']);
            return $statement->fetchAll();
        } catch (PDOException) {
            return [];
        }
    }

    public static function findById(int $id): ?array
    {
        try {
            $statement = Database::connection()->prepare(
                'SELECT p.*, c.name AS category_name, c.icon AS category_icon
                 FROM products p
                 JOIN categories c ON c.id = p.category_id
                 WHERE p.id = :id
                 LIMIT 1'
            );
            $statement->execute(['id' => $id]);
            $product = $statement->fetch();
            return $product ?: null;
        } catch (PDOException) {
            return null;
        }
    }

    // ── Admin CRUD ────────────────────────────────────────────────────────────

    public static function create(array $data): int
    {
        $pdo = Database::connection();
        $freshnessService = new \App\Services\FreshnessService();
        $expiryDate  = !empty($data['expiry_date']) ? $data['expiry_date'] : null;
        $freshScore  = $freshnessService->scoreFromExpiry($expiryDate);

        $stmt = $pdo->prepare(
            'INSERT INTO products (name, description, price, category_id, stock, image_url, availability, expiry_date, freshness_score, health_tags, event_tag)
             VALUES (:name, :description, :price, :category_id, :stock, :image_url, :availability, :expiry_date, :freshness_score, :health_tags, :event_tag)'
        );
        $stmt->execute([
            'name'            => $data['name'],
            'description'     => $data['description'] ?? '',
            'price'           => (float) ($data['price'] ?? 0),
            'category_id'     => (int) $data['category_id'],
            'stock'           => (int) ($data['stock'] ?? 0),
            'image_url'       => $data['image_url'] ?? null,
            'availability'    => $data['availability'] ?? 'available',
            'expiry_date'     => $expiryDate,
            'freshness_score' => $freshScore,
            'health_tags'     => $data['health_tags'] ?? null,
            'event_tag'       => $data['event_tag'] ?? null,
        ]);
        return (int) $pdo->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        $freshnessService = new \App\Services\FreshnessService();
        $expiryDate  = !empty($data['expiry_date']) ? $data['expiry_date'] : null;
        $freshScore  = $freshnessService->scoreFromExpiry($expiryDate);

        Database::connection()->prepare(
            'UPDATE products
             SET name=:name, description=:description, price=:price,
                 category_id=:category_id, stock=:stock,
                 image_url=:image_url, availability=:availability,
                 expiry_date=:expiry_date, freshness_score=:freshness_score,
                 health_tags=:health_tags, event_tag=:event_tag
             WHERE id=:id'
        )->execute([
            'name'            => $data['name'],
            'description'     => $data['description'] ?? '',
            'price'           => (float) ($data['price'] ?? 0),
            'category_id'     => (int) $data['category_id'],
            'stock'           => (int) ($data['stock'] ?? 0),
            'image_url'       => $data['image_url'] ?? null,
            'availability'    => $data['availability'] ?? 'available',
            'expiry_date'     => $expiryDate,
            'freshness_score' => $freshScore,
            'health_tags'     => $data['health_tags'] ?? null,
            'event_tag'       => $data['event_tag'] ?? null,
            'id'              => $id,
        ]);
    }

    public static function delete(int $id): void
    {
        Database::connection()->prepare('DELETE FROM products WHERE id = :id')
            ->execute(['id' => $id]);
    }

    public static function setAvailability(int $id, string $availability): void
    {
        Database::connection()->prepare(
            'UPDATE products SET availability = :availability WHERE id = :id'
        )->execute(['availability' => $availability, 'id' => $id]);
    }

    /**
     * "Healthy Picks Under ₹X" — products tagged with health keywords
     * priced below the given limit and currently available.
     */
    public static function healthyUnderPrice(float $limitPrice = 500.0, int $limit = 12): array
    {
        try {
            $stmt = Database::connection()->prepare(
                "SELECT p.*, c.name AS category_name, c.icon AS category_icon
                 FROM products p
                 JOIN categories c ON c.id = p.category_id
                 WHERE p.price <= :limit_price
                   AND p.availability = 'available'
                   AND p.stock > 0
                   AND p.health_tags IS NOT NULL
                   AND p.health_tags != ''
                 ORDER BY p.price ASC
                 LIMIT :lim"
            );
            $stmt->bindValue(':limit_price', $limitPrice);
            $stmt->bindValue(':lim',         $limit, \PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (\PDOException) {
            return [];
        }
    }

    /**
     * Return products matching the active event for today's date.
     * Detects Diwali, Holi, Christmas, New Year, or falls back to "birthday"
     * if eventTag is explicitly passed. Admin can assign event_tag to products.
     */
    public static function eventProducts(string $eventTag, int $limit = 10): array
    {
        try {
            $stmt = Database::connection()->prepare(
                "SELECT p.*, c.name AS category_name, c.icon AS category_icon
                 FROM products p
                 JOIN categories c ON c.id = p.category_id
                 WHERE p.event_tag = :event_tag
                   AND p.availability = 'available'
                   AND p.stock > 0
                 ORDER BY p.name ASC
                 LIMIT :lim"
            );
            $stmt->bindValue(':event_tag', $eventTag);
            $stmt->bindValue(':lim',       $limit, \PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (\PDOException) {
            return [];
        }
    }

    /**
     * Admin product search with filters, sort, and pagination.
     */
    public static function adminSearch(
        string $query = '',
        int $categoryId = 0,
        string $availability = '',
        float $priceMin = 0,
        float $priceMax = 0,
        string $sort = 'newest',
        int $page = 1,
        int $perPage = 20
    ): array {
        try {
            $where  = ['1=1'];
            $params = [];

            if ($query !== '') {
                $where[]           = '(p.name LIKE :qname OR p.description LIKE :qdesc)';
                $params[':qname']  = '%' . $query . '%';
                $params[':qdesc']  = '%' . $query . '%';
            }
            if ($categoryId > 0) {
                $where[]                 = 'p.category_id = :cat';
                $params[':cat']          = $categoryId;
            }
            if ($availability !== '') {
                $where[]                 = 'p.availability = :avail';
                $params[':avail']        = $availability;
            }
            if ($priceMin > 0) {
                $where[]                 = 'p.price >= :pmin';
                $params[':pmin']         = $priceMin;
            }
            if ($priceMax > 0) {
                $where[]                 = 'p.price <= :pmax';
                $params[':pmax']         = $priceMax;
            }

            $orderBy = match ($sort) {
                'oldest'     => 'p.created_at ASC',
                'name_asc'   => 'p.name ASC',
                'price_asc'  => 'p.price ASC',
                'price_desc' => 'p.price DESC',
                'stock_asc'  => 'p.stock ASC',
                default      => 'p.created_at DESC',
            };

            $offset = ($page - 1) * $perPage;
            $sql = "SELECT p.*, c.name AS category_name, c.icon AS category_icon
                    FROM products p
                    JOIN categories c ON c.id = p.category_id
                    WHERE " . implode(' AND ', $where) . "
                    ORDER BY {$orderBy}
                    LIMIT {$perPage} OFFSET {$offset}";

            $stmt = Database::connection()->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (\PDOException) {
            return [];
        }
    }

    /**
     * Count products for adminSearch (for pagination).
     */
    public static function adminSearchCount(
        string $query = '',
        int $categoryId = 0,
        string $availability = '',
        float $priceMin = 0,
        float $priceMax = 0
    ): int {
        try {
            $where  = ['1=1'];
            $params = [];

            if ($query !== '') {
                $where[]           = '(p.name LIKE :qname OR p.description LIKE :qdesc)';
                $params[':qname']  = '%' . $query . '%';
                $params[':qdesc']  = '%' . $query . '%';
            }
            if ($categoryId > 0) {
                $where[]      = 'p.category_id = :cat';
                $params[':cat'] = $categoryId;
            }
            if ($availability !== '') {
                $where[]        = 'p.availability = :avail';
                $params[':avail'] = $availability;
            }
            if ($priceMin > 0) {
                $where[]        = 'p.price >= :pmin';
                $params[':pmin'] = $priceMin;
            }
            if ($priceMax > 0) {
                $where[]        = 'p.price <= :pmax';
                $params[':pmax'] = $priceMax;
            }

            $sql = "SELECT COUNT(*) FROM products p
                    JOIN categories c ON c.id = p.category_id
                    WHERE " . implode(' AND ', $where);
            $stmt = Database::connection()->prepare($sql);
            $stmt->execute($params);
            return (int) $stmt->fetchColumn();
        } catch (\PDOException) {
            return 0;
        }
    }

    /**
     * Count out-of-stock products for admin analytics.
     */
    public static function outOfStockCount(): int
    {
        try {
            return (int) Database::connection()
                ->query("SELECT COUNT(*) FROM products WHERE availability = 'out_of_stock' OR stock = 0")
                ->fetchColumn();
        } catch (\PDOException) {
            return 0;
        }
    }

    /**
     * Recalculate freshness_score for ALL products based on their expiry_date.
     */
    public static function refreshAllFreshness(): void
    {
        $freshnessService = new \App\Services\FreshnessService();
        try {
            $rows = Database::connection()
                ->query('SELECT id, expiry_date FROM products')
                ->fetchAll();
            $stmt = Database::connection()->prepare(
                'UPDATE products SET freshness_score = :score WHERE id = :id'
            );
            foreach ($rows as $row) {
                $stmt->execute([
                    'score' => $freshnessService->scoreFromExpiry($row['expiry_date']),
                    'id'    => $row['id'],
                ]);
            }
        } catch (\PDOException) {}
    }

    /**
     * Return products expired or expiring within $days days.
     */
    public static function expiringProducts(int $days = 3): array
    {
        try {
            $cutoff = (new \DateTimeImmutable())->modify("+{$days} days")->format('Y-m-d');
            $stmt = Database::connection()->prepare(
                "SELECT p.*, c.name AS category_name
                 FROM products p
                 JOIN categories c ON c.id = p.category_id
                 WHERE p.expiry_date IS NOT NULL AND p.expiry_date <= :cutoff
                 ORDER BY p.expiry_date ASC"
            );
            $stmt->execute(['cutoff' => $cutoff]);
            return $stmt->fetchAll();
        } catch (\PDOException) {
            return [];
        }
    }

    /**
     * Get similar available products from the same category.
     * Ordered by closest price to the reference product.
     */
    public static function getSimilarProducts(int $categoryId, float $referencePrice = 0.0, int $limit = 6, int $excludeProductId = 0): array
    {
        try {
            $priceMargin = max($referencePrice * 0.25, 30.0);
            $priceMin    = max(0, $referencePrice - $priceMargin);
            $priceMax    = $referencePrice + $priceMargin;

            // First try: same category within ±25% price range
            $stmt = Database::connection()->prepare(
                "SELECT p.*, c.name AS category_name, c.icon AS category_icon
                 FROM products p
                 JOIN categories c ON c.id = p.category_id
                 WHERE p.category_id = :category_id
                   AND p.availability = 'available'
                   AND p.stock > 0
                   AND p.id != :exclude_id
                   AND p.price BETWEEN :price_min AND :price_max
                 ORDER BY ABS(p.price - :ref_price) ASC
                 LIMIT :lim"
            );
            $stmt->bindValue(':category_id', $categoryId, \PDO::PARAM_INT);
            $stmt->bindValue(':exclude_id',  $excludeProductId, \PDO::PARAM_INT);
            $stmt->bindValue(':price_min',   $priceMin);
            $stmt->bindValue(':price_max',   $priceMax);
            $stmt->bindValue(':ref_price',   $referencePrice);
            $stmt->bindValue(':lim',         $limit, \PDO::PARAM_INT);
            $stmt->execute();
            $results = $stmt->fetchAll();

            // Fallback: fewer than 3 in price range — relax price filter
            if (count($results) < 3) {
                $stmt2 = Database::connection()->prepare(
                    "SELECT p.*, c.name AS category_name, c.icon AS category_icon
                     FROM products p
                     JOIN categories c ON c.id = p.category_id
                     WHERE p.category_id = :category_id
                       AND p.availability = 'available'
                       AND p.stock > 0
                       AND p.id != :exclude_id
                     ORDER BY ABS(p.price - :ref_price) ASC
                     LIMIT :lim"
                );
                $stmt2->bindValue(':category_id', $categoryId, \PDO::PARAM_INT);
                $stmt2->bindValue(':exclude_id',  $excludeProductId, \PDO::PARAM_INT);
                $stmt2->bindValue(':ref_price',   $referencePrice);
                $stmt2->bindValue(':lim',         $limit, \PDO::PARAM_INT);
                $stmt2->execute();
                $results = $stmt2->fetchAll();
            }

            return $results;
        } catch (\PDOException) {
            return [];
        }
    }
}
