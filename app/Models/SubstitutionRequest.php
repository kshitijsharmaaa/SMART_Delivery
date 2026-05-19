<?php

namespace App\Models;

use App\Core\Database;
use PDOException;

/**
 * SubstitutionRequest — manages substitution_requests, substitution_items,
 * and substitution_responses.
 *
 * Design: one SubstitutionRequest per order-event; admin attaches 1-N
 * SubstitutionItems; customer picks one or rejects all.
 */
class SubstitutionRequest
{
    // ── Create ────────────────────────────────────────────────────────────────

    /**
     * Insert a new substitution request for an order.
     * Returns the new request ID.
     */
    public static function create(int $orderId, string $originalItem, ?string $reason, int $adminId): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO substitution_requests
                 (order_id, original_item, reason, status, requested_by)
             VALUES (:order_id, :original_item, :reason, :status, :requested_by)'
        );
        $stmt->execute([
            'order_id'      => $orderId,
            'original_item' => $originalItem,
            'reason'        => $reason,
            'status'        => 'pending',
            'requested_by'  => $adminId,
        ]);
        return (int) $pdo->lastInsertId();
    }

    /**
     * Add a single substitute product option to an existing request.
     */
    public static function addItem(
        int $requestId,
        string $productName,
        float $productPrice,
        ?int $productId = null,
        ?string $imageUrl = null,
        ?string $category = null,
        int $sortOrder = 0
    ): void {
        Database::connection()->prepare(
            'INSERT INTO substitution_items
                 (substitution_request_id, product_id, product_name,
                  product_price, product_image_url, product_category, sort_order)
             VALUES
                 (:req_id, :prod_id, :prod_name,
                  :prod_price, :image_url, :category, :sort_order)'
        )->execute([
            'req_id'     => $requestId,
            'prod_id'    => $productId,
            'prod_name'  => $productName,
            'prod_price' => $productPrice,
            'image_url'  => $imageUrl,
            'category'   => $category,
            'sort_order' => $sortOrder,
        ]);
    }

    // ── Read ──────────────────────────────────────────────────────────────────

    /**
     * Latest pending (or any) substitution request for an order,
     * with all its item options.
     */
    public static function latestForOrder(int $orderId): ?array
    {
        try {
            $stmt = Database::connection()->prepare(
                'SELECT sr.*, u.name AS requested_by_name
                 FROM substitution_requests sr
                 LEFT JOIN users u ON u.id = sr.requested_by
                 WHERE sr.order_id = :order_id
                 ORDER BY sr.id DESC
                 LIMIT 1'
            );
            $stmt->execute(['order_id' => $orderId]);
            $request = $stmt->fetch();
            if (!$request) {
                return null;
            }

            $request['items']    = self::itemsForRequest((int) $request['id']);
            $request['response'] = self::responseForRequest((int) $request['id']);
            return $request;
        } catch (PDOException) {
            return null;
        }
    }

    /**
     * All substitution requests for an order (history).
     */
    public static function allForOrder(int $orderId): array
    {
        try {
            $stmt = Database::connection()->prepare(
                'SELECT sr.*, u.name AS requested_by_name
                 FROM substitution_requests sr
                 LEFT JOIN users u ON u.id = sr.requested_by
                 WHERE sr.order_id = :order_id
                 ORDER BY sr.id DESC'
            );
            $stmt->execute(['order_id' => $orderId]);
            $requests = $stmt->fetchAll();
            foreach ($requests as &$req) {
                $req['items']    = self::itemsForRequest((int) $req['id']);
                $req['response'] = self::responseForRequest((int) $req['id']);
            }
            return $requests;
        } catch (PDOException) {
            return [];
        }
    }

    /**
     * Find a single request by ID, with items + response.
     */
    public static function findById(int $id): ?array
    {
        try {
            $stmt = Database::connection()->prepare(
                'SELECT sr.*, u.name AS requested_by_name
                 FROM substitution_requests sr
                 LEFT JOIN users u ON u.id = sr.requested_by
                 WHERE sr.id = :id
                 LIMIT 1'
            );
            $stmt->execute(['id' => $id]);
            $request = $stmt->fetch();
            if (!$request) {
                return null;
            }
            $request['items']    = self::itemsForRequest($id);
            $request['response'] = self::responseForRequest($id);
            return $request;
        } catch (PDOException) {
            return null;
        }
    }

    /**
     * Items for a given substitution_request id.
     */
    public static function itemsForRequest(int $requestId): array
    {
        try {
            $stmt = Database::connection()->prepare(
                'SELECT * FROM substitution_items
                 WHERE substitution_request_id = :req_id
                 ORDER BY sort_order ASC, id ASC'
            );
            $stmt->execute(['req_id' => $requestId]);
            return $stmt->fetchAll();
        } catch (PDOException) {
            return [];
        }
    }

    /**
     * Customer response for a request, if any.
     */
    public static function responseForRequest(int $requestId): ?array
    {
        try {
            $stmt = Database::connection()->prepare(
                'SELECT r.*, si.product_name AS chosen_product_name,
                        si.product_price AS chosen_product_price,
                        si.product_image_url AS chosen_product_image
                 FROM substitution_responses r
                 LEFT JOIN substitution_items si ON si.id = r.chosen_item_id
                 WHERE r.substitution_request_id = :req_id
                 LIMIT 1'
            );
            $stmt->execute(['req_id' => $requestId]);
            $row = $stmt->fetch();
            return $row ?: null;
        } catch (PDOException) {
            return null;
        }
    }

    // ── Respond ───────────────────────────────────────────────────────────────

    /**
     * Record a customer accept/reject response.
     * $chosenItemId = null means "rejected all".
     */
    public static function recordResponse(int $requestId, ?int $chosenItemId, string $decision): void
    {
        $pdo = Database::connection();

        // Update request status
        $pdo->prepare(
            "UPDATE substitution_requests
             SET status = :status, responded_at = CURRENT_TIMESTAMP
             WHERE id = :id"
        )->execute([
            'status' => $decision === 'accepted' ? 'approved' : 'rejected',
            'id'     => $requestId,
        ]);

        // Upsert response row
        $pdo->prepare(
            'INSERT INTO substitution_responses
                 (substitution_request_id, chosen_item_id, decision, responded_at)
             VALUES (:req_id, :item_id, :decision, CURRENT_TIMESTAMP)
             ON DUPLICATE KEY UPDATE
                 chosen_item_id = VALUES(chosen_item_id),
                 decision       = VALUES(decision),
                 responded_at   = CURRENT_TIMESTAMP'
        )->execute([
            'req_id'   => $requestId,
            'item_id'  => $chosenItemId,
            'decision' => $decision,
        ]);
    }

    // ── Suggest substitutes ───────────────────────────────────────────────────

    /**
     * Auto-suggest in-stock products similar to the given product name / price.
     * Returns up to $limit results, preferring same category then similar price.
     *
     * @param  string   $productName  The unavailable product name (used for category lookup)
     * @param  float    $price        Reference price
     * @param  float    $tolerance    Fraction of price to widen search (default 40%)
     * @param  int|null $categoryId   If known, filter by category first
     */
    public static function suggestSubstitutes(
        string $productName,
        float $price,
        float $tolerance = 0.40,
        ?int $categoryId = null,
        int $limit = 6
    ): array {
        try {
            $pdo = Database::connection();

            // ── Step 1: Resolve category from product name if not supplied ────
            if ($categoryId === null) {
                $catStmt = $pdo->prepare(
                    "SELECT category_id FROM products
                     WHERE name LIKE :name AND availability = 'available' AND stock > 0
                     LIMIT 1"
                );
                $catStmt->execute(['name' => '%' . $productName . '%']);
                $row = $catStmt->fetch();
                if ($row) {
                    $categoryId = (int) $row['category_id'];
                }
            }

            $origNameParam = '%' . $productName . '%';
            $results       = [];

            // ── Step 2: Same-category search (no price filter — grand_total is
            //           not a reliable per-item price for range matching) ───────
            if ($categoryId) {
                $stmt = $pdo->prepare(
                    "SELECT p.id, p.name, p.price, p.image_url, p.stock,
                            c.name AS category_name, c.icon AS category_icon,
                            p.health_tags, p.description
                     FROM products p
                     JOIN categories c ON c.id = p.category_id
                     WHERE p.availability = 'available'
                       AND p.stock > 0
                       AND p.category_id = :cat_id
                       AND p.name NOT LIKE :orig_name
                     ORDER BY p.name ASC
                     LIMIT :lim"
                );
                $stmt->bindValue(':cat_id',    $categoryId,    \PDO::PARAM_INT);
                $stmt->bindValue(':orig_name', $origNameParam);
                $stmt->bindValue(':lim',       $limit,         \PDO::PARAM_INT);
                $stmt->execute();
                $results = $stmt->fetchAll();
            }

            // ── Step 3: If price looks like a real unit price, supplement with
            //           price-range matches from other categories ───────────────
            if (count($results) < 3 && $price > 0 && $price <= 2000) {
                $minPrice   = $price * (1 - $tolerance);
                $maxPrice   = $price * (1 + $tolerance);
                $catExclude = $categoryId ? 'AND p.category_id <> :cat_id' : '';

                $stmt2 = $pdo->prepare(
                    "SELECT p.id, p.name, p.price, p.image_url, p.stock,
                            c.name AS category_name, c.icon AS category_icon,
                            p.health_tags, p.description
                     FROM products p
                     JOIN categories c ON c.id = p.category_id
                     WHERE p.availability = 'available'
                       AND p.stock > 0
                       AND p.price BETWEEN :min_price AND :max_price
                       AND p.name NOT LIKE :orig_name
                       $catExclude
                     ORDER BY ABS(p.price - :ref_price) ASC, p.name ASC
                     LIMIT :lim"
                );
                $stmt2->bindValue(':min_price', $minPrice);
                $stmt2->bindValue(':max_price', $maxPrice);
                $stmt2->bindValue(':orig_name', $origNameParam);
                $stmt2->bindValue(':ref_price', $price);
                if ($categoryId) {
                    $stmt2->bindValue(':cat_id', $categoryId, \PDO::PARAM_INT);
                }
                $stmt2->bindValue(':lim', max(1, $limit - count($results)), \PDO::PARAM_INT);
                $stmt2->execute();
                $extra = $stmt2->fetchAll();

                $seen = array_column($results, 'id');
                foreach ($extra as $row) {
                    if (!in_array($row['id'], $seen, true)) {
                        $results[] = $row;
                        $seen[]    = $row['id'];
                    }
                }
            }

            // ── Step 4: Last-resort — any in-stock products when still empty ──
            if (count($results) < 3) {
                $needed  = $limit - count($results);
                $seenIds = array_column($results, 'id');
                $exclude = $seenIds ? implode(',', array_map('intval', $seenIds)) : '0';

                $stmt3 = $pdo->prepare(
                    "SELECT p.id, p.name, p.price, p.image_url, p.stock,
                            c.name AS category_name, c.icon AS category_icon,
                            p.health_tags, p.description
                     FROM products p
                     JOIN categories c ON c.id = p.category_id
                     WHERE p.availability = 'available'
                       AND p.stock > 0
                       AND p.name NOT LIKE :orig_name
                       AND p.id NOT IN ($exclude)
                     ORDER BY p.stock DESC, p.name ASC
                     LIMIT :lim"
                );
                $stmt3->bindValue(':orig_name', $origNameParam);
                $stmt3->bindValue(':lim', $needed, \PDO::PARAM_INT);
                $stmt3->execute();
                $results = array_merge($results, $stmt3->fetchAll());
            }

            return array_slice($results, 0, $limit);
        } catch (PDOException) {
            return [];
        }
    }
}
