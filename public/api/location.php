<?php
/**
 * POST /api/location.php
 * Driver app sends GPS updates here every few seconds.
 * Auth: session (same as the rest of the app).
 *
 * Body (JSON or form-data):
 *   latitude   float   required
 *   longitude  float   required
 *   accuracy   float   optional  (metres)
 *   heading    float   optional  (degrees 0-360)
 *   speed      float   optional  (m/s)
 */

declare(strict_types=1);

header('Content-Type: application/json');
header('Cache-Control: no-store');

// CORS for same-origin only
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Access-Control-Allow-Credentials: true');
}
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-CSRF-Token');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require (realpath(__DIR__ . '/../../') ?: dirname(__DIR__, 2)) . '/app/bootstrap.php';

use App\Core\Auth;
use App\Models\DriverLocation;

// Auth — must be a driver
if (!Auth::check() || !Auth::hasRole('driver')) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit;
}

// Parse body (JSON or form-data)
$body = [];
$raw  = file_get_contents('php://input');
if ($raw) {
    $body = json_decode($raw, true) ?? [];
}
$data = array_merge($_POST, $body);

$latitude  = isset($data['latitude'])  ? (float) $data['latitude']  : null;
$longitude = isset($data['longitude']) ? (float) $data['longitude'] : null;

if ($latitude === null || $longitude === null) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'latitude and longitude are required']);
    exit;
}

// Sanity-check coordinate ranges
if ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Invalid coordinates']);
    exit;
}

try {
    DriverLocation::upsert((int) Auth::id(), $latitude, $longitude, [
        'accuracy' => isset($data['accuracy']) ? (float) $data['accuracy'] : null,
        'heading'  => isset($data['heading'])  ? (float) $data['heading']  : null,
        'speed'    => isset($data['speed'])    ? (float) $data['speed']    : null,
    ]);

    echo json_encode(['ok' => true, 'ts' => time()]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Could not save location']);
}
