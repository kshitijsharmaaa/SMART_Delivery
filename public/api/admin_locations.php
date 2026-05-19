<?php
/**
 * GET /api/admin_locations.php
 * Admin map: returns all active driver positions.
 * Auth: admin only.
 */

declare(strict_types=1);

header('Content-Type: application/json');
header('Cache-Control: no-store');

require (realpath(__DIR__ . '/../../') ?: dirname(__DIR__, 2)) . '/app/bootstrap.php';

use App\Core\Auth;
use App\Models\DriverLocation;

if (!Auth::check() || !Auth::hasRole('admin')) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Unauthorized']);
    exit;
}

$drivers = DriverLocation::allActive(5);

echo json_encode([
    'ok'      => true,
    'drivers' => $drivers,
    'ts'      => time(),
]);
