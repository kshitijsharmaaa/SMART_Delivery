<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/app/bootstrap.php';

use App\Models\Product;

header('Content-Type: application/json');

$categoryId = isset($_GET['category_id']) ? (int) $_GET['category_id'] : 0;
$products = $categoryId > 0 ? Product::byCategory($categoryId) : Product::featured(24);

echo json_encode([
    'products' => $products,
], JSON_UNESCAPED_UNICODE);