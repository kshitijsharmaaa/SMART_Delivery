<?php

namespace App\Models;

use App\Core\Database;

class Coupon
{
    // ── Finders ───────────────────────────────────────────────────────────────

    public static function findByCode(string $code): ?array
    {
        try {
            $stmt = Database::connection()->prepare(
                'SELECT * FROM coupons WHERE code = :code LIMIT 1'
            );
            $stmt->execute(['code' => strtoupper(trim($code))]);
            $row = $stmt->fetch();
            return $row ?: null;
        } catch (\PDOException) {
            return null;
        }
    }

    public static function findById(int $id): ?array
    {
        try {
            $stmt = Database::connection()->prepare(
                'SELECT * FROM coupons WHERE id = :id LIMIT 1'
            );
            $stmt->execute(['id' => $id]);
            $row = $stmt->fetch();
            return $row ?: null;
        } catch (\PDOException) {
            return null;
        }
    }

    public static function all(): array
    {
        try {
            return Database::connection()
                ->query('SELECT * FROM coupons ORDER BY created_at DESC')
                ->fetchAll();
        } catch (\PDOException) {
            return [];
        }
    }

    /** Coupons currently valid and active — for "Available Offers" panel */
    public static function availableForUser(int $userId, float $subtotal): array
    {
        try {
            $stmt = Database::connection()->prepare(
                "SELECT c.*,
                        (SELECT COUNT(*) FROM coupon_usages cu  WHERE cu.coupon_id  = c.id AND cu.user_id = :uid)  AS user_uses,
                        (SELECT COUNT(*) FROM coupon_usages cu2 WHERE cu2.coupon_id = c.id) AS total_uses,
                        u.dob
                 FROM coupons c
                 JOIN users u ON u.id = :uid2
                 WHERE c.active = 1
                   AND c.valid_from <= CURDATE()
                   AND c.valid_to   >= CURDATE()
                   AND c.min_order_amount <= :subtotal
                 ORDER BY c.type, c.value DESC"
            );
            $stmt->execute(['uid' => $userId, 'uid2' => $userId, 'subtotal' => $subtotal]);
            $rows = $stmt->fetchAll();

            $todayMD = date('m-d');

            return array_values(array_filter($rows, static function (array $c) use ($todayMD) {
                // Filter birthday coupons for non-birthday users
                if ((int)$c['is_birthday']) {
                    if (empty($c['dob'])) {
                        return false;
                    }
                    $dobMD = date('m-d', strtotime($c['dob']));
                    if ($dobMD !== $todayMD) {
                        return false; // not their birthday today
                    }
                }
                // Filter exhausted global limit
                if ($c['usage_limit'] !== null && (int)$c['total_uses'] >= (int)$c['usage_limit']) {
                    return false;
                }
                // Filter exhausted per-user limit
                if ((int)$c['user_uses'] >= (int)$c['per_user_limit']) {
                    return false;
                }
                return true;
            }));
        } catch (\PDOException) {
            return [];
        }
    }

    // ── Validation ────────────────────────────────────────────────────────────

    /**
     * Validate a coupon code for a given user and subtotal.
     * Returns ['ok' => true, 'coupon' => [...], 'discount' => float]
     *      or ['ok' => false, 'error' => string]
     */
    public static function validate(
        string $code,
        int    $userId,
        float  $subtotal,
        array  $cartLines = [],
        ?array $user      = null
    ): array {
        $coupon = self::findByCode($code);

        if (!$coupon) {
            return ['ok' => false, 'error' => '❌ Invalid coupon code.'];
        }

        if (!(bool)$coupon['active']) {
            return ['ok' => false, 'error' => '❌ This coupon is no longer active.'];
        }

        $today = date('Y-m-d');
        if ($coupon['valid_from'] > $today) {
            return ['ok' => false, 'error' => '❌ This coupon is not valid yet.'];
        }
        if ($coupon['valid_to'] < $today) {
            return ['ok' => false, 'error' => '❌ This coupon has expired.'];
        }

        if ($subtotal < (float)$coupon['min_order_amount']) {
            return [
                'ok'    => false,
                'error' => '❌ Minimum order ₹' . number_format((float)$coupon['min_order_amount'], 0) . ' required for this coupon.',
            ];
        }

        // Birthday coupon — validate day+month match against DB record
        if ((bool)$coupon['is_birthday']) {
            // Always reload from DB so it can't be spoofed via session
            try {
                $freshUser = \App\Models\User::findById($userId);
            } catch (\Throwable) {
                $freshUser = $user;
            }
            $dob = $freshUser['dob'] ?? null;
            if (empty($dob)) {
                return ['ok' => false, 'error' => '❌ This coupon is for birthday celebrations only. Add your date of birth in your profile.'];
            }
            $todayMD = date('m-d');
            $dobMD   = date('m-d', strtotime($dob));
            if ($todayMD !== $dobMD) {
                return ['ok' => false, 'error' => '❌ This birthday coupon can only be used on your birthday. 🎂'];
            }
        }

        // Global usage limit
        if ($coupon['usage_limit'] !== null) {
            $totalUses = self::totalUseCount((int)$coupon['id']);
            if ($totalUses >= (int)$coupon['usage_limit']) {
                return ['ok' => false, 'error' => '❌ This coupon has reached its usage limit.'];
            }
        }

        // Per-user limit
        $userUses = self::userUseCount((int)$coupon['id'], $userId);
        if ($userUses >= (int)$coupon['per_user_limit']) {
            return ['ok' => false, 'error' => '❌ You have already used this coupon the maximum number of times.'];
        }

        // Calculate discount
        $discount = self::calculateDiscount($coupon, $subtotal, $cartLines);

        return [
            'ok'       => true,
            'coupon'   => $coupon,
            'discount' => $discount,
        ];
    }

    /**
     * Calculate the discount amount for a coupon against a cart.
     */
    public static function calculateDiscount(array $coupon, float $subtotal, array $cartLines = []): float
    {
        $discount = 0.0;

        switch ($coupon['type']) {
            case 'percent':
                $discount = round($subtotal * (float)$coupon['value'] / 100, 2);
                if ($coupon['max_discount'] !== null) {
                    $discount = min($discount, (float)$coupon['max_discount']);
                }
                break;

            case 'flat':
                $discount = min((float)$coupon['value'], $subtotal);
                break;

            case 'free_delivery':
                // Discount amount = delivery fee (handled in controller, return 0 here)
                $discount = 0.0;
                break;

            case 'category':
                // Apply discount only to items with matching health_tags
                $tag = strtolower(trim($coupon['category_tag'] ?? ''));
                foreach ($cartLines as $line) {
                    $tags = strtolower($line['product']['health_tags'] ?? '');
                    if ($tag && str_contains($tags, $tag)) {
                        $discount += (float)$coupon['value'];
                    }
                }
                $discount = min($discount, $subtotal);
                break;
        }

        return max(0.0, $discount);
    }

    // ── Usage tracking ────────────────────────────────────────────────────────

    public static function recordUsage(int $couponId, int $userId, ?int $orderId = null): void
    {
        try {
            Database::connection()->prepare(
                'INSERT INTO coupon_usages (coupon_id, user_id, order_id) VALUES (:cid, :uid, :oid)'
            )->execute(['cid' => $couponId, 'uid' => $userId, 'oid' => $orderId]);
        } catch (\PDOException) { /* swallow */ }
    }

    public static function userUseCount(int $couponId, int $userId): int
    {
        try {
            $stmt = Database::connection()->prepare(
                'SELECT COUNT(*) FROM coupon_usages WHERE coupon_id = :cid AND user_id = :uid'
            );
            $stmt->execute(['cid' => $couponId, 'uid' => $userId]);
            return (int)$stmt->fetchColumn();
        } catch (\PDOException) {
            return 0;
        }
    }

    public static function totalUseCount(int $couponId): int
    {
        try {
            $stmt = Database::connection()->prepare(
                'SELECT COUNT(*) FROM coupon_usages WHERE coupon_id = :cid'
            );
            $stmt->execute(['cid' => $couponId]);
            return (int)$stmt->fetchColumn();
        } catch (\PDOException) {
            return 0;
        }
    }

    public static function usageReport(int $couponId, int $limit = 50): array
    {
        try {
            $stmt = Database::connection()->prepare(
                "SELECT cu.*, u.name AS customer_name, u.phone AS customer_phone,
                        o.order_number, o.grand_total AS order_total
                 FROM coupon_usages cu
                 JOIN users u ON u.id = cu.user_id
                 LEFT JOIN orders o ON o.id = cu.order_id
                 WHERE cu.coupon_id = :cid
                 ORDER BY cu.used_at DESC
                 LIMIT :lim"
            );
            $stmt->bindValue(':cid', $couponId, \PDO::PARAM_INT);
            $stmt->bindValue(':lim', $limit, \PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (\PDOException) {
            return [];
        }
    }

    // ── Admin CRUD ────────────────────────────────────────────────────────────

    public static function create(array $data): int
    {
        $pdo  = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO coupons
             (code, description, type, value, category_tag, min_order_amount,
              max_discount, valid_from, valid_to, usage_limit, per_user_limit, active, is_birthday)
             VALUES
             (:code, :description, :type, :value, :category_tag, :min_order_amount,
              :max_discount, :valid_from, :valid_to, :usage_limit, :per_user_limit, :active, :is_birthday)'
        );
        $stmt->execute([
            'code'             => strtoupper(trim($data['code'])),
            'description'      => trim($data['description'] ?? ''),
            'type'             => $data['type'],
            'value'            => (float)($data['value'] ?? 0),
            'category_tag'     => trim($data['category_tag'] ?? '') ?: null,
            'min_order_amount' => (float)($data['min_order_amount'] ?? 0),
            'max_discount'     => !empty($data['max_discount']) ? (float)$data['max_discount'] : null,
            'valid_from'       => $data['valid_from'],
            'valid_to'         => $data['valid_to'],
            'usage_limit'      => !empty($data['usage_limit']) ? (int)$data['usage_limit'] : null,
            'per_user_limit'   => max(1, (int)($data['per_user_limit'] ?? 1)),
            'active'           => (int)($data['active'] ?? 1),
            'is_birthday'      => (int)($data['is_birthday'] ?? 0),
        ]);
        return (int)$pdo->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        Database::connection()->prepare(
            'UPDATE coupons SET
             code=:code, description=:description, type=:type, value=:value,
             category_tag=:category_tag, min_order_amount=:min_order_amount,
             max_discount=:max_discount, valid_from=:valid_from, valid_to=:valid_to,
             usage_limit=:usage_limit, per_user_limit=:per_user_limit,
             active=:active, is_birthday=:is_birthday
             WHERE id=:id'
        )->execute([
            'code'             => strtoupper(trim($data['code'])),
            'description'      => trim($data['description'] ?? ''),
            'type'             => $data['type'],
            'value'            => (float)($data['value'] ?? 0),
            'category_tag'     => trim($data['category_tag'] ?? '') ?: null,
            'min_order_amount' => (float)($data['min_order_amount'] ?? 0),
            'max_discount'     => !empty($data['max_discount']) ? (float)$data['max_discount'] : null,
            'valid_from'       => $data['valid_from'],
            'valid_to'         => $data['valid_to'],
            'usage_limit'      => !empty($data['usage_limit']) ? (int)$data['usage_limit'] : null,
            'per_user_limit'   => max(1, (int)($data['per_user_limit'] ?? 1)),
            'active'           => (int)($data['active'] ?? 1),
            'is_birthday'      => (int)($data['is_birthday'] ?? 0),
            'id'               => $id,
        ]);
    }

    public static function toggleActive(int $id): void
    {
        Database::connection()->prepare(
            'UPDATE coupons SET active = 1 - active WHERE id = :id'
        )->execute(['id' => $id]);
    }

    public static function delete(int $id): void
    {
        Database::connection()->prepare(
            'DELETE FROM coupons WHERE id = :id'
        )->execute(['id' => $id]);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    public static function typeLabel(string $type): string
    {
        return match ($type) {
            'percent'       => '% Discount',
            'flat'          => 'Flat ₹ Off',
            'free_delivery' => 'Free Delivery',
            'category'      => 'Category Discount',
            default         => $type,
        };
    }

    public static function summaryLabel(array $coupon): string
    {
        return match ($coupon['type']) {
            'percent'       => (int)$coupon['value'] . '% OFF',
            'flat'          => '₹' . (int)$coupon['value'] . ' OFF',
            'free_delivery' => 'FREE Delivery',
            'category'      => '₹' . (int)$coupon['value'] . ' OFF (category)',
            default         => '',
        };
    }
}
