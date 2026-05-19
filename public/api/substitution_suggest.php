<?php
/**
 * API: /public/api/substitution_suggest.php
 *
 * GET ?product_name=X&price=Y[&category_id=N]
 * Returns JSON array of in-stock substitute suggestions.
 * Admin-only endpoint.
 */

declare(strict_types=1);

$_root = realpath(__DIR__ . '/../../') ?: dirname(__DIR__, 2);
require $_root . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'bootstrap.php';

use App\Core\Auth;
use App\Models\SubstitutionRequest;

header('Content-Type: application/json');
header('X-Content-Type-Options: nosniff');

// Admin only
if (!Auth::user() || Auth::user()['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['ok' => false, 'message' => 'Unauthorized.']);
    exit;
}

$productName = trim($_GET['product_name'] ?? '');
$price       = (float) ($_GET['price']       ?? 0);
$categoryId  = (int)   ($_GET['category_id'] ?? 0) ?: null;

if ($productName === '') {
    http_response_code(422);
    echo json_encode(['ok' => false, 'message' => 'product_name is required.']);
    exit;
}

$suggestions = SubstitutionRequest::suggestSubstitutes(
    $productName,
    $price,
    0.40,
    $categoryId,
    8
);

echo json_encode(['ok' => true, 'suggestions' => $suggestions]);
exit;
