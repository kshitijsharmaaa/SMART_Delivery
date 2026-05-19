<?php

namespace App\Services;

/**
 * TrackingService
 *
 * Fixed: All tracking points now originate from the real warehouse
 * location (22.76681673284267, 75.90734989806201).
 */
class TrackingService
{
    // ── Warehouse / Driver start location ────────────────────────────────
    public const WAREHOUSE_LAT   = 22.76681673284267;
    public const WAREHOUSE_LNG   = 75.90734989806201;
    public const WAREHOUSE_LABEL = 'SMART Delivery Warehouse';

    /**
     * Return {latitude, longitude, location_label} for each order status.
     * All pre-dispatch stages are pinned to the warehouse.
     */
    public function pointForStatus(string $status): array
    {
        return match ($status) {
            'Order Confirmed' => [
                'latitude'       => self::WAREHOUSE_LAT,
                'longitude'      => self::WAREHOUSE_LNG,
                'location_label' => self::WAREHOUSE_LABEL,
            ],
            'Packed' => [
                'latitude'       => self::WAREHOUSE_LAT,
                'longitude'      => self::WAREHOUSE_LNG,
                'location_label' => self::WAREHOUSE_LABEL . ' \xe2\x80\x93 Packaging Unit',
            ],
            'Dispatched' => [
                'latitude'       => self::WAREHOUSE_LAT,
                'longitude'      => self::WAREHOUSE_LNG,
                'location_label' => self::WAREHOUSE_LABEL . ' \xe2\x80\x93 Dispatch Gate',
            ],
            'Out for Delivery' => [
                'latitude'       => self::WAREHOUSE_LAT,
                'longitude'      => self::WAREHOUSE_LNG,
                'location_label' => 'En Route \xe2\x80\x93 Last Mile',
            ],
            'Delayed' => [
                'latitude'       => self::WAREHOUSE_LAT,
                'longitude'      => self::WAREHOUSE_LNG,
                'location_label' => 'Temporary Hold \xe2\x80\x93 Route Delay',
            ],
            'Delivered' => [
                'latitude'       => self::WAREHOUSE_LAT,
                'longitude'      => self::WAREHOUSE_LNG,
                'location_label' => 'Delivered to Customer',
            ],
            default => [
                'latitude'       => self::WAREHOUSE_LAT,
                'longitude'      => self::WAREHOUSE_LNG,
                'location_label' => self::WAREHOUSE_LABEL,
            ],
        };
    }

    public function estimatedDeliveryTime(string $category): string
    {
        $minutes = match ($category) {
            'Fruits & Vegetables', 'Dairy & Breakfast', 'Cold Drinks & Juices' => 75,
            'Instant & Frozen Food', 'Chicken, Meat & Fish'                    => 90,
            'Organic & Premium', 'Sweet Cravings', 'Tea, Coffee & Health Drinks' => 120,
            'Groceries', 'Dairy', 'Frozen'                                     => 90,
            'Medicine'                                                          => 60,
            'Electronics', 'Fragile Goods'                                     => 180,
            default                                                             => 120,
        };
        return date('Y-m-d H:i:s', strtotime('+' . $minutes . ' minutes'));
    }
}
