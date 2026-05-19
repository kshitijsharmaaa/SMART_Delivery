<?php

function config(?string $key = null, mixed $default = null): mixed
{
    global $config;

    if ($key === null) {
        return $config;
    }

    $value = $config;

    foreach (explode('.', $key) as $segment) {
        if (!is_array($value) || !array_key_exists($segment, $value)) {
            return $default;
        }

        $value = $value[$segment];
    }

    return $value;
}

function base_path(string $path = ''): string
{
    $path = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);
    return BASE_PATH . ($path ? DIRECTORY_SEPARATOR . ltrim($path, DIRECTORY_SEPARATOR) : '');
}

function view_path(string $view): string
{
    $view = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $view);
    return BASE_PATH . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'Views' . DIRECTORY_SEPARATOR . $view . '.php';
}

function render(string $view, array $data = []): void
{
    extract($data, EXTR_SKIP);
    $contentView = view_path($view);

    if (!file_exists($contentView)) {
        http_response_code(500);
        echo 'View not found: ' . htmlspecialchars($view, ENT_QUOTES, 'UTF-8');
        exit;
    }

    include view_path('layouts/header');
    include $contentView;
    include view_path('layouts/footer');

    unset($_SESSION['old']);
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function route_url(string $page = 'home', array $params = []): string
{
    $query = http_build_query(array_merge(['page' => $page], $params));
    return 'index.php?' . $query;
}

function asset_url(string $path): string
{
    return 'assets/' . ltrim($path, '/');
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function old(string $key, mixed $default = ''): mixed
{
    return $_SESSION['old'][$key] ?? $default;
}

function set_old_input(array $data): void
{
    $_SESSION['old'] = $data;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function verify_csrf_token(?string $token): bool
{
    return isset($_SESSION['csrf_token']) && is_string($token) && hash_equals($_SESSION['csrf_token'], $token);
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function format_datetime(?string $value, string $fallback = 'Not available'): string
{
    if (!$value) {
        return $fallback;
    }

    return date('d M Y, h:i A', strtotime($value));
}

function status_slug(string $status): string
{
    return strtolower(str_replace([' ', '/'], ['-', '-'], $status));
}

function status_class(string $status): string
{
    return match ($status) {
        'Order Confirmed' => 'badge-blue',
        'Packed' => 'badge-purple',
        'Dispatched' => 'badge-gold',
        'Out for Delivery' => 'badge-orange',
        'Delayed' => 'badge-red',
        'Delivered' => 'badge-green',
        'Substitution Approved' => 'badge-purple',
        'Cancelled by User'     => 'badge-red',
        default => 'badge-slate',
    };
}

function selected_option(string $value, string $expected): string
{
    return $value === $expected ? 'selected' : '';
}

function checked_value(string $needle, array $haystack): string
{
    return in_array($needle, $haystack, true) ? 'checked' : '';
}
