<?php

namespace App\Services;

use App\Core\Database;

class DeliveryFeeService
{
    private float  $fee;
    private float  $threshold;

    public function __construct()
    {
        // Try to load from DB config; fall back to hard-coded defaults
        try {
            $pdo  = Database::connection();
            $rows = $pdo->query(
                "SELECT config_key, config_value FROM app_config
                 WHERE config_key IN ('delivery_fee','free_delivery_threshold')"
            )->fetchAll(\PDO::FETCH_KEY_PAIR);

            $this->fee       = (float) ($rows['delivery_fee']            ?? 40);
            $this->threshold = (float) ($rows['free_delivery_threshold'] ?? 1500);
        } catch (\PDOException) {
            $this->fee       = 40.0;
            $this->threshold = 1500.0;
        }
    }

    /** Return the configured flat delivery fee (rupees). */
    public function flatFee(): float
    {
        return $this->fee;
    }

    /** Return the free-delivery order threshold (rupees). */
    public function threshold(): float
    {
        return $this->threshold;
    }

    /**
     * Calculate delivery fee for a given subtotal.
     * Returns 0.0 if subtotal exceeds threshold, otherwise the flat fee.
     */
    public function calculate(float $subtotal): float
    {
        return $subtotal > $this->threshold ? 0.0 : $this->fee;
    }

    /** True when the given subtotal qualifies for free delivery. */
    public function isFree(float $subtotal): bool
    {
        return $subtotal > $this->threshold;
    }

    /**
     * How much more the customer needs to spend to unlock free delivery.
     * Returns 0 if already free.
     */
    public function amountToFree(float $subtotal): float
    {
        return max(0.0, $this->threshold - $subtotal);
    }
}
