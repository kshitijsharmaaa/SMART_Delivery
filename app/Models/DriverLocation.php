<?php

namespace App\Models;

use App\Core\Database;
use App\Services\TrackingService;
use PDOException;

/**
 * DriverLocation — persists and reads real-time driver GPS positions.
 *
 * Fixed:
 *  - estimatedMinutesRemaining() now reads orders.delivery_lat/delivery_lng
 *    as the destination instead of the wrong orders.current_lat/current_lng.
 *  - forOrder() falls back to the warehouse coordinates when no GPS row
 *    exists yet, so the map always has a valid starting marker.
 */
class DriverLocation
{
    /**
     * Insert or update a driver's current position.
     * Called every few seconds from the driver app (POST /api/location.php).
     */
    public static function upsert(int $driverId, float $latitude, float $longitude, array $extras = []): void
    {
        $pdo = Database::connection();
        $pdo->prepare(
            'INSERT INTO driver_locations (driver_id, latitude, longitude, accuracy, heading, speed, updated_at)
             VALUES (:driver_id, :latitude, :longitude, :accuracy, :heading, :speed, NOW())
             ON DUPLICATE KEY UPDATE
                 latitude   = VALUES(latitude),
                 longitude  = VALUES(longitude),
                 accuracy   = VALUES(accuracy),
                 heading    = VALUES(heading),
                 speed      = VALUES(speed),
                 updated_at = NOW()'
        )->execute([
            'driver_id' => $driverId,
            'latitude'  => $latitude,
            'longitude' => $longitude,
            'accuracy'  => $extras['accuracy'] ?? null,
            'heading'   => $extras['heading']  ?? null,
            'speed'     => $extras['speed']    ?? null,
        ]);
    }

    /**
     * Get the current location for a single driver.
     * Returns the warehouse position if no real GPS row exists yet.
     */
    public static function forDriver(int $driverId): array
    {
        try {
            $stmt = Database::connection()->prepare(
                'SELECT dl.*, u.name AS driver_name
                 FROM driver_locations dl
                 JOIN users u ON u.id = dl.driver_id
                 WHERE dl.driver_id = :driver_id
                 LIMIT 1'
            );
            $stmt->execute(['driver_id' => $driverId]);
            $row = $stmt->fetch();

            if ($row) {
                return $row;
            }
        } catch (PDOException) {
            // fall through to warehouse default
        }

        // ── FIX: return warehouse as default when driver has no GPS row ──
        return [
            'driver_id'   => $driverId,
            'latitude'    => TrackingService::WAREHOUSE_LAT,
            'longitude'   => TrackingService::WAREHOUSE_LNG,
            'heading'     => null,
            'speed'       => null,
            'updated_at'  => date('Y-m-d H:i:s'),
            'driver_name' => null,
        ];
    }

    /**
     * Get the driver location for an order (joins through orders.driver_id).
     * Used by the customer order-tracking page.
     *
     * FIX: When no GPS row exists, returns the warehouse coordinates so the
     * map can always draw the warehouse → customer route.
     */
    public static function forOrder(int $orderId): ?array
    {
        try {
            $stmt = Database::connection()->prepare(
                'SELECT dl.latitude, dl.longitude, dl.heading, dl.speed, dl.updated_at,
                        u.name AS driver_name
                 FROM orders o
                 JOIN driver_locations dl ON dl.driver_id = o.driver_id
                 JOIN users u ON u.id = o.driver_id
                 WHERE o.id = :order_id
                 LIMIT 1'
            );
            $stmt->execute(['order_id' => $orderId]);
            $row = $stmt->fetch();

            if ($row) {
                return $row;
            }
        } catch (PDOException) {
            // fall through
        }

        // ── FIX: no GPS row yet → use warehouse as starting position ─────
        // This ensures the map always renders source → destination from the
        // moment the order is created, even before the driver starts moving.
        return [
            'latitude'    => TrackingService::WAREHOUSE_LAT,
            'longitude'   => TrackingService::WAREHOUSE_LNG,
            'heading'     => null,
            'speed'       => null,
            'updated_at'  => date('Y-m-d H:i:s'),
            'driver_name' => null,
            'is_warehouse_fallback' => true,   // JS uses this to skip "last update" timestamp
        ];
    }

    /**
     * Get all active driver positions for the admin map.
     */
    public static function allActive(int $staleMinutes = 5): array
    {
        try {
            $stmt = Database::connection()->prepare(
                'SELECT dl.driver_id, dl.latitude, dl.longitude, dl.heading, dl.speed, dl.updated_at,
                        u.name AS driver_name
                 FROM driver_locations dl
                 JOIN users u ON u.id = dl.driver_id
                 WHERE dl.updated_at >= DATE_SUB(NOW(), INTERVAL :minutes MINUTE)
                 ORDER BY u.name ASC'
            );
            $stmt->execute(['minutes' => $staleMinutes]);
            return $stmt->fetchAll();
        } catch (PDOException) {
            return [];
        }
    }

    /**
     * Haversine distance in km between two points.
     */
    public static function distanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
        return $earthRadius * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    /**
     * Estimate remaining delivery minutes.
     *
     * FIX: Uses orders.delivery_lat / orders.delivery_lng (the customer's
     * fixed destination) instead of the old orders.current_lat / current_lng
     * (which was the driver's intermediate position — completely wrong for ETA).
     */
    public static function estimatedMinutesRemaining(int $orderId): ?int
    {
        try {
            $stmt = Database::connection()->prepare(
                'SELECT dl.latitude  AS dlat,
                        dl.longitude AS dlng,
                        o.delivery_lat AS dest_lat,
                        o.delivery_lng AS dest_lng,
                        o.status
                 FROM orders o
                 JOIN driver_locations dl ON dl.driver_id = o.driver_id
                 WHERE o.id = :order_id
                 LIMIT 1'
            );
            $stmt->execute(['order_id' => $orderId]);
            $row = $stmt->fetch();

            if (!$row) {
                return null;
            }

            if ($row['status'] === 'Delivered') {
                return 0;
            }

            // If customer destination coords are missing, we cannot compute ETA
            if (!$row['dest_lat'] || !$row['dest_lng']) {
                return null;
            }

            // If driver hasn't broadcast GPS yet, measure from warehouse
            $driverLat = $row['dlat'] ?? TrackingService::WAREHOUSE_LAT;
            $driverLng = $row['dlng'] ?? TrackingService::WAREHOUSE_LNG;

            $distKm   = self::distanceKm(
                (float) $driverLat, (float) $driverLng,
                (float) $row['dest_lat'], (float) $row['dest_lng']
            );
            $avgSpeed = 25.0; // km/h urban delivery average
            return (int) round(($distKm / $avgSpeed) * 60);
        } catch (PDOException) {
            return null;
        }
    }
}
