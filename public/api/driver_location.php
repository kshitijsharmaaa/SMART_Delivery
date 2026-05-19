<?php
/**
 * GET /api/driver_location.php?order_id=X
 * Polled every 5 s by customer order-tracking page.
 *
 * FIX: Now returns:
 *   - driver current lat/lng (or warehouse fallback)
 *   - destination lat/lng  (orders.delivery_lat / delivery_lng)
 *   - warehouse lat/lng    (always, for the source marker)
 *   - ETA in minutes
 *   - is_simulated flag (true when no real GPS exists, triggers JS animation)
 */

declare(strict_types=1);

header('Content-Type: application/json');
header('Cache-Control: no-store');

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Access-Control-Allow-Credentials: true');
}

require (realpath(__DIR__ . '/../../') ?: dirname(__DIR__, 2)) . '/app/bootstrap.php';

use App\Core\Auth;
use App\Models\DriverLocation;
use App\Models\Order;
use App\Services\TrackingService;

if (!Auth::check()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Unauthorized']);
    exit;
}

$orderId = (int) ($_GET['order_id'] ?? 0);
if ($orderId === 0) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'order_id required']);
    exit;
}

$order = Order::findById($orderId);
if (!$order) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'error' => 'Order not found']);
    exit;
}

// Access control
$user    = Auth::user();
$allowed = match ($user['role']) {
    'admin'    => true,
    'customer' => (int) $order['customer_id'] === (int) $user['id'],
    'driver'   => (int) $order['driver_id']   === (int) $user['id'],
    default    => false,
};

if (!$allowed) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Forbidden']);
    exit;
}

// ── Driver location (real GPS or warehouse fallback) ─────────────────────
$location    = DriverLocation::forOrder($orderId);
$isSimulated = !empty($location['is_warehouse_fallback']);

// ── ETA ──────────────────────────────────────────────────────────────────
$eta = DriverLocation::estimatedMinutesRemaining($orderId);

// ── Warehouse / source marker ─────────────────────────────────────────────
$warehouse = [
    'latitude'  => TrackingService::WAREHOUSE_LAT,
    'longitude' => TrackingService::WAREHOUSE_LNG,
    'label'     => TrackingService::WAREHOUSE_LABEL,
];

// ── Customer destination coords ───────────────────────────────────────────
$destination = null;
if (!empty($order['delivery_lat']) && !empty($order['delivery_lng'])) {
    $destination = [
        'latitude'  => (float) $order['delivery_lat'],
        'longitude' => (float) $order['delivery_lng'],
        'label'     => $order['delivery_address'],
    ];
}

// ── Determine if driver should be shown moving toward customer ──────────
// The tracking page only animates the driver toward the customer during
// "Out for Delivery" (and equivalent). For all earlier statuses, the
// driver stays pinned at the warehouse on the customer's map.
$activeDeliveryStatuses = ['Out for Delivery', 'Dispatched', 'Picked Up'];
$isActiveDelivery = in_array($order['status'], $activeDeliveryStatuses, true);

echo json_encode([
    'ok'               => true,
    'location'         => $location,        // driver position (real GPS or warehouse fallback)
    'warehouse'        => $warehouse,       // fixed source marker (always shown)
    'destination'      => $destination,     // customer destination (null if no coords)
    'eta_min'          => $eta,
    'is_simulated'     => $isSimulated,     // true → no real GPS, JS may simulate
    'is_active_delivery' => $isActiveDelivery, // true → driver moving toward customer
    'status'           => $order['status'],
    'order_id'         => $orderId,
    'ts'               => time(),
]);
