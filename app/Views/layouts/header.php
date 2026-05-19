<?php

$pageTitle = $title ?? config('app_name');
$user = current_user();
$cartCount = 0;
if ($user && $user['role'] === 'customer') {
    $cartData = $_SESSION['cart'] ?? [];
    foreach ($cartData as $item) {
        $cartCount += (int)($item['quantity'] ?? 0);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= e($pageTitle) ?> — Smart Goods</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@700;800;900&family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset_url('css/style.css')) ?>?v=<?= filemtime(base_path('public/assets/css/style.css')) ?>">
</head>
<body>
<div class="page-shell">
    <header class="topbar">
        <a class="brand" href="<?= e(route_url('home')) ?>">
            <span class="brand-mark">SG</span>
            <span>
                <strong>Smart Goods</strong>
                <small>Delivery Tracking</small>
            </span>
        </a>

        <nav class="nav">
            <?php if ($user): ?>

                <?php if ($user['role'] === 'customer'): ?>
                    <a href="<?= e(route_url('dashboard')) ?>">Dashboard</a>
                    <a href="<?= e(route_url('catalog')) ?>">Shop</a>
                    <a href="<?= e(route_url('cart')) ?>">
                        Cart<?= $cartCount > 0 ? ' <span data-cart-badge style="background:var(--accent);color:#fff;border-radius:999px;padding:0 0.45rem;font-size:0.75rem;">' . $cartCount . '</span>' : ' <span data-cart-badge style="background:var(--accent);color:#fff;border-radius:999px;padding:0 0.45rem;font-size:0.75rem;display:none;"></span>' ?>
                    </a>
                    <a href="<?= e(route_url('profile')) ?>"
                       title="Edit your delivery address">Profile</a>
                    <a href="<?= e(route_url('support')) ?>">Support</a>

                <?php elseif ($user['role'] === 'admin'): ?>
                    <a href="<?= e(route_url('admin-dashboard')) ?>">Orders</a>
                    <a href="<?= e(route_url('admin-products')) ?>">Products</a>
                    <a href="<?= e(route_url('admin-categories')) ?>">Categories</a>
                    <a href="<?= e(route_url('admin-drivers')) ?>">Drivers</a>
                    <a href="<?= e(route_url('admin-driver-map')) ?>" style="color:var(--accent);font-weight:600;">🗺 Live Map</a>
                    <a href="<?= e(route_url('admin-coupons')) ?>">🎟️ Coupons</a>
                    <a href="<?= e(route_url('admin-tickets')) ?>">Support</a>

                <?php elseif ($user['role'] === 'driver'): ?>
                    <a href="<?= e(route_url('driver-dashboard')) ?>">My Orders</a>

                <?php endif; ?>

                <span class="nav-user"><?= e($user['name']) ?> <span style="opacity:0.6;font-size:0.8em;">(<?= e(ucfirst($user['role'])) ?>)</span></span>
                <a class="nav-logout" href="<?= e(route_url('logout')) ?>">Logout</a>

            <?php else: ?>
                <a href="<?= e(route_url('catalog')) ?>">Browse</a>
                <a href="<?= e(route_url('login')) ?>">Login</a>
                <a href="<?= e(route_url('driver-login')) ?>" style="font-size:0.85rem;color:var(--muted);">🚗 Driver</a>
                <a class="button button-small" href="<?= e(route_url('register')) ?>">Register</a>
            <?php endif; ?>
        </nav>
    </header>

    <main class="page-content">
        <?php include view_path('partials/flash'); ?>
