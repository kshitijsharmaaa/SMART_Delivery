<?php

declare(strict_types=1);

require dirname(__DIR__, 3) . '/app/bootstrap.php';

use App\Models\Product;

header('Content-Type: application/json');

$query = trim($_GET['q'] ?? '');
$products = $query !== '' ? Product::search($query) : [];

echo json_encode([
    'products' => $products,
], JSON_UNESCAPED_UNICODE);