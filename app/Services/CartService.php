<?php

namespace App\Services;

use App\Models\Product;

class CartService
{
    /**
     * Each customer gets their OWN cart key in the session.
     * Format: cart_u{userId}  e.g. cart_u42
     * Falls back to 'cart_guest' for unauthenticated visitors.
     */
    private function sessionKey(): string
    {
        $userId = $_SESSION['user']['id'] ?? null;
        return $userId ? 'cart_u' . (int)$userId : 'cart_guest';
    }

    public function itemCount(): int
    {
        return array_sum($this->raw());
    }

    public function uniqueItemCount(): int
    {
        return count($this->raw());
    }

    public function add(int $productId, int $quantity = 1): bool
    {
        $product = Product::findById($productId);
        if (!$product || (int) $product['stock'] < 1) {
            return false;
        }

        $cart = $this->raw();
        $currentQuantity = (int) ($cart[$productId] ?? 0);
        $requestedQuantity = max(1, $quantity);
        $cart[$productId] = min((int) $product['stock'], $currentQuantity + $requestedQuantity);
        $this->store($cart);
        return true;
    }

    public function update(array $quantities): void
    {
        $cart = $this->raw();
        foreach ($quantities as $productId => $quantity) {
            $productId = (int) $productId;
            $quantity = (int) $quantity;
            if ($quantity <= 0) {
                unset($cart[$productId]);
                continue;
            }

            $product = Product::findById($productId);
            if (!$product) {
                unset($cart[$productId]);
                continue;
            }

            $cart[$productId] = min((int) $product['stock'], $quantity);
        }
        $this->store($cart);
    }

    public function remove(int $productId): void
    {
        $cart = $this->raw();
        unset($cart[$productId]);
        $this->store($cart);
    }

    public function clear(): void
    {
        unset($_SESSION[$this->sessionKey()]);
    }

    public function lineItems(): array
    {
        $lines = [];
        $cleanCart = [];
        foreach ($this->raw() as $productId => $quantity) {
            $product = Product::findById((int) $productId);
            if (!$product) {
                continue;
            }

            $safeQuantity = min((int) $product['stock'], (int) $quantity);
            if ($safeQuantity < 1) {
                continue;
            }

            $cleanCart[(int) $productId] = $safeQuantity;
            $lines[] = [
                'product' => $product,
                'quantity' => $safeQuantity,
                'line_total' => round((float) $product['price'] * $safeQuantity, 2),
            ];
        }

        $this->store($cleanCart);
        return $lines;
    }

    public function totalAmount(): float
    {
        return array_reduce($this->lineItems(), static function (float $carry, array $line): float {
            return $carry + (float) $line['line_total'];
        }, 0.0);
    }

    public function totalQuantity(): int
    {
        return array_reduce($this->lineItems(), static function (int $carry, array $line): int {
            return $carry + (int) $line['quantity'];
        }, 0);
    }

    public function orderTitle(): string
    {
        $lines = $this->lineItems();
        if ($lines === []) {
            return 'Cart Order';
        }

        if (count($lines) === 1) {
            return (string) $lines[0]['product']['name'];
        }

        $firstProduct = (string) $lines[0]['product']['name'];
        $remaining = count($lines) - 1;
        return $firstProduct . ' + ' . $remaining . ' more item' . ($remaining > 1 ? 's' : '');
    }

    public function orderCategory(): string
    {
        $lines = $this->lineItems();
        $categories = [];
        foreach ($lines as $line) {
            $categoryName = (string) $line['product']['category_name'];
            $categories[$categoryName] = ($categories[$categoryName] ?? 0) + (int) $line['quantity'];
        }

        if ($categories === []) {
            return 'General';
        }

        arsort($categories);
        if (count($categories) === 1) {
            return (string) array_key_first($categories);
        }

        return 'Mixed Grocery';
    }

    public function orderItemsSummary(): string
    {
        $parts = [];
        foreach ($this->lineItems() as $line) {
            $parts[] = $line['product']['name'] . ' x' . $line['quantity'];
        }
        return implode(', ', $parts);
    }

private function raw(): array
    {
        $key = $this->sessionKey();

        if (!isset($_SESSION[$key]) || !is_array($_SESSION[$key])) {
            $_SESSION[$key] = [];
        }

        $clean = [];
        foreach ($_SESSION[$key] as $productId => $quantity) {
            $productId = (int) $productId;
            $quantity  = (int) $quantity;
            if ($productId > 0 && $quantity > 0) {
                $clean[$productId] = $quantity;
            }
        }

        $_SESSION[$key] = $clean;
        return $_SESSION[$key];
    }

    private function store(array $cart): void
    {
        $_SESSION[$this->sessionKey()] = $cart;
    }
}
