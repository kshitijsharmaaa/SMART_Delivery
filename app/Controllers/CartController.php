<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Flash;
use App\Services\CartService;
use App\Services\DeliveryFeeService;

class CartController
{
    private CartService        $cartService;
    private DeliveryFeeService $deliveryFeeService;

    public function __construct(?CartService $cartService = null)
    {
        $this->cartService        = $cartService ?? new CartService();
        $this->deliveryFeeService = new DeliveryFeeService();
    }

    public function show(): void
    {
        Auth::requireRole('customer');

        $cartTotal   = $this->cartService->totalAmount();
        $deliveryFee = $this->deliveryFeeService->calculate($cartTotal);

        render('cart/index', [
            'title'           => 'Your Cart',
            'cartLines'       => $this->cartService->lineItems(),
            'cartItemCount'   => $this->cartService->itemCount(),
            'cartUniqueCount' => $this->cartService->uniqueItemCount(),
            'cartTotal'       => $cartTotal,
            'deliveryFee'     => $deliveryFee,
            'grandTotal'      => $cartTotal + $deliveryFee,
            'isFreeDelivery'  => $this->deliveryFeeService->isFree($cartTotal),
            'amountToFree'    => $this->deliveryFeeService->amountToFree($cartTotal),
            'feeThreshold'    => $this->deliveryFeeService->threshold(),
        ]);
    }

    public function add(): void
    {
        Auth::requireRole('customer');

        if (!verify_csrf_token($_POST['_token'] ?? null)) {
            Flash::set('error', 'Invalid request token. Please try again.');
            redirect(route_url('catalog'));
        }

        $productId = (int) ($_POST['product_id'] ?? 0);
        $quantity = max(1, (int) ($_POST['quantity'] ?? 1));
        $redirectTo = $this->safeRedirect($_POST['redirect_to'] ?? route_url('catalog'));

        if ($this->cartService->add($productId, $quantity)) {
            Flash::set('success', 'Item added to cart.');
        } else {
            Flash::set('error', 'Could not add that product to cart.');
        }

        redirect($redirectTo);
    }

    public function update(): void
    {
        Auth::requireRole('customer');

        if (!verify_csrf_token($_POST['_token'] ?? null)) {
            Flash::set('error', 'Invalid request token. Please try again.');
            redirect(route_url('cart'));
        }

        $this->cartService->update($_POST['quantities'] ?? []);
        Flash::set('success', 'Cart updated successfully.');
        redirect(route_url('cart'));
    }

    public function remove(): void
    {
        Auth::requireRole('customer');

        if (!verify_csrf_token($_POST['_token'] ?? null)) {
            Flash::set('error', 'Invalid request token. Please try again.');
            redirect(route_url('cart'));
        }

        $this->cartService->remove((int) ($_POST['product_id'] ?? 0));
        Flash::set('success', 'Item removed from cart.');
        redirect(route_url('cart'));
    }

    // ── AJAX endpoints (JSON) ─────────────────────────────────────────────────

    /**
     * POST index.php?page=cart-ajax-set
     * Body: { product_id, quantity, _token }
     * Returns JSON: { ok, qty, cartCount, stock }
     */
    public function ajaxSet(): void
    {
        header('Content-Type: application/json');

        if (!Auth::check() || Auth::user()['role'] !== 'customer') {
            echo json_encode(['ok' => false, 'reason' => 'auth']);
            exit;
        }

        $token     = $_POST['_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        if (!verify_csrf_token($token)) {
            echo json_encode(['ok' => false, 'reason' => 'csrf']);
            exit;
        }

        $productId = (int) ($_POST['product_id'] ?? 0);
        $qty       = (int) ($_POST['quantity']   ?? 0);

        if ($productId <= 0) {
            echo json_encode(['ok' => false, 'reason' => 'invalid_product']);
            exit;
        }

        $product = \App\Models\Product::findById($productId);
        if (!$product) {
            echo json_encode(['ok' => false, 'reason' => 'not_found']);
            exit;
        }

        $stock = (int) $product['stock'];
        $avail = $product['availability'] ?? 'available';

        if ($qty <= 0) {
            // Remove from cart
            $this->cartService->remove($productId);
            $finalQty = 0;
        } elseif ($avail !== 'available' || $stock < 1) {
            echo json_encode(['ok' => false, 'reason' => 'out_of_stock']);
            exit;
        } else {
            $clampedQty = min($qty, $stock);
            $this->cartService->update([$productId => $clampedQty]);
            $finalQty = $clampedQty;
        }

        echo json_encode([
            'ok'        => true,
            'qty'       => $finalQty,
            'cartCount' => $this->cartService->itemCount(),
            'stock'     => $stock,
        ]);
        exit;
    }

    /**
     * GET index.php?page=cart-ajax-count
     * Returns JSON: { cartCount, items: { product_id: qty } }
     */
    public function ajaxCount(): void
    {
        header('Content-Type: application/json');

        if (!Auth::check() || Auth::user()['role'] !== 'customer') {
            echo json_encode(['cartCount' => 0, 'items' => []]);
            exit;
        }

        // Build a product_id => qty map from the user's own cart session key
        $items = [];
        $userId = (int)($_SESSION['user']['id'] ?? 0);
        $cartKey = $userId ? 'cart_u' . $userId : 'cart_guest';
        $raw   = $_SESSION[$cartKey] ?? [];
        foreach ($raw as $pid => $qty) {
            $items[(int)$pid] = (int)$qty;
        }

        echo json_encode([
            'cartCount' => $this->cartService->itemCount(),
            'items'     => $items,
        ]);
        exit;
    }

    private function safeRedirect(string $redirectTo): string
    {
        $redirectTo = trim($redirectTo);
        if (str_starts_with($redirectTo, 'index.php?')) {
            return $redirectTo;
        }

        return route_url('catalog');
    }
}