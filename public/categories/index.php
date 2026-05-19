<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/app/bootstrap.php';

use App\Models\Category;

header('Content-Type: application/json');

echo json_encode([
    'categories' => Category::all(),
], JSON_UNESCAPED_UNICODE);