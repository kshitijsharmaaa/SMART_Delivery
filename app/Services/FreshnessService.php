<?php

namespace App\Services;

class FreshnessService
{
    /**
     * Calculate freshness score (0-100) from expiry date.
     *
     * Score rules:
     *  - No expiry set        → 100 (non-perishable / not tracked)
     *  - Expired              →   0
     *  - Expires today        →  10
     *  - Within 1 day        →  20
     *  - Within 2 days        →  35
     *  - Within 3 days        →  50
     *  - Within 7 days        →  70
     *  - Within 14 days       →  85
     *  - Within 30 days       →  93
     *  - More than 30 days    → 100
     */
    public function scoreFromExpiry(?string $expiryDate): int
    {
        if (empty($expiryDate)) {
            return 100;
        }

        $now    = new \DateTimeImmutable('today');
        $expiry = \DateTimeImmutable::createFromFormat('Y-m-d', $expiryDate);

        if (!$expiry) {
            return 100;
        }

        $daysLeft = (int) $now->diff($expiry)->days * ($expiry >= $now ? 1 : -1);

        return match (true) {
            $daysLeft < 0   => 0,
            $daysLeft === 0 => 10,
            $daysLeft === 1 => 20,
            $daysLeft <= 2  => 35,
            $daysLeft <= 3  => 50,
            $daysLeft <= 7  => 70,
            $daysLeft <= 14 => 85,
            $daysLeft <= 30 => 93,
            default         => 100,
        };
    }

    /**
     * Legacy score fallback (used when no expiry date is available on an order).
     */
    public function score(string $category, int $quantity, string $itemName): int
    {
        $base = match ($category) {
            'Fruits & Vegetables'   => 94,
            'Dairy & Breakfast'     => 92,
            'Cold Drinks & Juices'  => 89,
            'Instant & Frozen Food' => 90,
            'Chicken, Meat & Fish'  => 88,
            'Organic & Premium'     => 93,
            'Groceries'             => 93,
            'Dairy'                 => 89,
            'Frozen'                => 91,
            'Medicine'              => 95,
            'Electronics'           => 84,
            'Fragile Goods'         => 87,
            default                 => 82,
        };

        $quantityPenalty = max(0, ($quantity - 1) * 2);
        $signature       = abs(crc32(strtolower($itemName . $category))) % 6;
        $score           = $base - $quantityPenalty + (2 - $signature);

        return max(60, min(99, $score));
    }

    public function label(int $score): string
    {
        return match (true) {
            $score === 0    => 'Expired',
            $score <= 20    => 'Expires Today',
            $score <= 50    => 'Expiring Soon',
            $score >= 90    => 'Excellent',
            $score >= 80    => 'Good',
            $score >= 70    => 'Average',
            default         => 'Sensitive',
        };
    }

    public function statusColor(int $score): string
    {
        return match (true) {
            $score === 0  => '#ef4444',   // red — expired
            $score <= 35  => '#f97316',   // orange — critical
            $score <= 70  => '#eab308',   // yellow — warning
            default       => '#22c55e',   // green — fresh
        };
    }

    public function isExpired(?string $expiryDate): bool
    {
        if (empty($expiryDate)) return false;
        $expiry = \DateTimeImmutable::createFromFormat('Y-m-d', $expiryDate);
        return $expiry && $expiry < new \DateTimeImmutable('today');
    }

    public function daysUntilExpiry(?string $expiryDate): ?int
    {
        if (empty($expiryDate)) return null;
        $now    = new \DateTimeImmutable('today');
        $expiry = \DateTimeImmutable::createFromFormat('Y-m-d', $expiryDate);
        if (!$expiry) return null;
        $diff = (int) $now->diff($expiry)->days;
        return $expiry >= $now ? $diff : -$diff;
    }
}
