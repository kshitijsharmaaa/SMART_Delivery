<?php

declare(strict_types=1);

require (realpath(__DIR__ . '/../../') ?: dirname(__DIR__, 2)) . '/app/bootstrap.php';

use App\Core\Auth;
use App\Models\Order;

header('Content-Type: application/json');

Auth::requireLogin();

$orderId = (int) ($_GET['order_id'] ?? 0);
$order = Order::findById($orderId);

if (!$order) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'message' => 'Order not found']);
    exit;
}

$isOwner = Auth::hasRole('customer') && (int) $order['customer_id'] === (int) Auth::id();
$isDriver = Auth::hasRole('driver') && (int) $order['driver_id'] === (int) Auth::id();
$isAdmin = Auth::hasRole('admin');

if (!$isOwner && !$isDriver && !$isAdmin) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'message' => 'Access denied']);
    exit;
}

$points = Order::trackingFeed($orderId);

// Strip lat/lng from points before sending to client
$safePoints = array_map(function ($p) {
    unset($p['latitude'], $p['longitude']);
    return $p;
}, $points);

echo json_encode([
    'ok' => true,
    'order' => [
        'order_number' => $order['order_number'],
        'status' => $order['status'],
        'location_label' => $order['current_location_label'],
        'estimated_delivery_at' => format_datetime($order['estimated_delivery_at']),
        'delay_reason' => $order['delay_reason'],
        'handling_badges' => $order['handling_badges'],
    ],
    'points' => $safePoints,
], JSON_UNESCAPED_UNICODE);
