<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Flash;
use App\Core\Validator;
use App\Models\Order;
use App\Models\Product;
use App\Services\CartService;
use App\Services\DeliveryFeeService;
use App\Services\OrderService;
use Throwable;

class OrderController
{
    private OrderService $orderService;
    private CartService  $cartService;

    public function __construct(?OrderService $orderService = null, ?CartService $cartService = null)
    {
        $this->orderService = $orderService ?? new OrderService();
        $this->cartService  = $cartService  ?? new CartService();
    }

    public function create(): void
    {
        Auth::requireRole('customer');
        render('orders/create', ['title' => 'Place Order']);
    }

    public function store(): void
    {
        Auth::requireRole('customer');

        if (!verify_csrf_token($_POST['_token'] ?? null)) {
            Flash::set('error', 'Invalid request token. Please try again.');
            redirect(route_url('order-create'));
        }

        $input = $this->normalizeOrderInput($_POST);
        set_old_input(array_merge($_POST, $input));

        $requiredFields = [
            'item_name'        => 'Item Name',
            'category'         => 'Category',
            'quantity'         => 'Quantity',
            'sender_name'      => 'Sender Name',
            'sender_phone'     => 'Sender Phone',
            'receiver_name'    => 'Receiver Name',
            'receiver_phone'   => 'Receiver Phone',
            'pickup_address'   => 'Pickup Address',
            'delivery_address' => 'Delivery Address',
        ];

        $missingFields = [];
        foreach ($requiredFields as $field => $label) {
            if (!Validator::required($input[$field])) {
                $missingFields[] = $label;
            }
        }

        if ($missingFields !== []) {
            Flash::set('error', 'Please fill these required fields: ' . implode(', ', $missingFields) . '.');
            redirect(route_url('order-create'));
        }

        if (!Validator::integer($input['quantity']) || (int) $input['quantity'] < 1) {
            Flash::set('error', 'Quantity must be a whole number greater than 0.');
            redirect(route_url('order-create'));
        }

        try {
            $orderId = $this->orderService->createOrder((int) Auth::id(), [
                'item_name'            => $input['item_name'],
                'category'             => $input['category'],
                'quantity'             => $input['quantity'],
                'sender_name'          => $input['sender_name'],
                'sender_phone'         => $input['sender_phone'],
                'receiver_name'        => $input['receiver_name'],
                'receiver_phone'       => $input['receiver_phone'],
                'pickup_address'       => $input['pickup_address'],
                'delivery_address'     => $input['delivery_address'],
                'special_instructions' => $input['special_instructions'],
                'handling_badges'      => implode(', ', $input['handling_badges']),
                // FIX: customer destination coordinates for live map tracking
                'delivery_lat'         => $input['delivery_lat'] ?? '',
                'delivery_lng'         => $input['delivery_lng'] ?? '',
            ]);

            Flash::set('success', 'Order placed successfully. Tracking has started.');
            redirect(route_url('order-show', ['id' => $orderId]));
        } catch (Throwable) {
            Flash::set('error', 'Could not place the order. Please check your database setup and try again.');
            redirect(route_url('order-create'));
        }
    }

    // ── Checkout (GET) — validate availability before showing form ────────────

    public function checkout(): void
    {
        Auth::requireRole('customer');

        $cartLines = $this->cartService->lineItems();
        if ($cartLines === []) {
            Flash::set('error', 'Your cart is empty. Add products before checkout.');
            redirect(route_url('catalog'));
        }

        // Load customer profile details for auto-fill
        $customer = \App\Models\User::findById((int) Auth::id());

        // Guard: require phone + address before checkout
        $missingProfile = [];
        if (empty(trim($customer['phone'] ?? ''))) {
            $missingProfile[] = 'phone number';
        }
        if (empty(trim($customer['delivery_address'] ?? ''))) {
            $missingProfile[] = 'delivery address';
        }
        if (!empty($missingProfile)) {
            Flash::set('error', 'Please complete your profile before checkout. Missing: ' . implode(' and ', $missingProfile) . '.');
            redirect(route_url('profile'));
        }

        // Separate available vs unavailable
        [$availableLines, $unavailableLines] = $this->splitByAvailability($cartLines);

        // Build suggestions for unavailable items
        $suggestions = [];
        foreach ($unavailableLines as $line) {
            $product  = $line['product'];
            $similar  = Product::getSimilarProducts(
                (int) $product['category_id'],
                (float) $product['price'],
                3,
                (int) $product['id']
            );
            $suggestions[(int) $product['id']] = $similar;
        }

        $subtotal   = $this->cartService->totalAmount();
        $feeService = new DeliveryFeeService();

        // Read any applied coupon from session
        $appliedCoupon = $_SESSION['applied_coupon'] ?? null;
        $discount      = 0.0;
        $isFreeDel     = $feeService->isFree($subtotal);

        if ($appliedCoupon) {
            // Re-validate to ensure it's still good on GET (stale session guard)
            $recheck = \App\Models\Coupon::validate(
                $appliedCoupon['code'], (int) Auth::id(), $subtotal,
                $this->cartService->lineItems(), $customer
            );
            if ($recheck['ok']) {
                $discount  = $recheck['discount'];
                $isFreeDel = $appliedCoupon['is_free_del'] || $feeService->isFree($subtotal);
            } else {
                unset($_SESSION['applied_coupon']);
                $appliedCoupon = null;
            }
        }

        $deliveryFee = ($appliedCoupon['is_free_del'] ?? false) ? 0.0 : $feeService->calculate($subtotal);
        $grandTotal  = max(0.0, $subtotal - $discount + $deliveryFee);

        // Coupons available for this user/subtotal
        $availableCoupons = \App\Models\Coupon::availableForUser((int) Auth::id(), $subtotal);

        render('cart/checkout', [
            'title'            => 'Cart Checkout',
            'cartLines'        => $cartLines,
            'availableLines'   => $availableLines,
            'unavailableLines' => $unavailableLines,
            'suggestions'      => $suggestions,
            'cartQuantity'     => $this->cartService->totalQuantity(),
            'cartTotal'        => $subtotal,
            'deliveryFee'      => $deliveryFee,
            'grandTotal'       => $grandTotal,
            'isFreeDelivery'   => $isFreeDel,
            'amountToFree'     => $feeService->amountToFree($subtotal),
            'feeThreshold'     => $feeService->threshold(),
            'discount'         => $discount,
            'appliedCoupon'    => $appliedCoupon,
            'availableCoupons' => array_values($availableCoupons),
            // Customer details auto-filled as receiver
            'receiverName'     => $customer['name']             ?? '',
            'receiverPhone'    => $customer['phone']            ?? '',
            'deliveryAddress'  => $customer['delivery_address'] ?? '',
        ]);
    }

    // ── Checkout (POST) — enforce decisions on unavailable items ─────────────

    public function storeCheckout(): void
    {
        Auth::requireRole('customer');

        if (!verify_csrf_token($_POST['_token'] ?? null)) {
            Flash::set('error', 'Invalid request token. Please try again.');
            redirect(route_url('cart-checkout'));
        }

        $cartLines = $this->cartService->lineItems();
        if ($cartLines === []) {
            Flash::set('error', 'Your cart is empty. Add products before checkout.');
            redirect(route_url('catalog'));
        }

        // Process user decisions for unavailable items
        $decisions          = $_POST['item_decision'] ?? [];   // [product_id => 'remove'|'replace']
        $replacements       = $_POST['replacement_product'] ?? []; // [product_id => new_product_id]
        $refundPreference   = $_POST['refund_preference'] ?? 'none'; // 'refund'|'skip'|'none'

        [$availableLines, $unavailableLines] = $this->splitByAvailability($cartLines);

        $unavailableHandled = [];

        foreach ($unavailableLines as $line) {
            $pid      = (int) $line['product']['id'];
            $decision = $decisions[$pid] ?? null;

            if (!$decision) {
                // User hasn't made a decision — block checkout
                Flash::set('error', 'Please choose what to do with each unavailable item before placing your order.');
                redirect(route_url('cart-checkout'));
            }

            if ($decision === 'cancel_order') {
                // User chose to cancel the entire order
                Flash::set('error', 'Order cancelled because "' . $line['product']['name'] . '" is unavailable.');
                redirect(route_url('cart'));
            }

            if ($decision === 'replace') {
                $newProductId = (int) ($replacements[$pid] ?? 0);
                $newProduct   = $newProductId ? Product::findById($newProductId) : null;

                if ($newProduct && $newProduct['availability'] === 'available' && (int) $newProduct['stock'] > 0) {
                    // Swap in cart: remove old, add new
                    $this->cartService->remove($pid);
                    $this->cartService->add($newProductId, (int) $line['quantity']);

                    $unavailableHandled[] = [
                        'original_product_id'   => $pid,
                        'original_product_name' => $line['product']['name'],
                        'action'                => 'replaced',
                        'replacement_id'        => $newProductId,
                        'replacement_name'      => $newProduct['name'],
                    ];
                } else {
                    // Replacement not valid → remove anyway
                    $this->cartService->remove($pid);
                    $unavailableHandled[] = [
                        'original_product_id'   => $pid,
                        'original_product_name' => $line['product']['name'],
                        'action'                => 'removed_invalid_replacement',
                    ];
                }
            } else {
                // 'remove': just drop it
                $this->cartService->remove($pid);
                $unavailableHandled[] = [
                    'original_product_id'   => $pid,
                    'original_product_name' => $line['product']['name'],
                    'action'                => 'removed',
                    'refund_requested'      => ($refundPreference === 'refund'),
                ];
            }
        }

        // Re-fetch cart after modifications
        $cartLines = $this->cartService->lineItems();
        if ($cartLines === []) {
            Flash::set('error', 'All items were removed from your cart. Please add items and try again.');
            redirect(route_url('catalog'));
        }

        $input = $this->normalizeCheckoutInput($_POST);
        set_old_input(array_merge($_POST, $input));

        // Auto-fill receiver from the logged-in customer's profile
        $customer        = \App\Models\User::findById((int) Auth::id());
        $receiverName    = $customer['name']  ?? trim($_POST['receiver_name']  ?? '');
        $receiverPhone   = $customer['phone'] ?? trim($_POST['receiver_phone'] ?? '');

        // Delivery address: allow per-order override, fall back to profile
        $deliveryAddress = $input['delivery_address'] !== ''
            ? $input['delivery_address']
            : ($customer['delivery_address'] ?? '');

        // Sender fields use customer data (buyer = sender in Blinkit model)
        $senderName  = $receiverName;
        $senderPhone = $receiverPhone;
        // pickup_address is the store/warehouse — not customer-supplied
        $pickupAddress = 'Warehouse / Store';

        // Validate only the fields the customer can still be missing
        if (empty(trim($receiverName))) {
            Flash::set('error', 'Your account name is missing. Please contact support.');
            redirect(route_url('cart-checkout'));
        }
        if (empty(trim($receiverPhone))) {
            Flash::set('error', 'Please add your phone number to your profile before placing an order.');
            redirect(route_url('profile'));
        }
        if (empty(trim($deliveryAddress))) {
            Flash::set('error', 'Please add your delivery address to your profile before placing an order.');
            redirect(route_url('profile'));
        }

        // ── Coupon handling ───────────────────────────────────────────────────
        $feeService    = new DeliveryFeeService();
        $subtotal      = $this->cartService->totalAmount();
        $appliedCoupon = $_SESSION['applied_coupon'] ?? null;
        $discount      = 0.0;
        $couponCode    = null;

        if ($appliedCoupon) {
            $recheck = \App\Models\Coupon::validate(
                $appliedCoupon['code'], (int) Auth::id(), $subtotal, $cartLines, $customer
            );
            if ($recheck['ok']) {
                $discount   = $recheck['discount'];
                $couponCode = $appliedCoupon['code'];
            } else {
                // Coupon no longer valid — silently ignore
                unset($_SESSION['applied_coupon']);
                $appliedCoupon = null;
            }
        }

        $deliveryFee = ($appliedCoupon['is_free_del'] ?? false) ? 0.0 : $feeService->calculate($subtotal);
        $grandTotal  = max(0.0, $subtotal - $discount + $deliveryFee);

        try {
            $cartSummary = $this->cartService->orderItemsSummary();
            $notes       = 'Cart Items: ' . $cartSummary;
            if ($input['special_instructions'] !== '') {
                $notes .= ' | Customer Note: ' . $input['special_instructions'];
            }

            $orderId = $this->orderService->createOrder((int) Auth::id(), [
                'item_name'                  => $this->cartService->orderTitle(),
                'category'                   => $this->cartService->orderCategory(),
                'quantity'                   => (string) $this->cartService->totalQuantity(),
                'sender_name'                => $senderName,
                'sender_phone'               => $senderPhone,
                'receiver_name'              => $receiverName,
                'receiver_phone'             => $receiverPhone,
                'pickup_address'             => $pickupAddress,
                'delivery_address'           => $deliveryAddress,
                'special_instructions'       => $notes,
                'handling_badges'            => implode(', ', $input['handling_badges']),
                'unavailable_items_handled'  => json_encode($unavailableHandled),
                // FIX: customer destination coordinates for live map tracking
                'delivery_lat'               => $input['delivery_lat'] ?? '',
                'delivery_lng'               => $input['delivery_lng'] ?? '',
                'coupon_code'                => $couponCode,
                'coupon_discount'            => $discount,
                'grand_total'                => $grandTotal,
            ]);

            // Record coupon usage
            if ($appliedCoupon && $couponCode) {
                \App\Models\Coupon::recordUsage(
                    (int)$appliedCoupon['coupon_id'],
                    (int) Auth::id(),
                    $orderId
                );
                // Mark birthday discount used if applicable
                if (($appliedCoupon['is_birthday'] ?? false) || str_contains(strtolower($couponCode), 'bday')) {
                    \App\Models\User::markBirthdayDiscountUsed((int) Auth::id());
                }
            }

            unset($_SESSION['applied_coupon']);

            $this->cartService->clear();
            unset($_SESSION['old']);
            Flash::set('success', 'Cart order placed successfully. Tracking has started.');
            redirect(route_url('order-show', ['id' => $orderId]));
        } catch (Throwable) {
            Flash::set('error', 'Could not place the cart order. Please check your database setup and try again.');
            redirect(route_url('cart-checkout'));
        }
    }

    public function show(): void
    {
        Auth::requireLogin();
        $orderId = (int) ($_GET['id'] ?? 0);
        $order   = Order::findById($orderId);
        $hasElevatedAccess = $order && (
            Auth::hasRole('admin')
            || (Auth::hasRole('driver') && (int) $order['driver_id'] === (int) Auth::id())
        );

        if (!$order || (!$this->canAccessOrder($order) && !$hasElevatedAccess)) {
            Flash::set('error', 'Order not found.');
            redirect(route_url('dashboard'));
        }

        render('orders/show', [
            'title'        => 'Order Details',
            'order'        => $order,
            'trackingFeed' => Order::trackingFeed($orderId),
            'history'      => Order::history($orderId),
            'substitution' => \App\Models\SubstitutionRequest::latestForOrder($orderId),
        ]);
    }

    public function confirmAvailability(): void
    {
        Auth::requireRole('customer');

        if (!verify_csrf_token($_POST['_token'] ?? null)) {
            Flash::set('error', 'Invalid request token.');
            redirect(route_url('dashboard'));
        }

        try {
            $this->orderService->confirmAvailability((int) $_POST['order_id'], (int) Auth::id());
            Flash::set('success', 'Your availability was confirmed for delivery.');
        } catch (Throwable) {
            Flash::set('error', 'Could not confirm availability.');
        }

        redirect(route_url('order-show', ['id' => (int) $_POST['order_id']]));
    }

    public function respondToSubstitution(): void
    {
        Auth::requireRole('customer');

        if (!verify_csrf_token($_POST['_token'] ?? null)) {
            Flash::set('error', 'Invalid request token.');
            redirect(route_url('dashboard'));
        }

        try {
            $decision = $_POST['decision'] === 'approved' ? 'approved' : 'rejected';
            $this->orderService->respondToSubstitution((int) $_POST['order_id'], (int) Auth::id(), $decision);
            Flash::set('success', 'Your substitution decision has been saved.');
        } catch (Throwable) {
            Flash::set('error', 'Could not save your substitution response.');
        }

        redirect(route_url('order-show', ['id' => (int) $_POST['order_id']]));
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    /**
     * Split cart lines into [available, unavailable].
     */
    private function splitByAvailability(array $cartLines): array
    {
        $available   = [];
        $unavailable = [];

        foreach ($cartLines as $line) {
            $av = $line['product']['availability'] ?? 'available';
            $st = (int) ($line['product']['stock'] ?? 0);

            if ($av === 'out_of_stock' || $st < 1) {
                $unavailable[] = $line;
            } else {
                $available[] = $line;
            }
        }

        return [$available, $unavailable];
    }

    private function canAccessOrder(array $order): bool
    {
        return Auth::hasRole('customer') && (int) $order['customer_id'] === (int) Auth::id();
    }

    private function normalizeOrderInput(array $payload): array
    {
        $handlingBadges = $payload['handling_badges'] ?? $payload['handlingIndicators'] ?? [];
        if (!is_array($handlingBadges)) {
            $handlingBadges = array_filter(array_map('trim', explode(',', (string) $handlingBadges)));
        }

        return [
            'item_name'            => $this->firstValue($payload, ['item_name', 'item', 'itemName']),
            'category'             => $this->firstValue($payload, ['category', 'category_name', 'product_category']),
            'quantity'             => $this->firstValue($payload, ['quantity', 'qty']),
            'sender_name'          => $this->firstValue($payload, ['sender_name', 'senderName']),
            'sender_phone'         => $this->firstValue($payload, ['sender_phone', 'senderPhone']),
            'receiver_name'        => $this->firstValue($payload, ['receiver_name', 'receiverName']),
            'receiver_phone'       => $this->firstValue($payload, ['receiver_phone', 'receiverPhone']),
            'pickup_address'       => $this->firstValue($payload, ['pickup_address', 'pickupAddress', 'pickup_location']),
            'delivery_address'     => $this->firstValue($payload, ['delivery_address', 'deliveryAddress', 'drop_address']),
            'special_instructions' => $this->firstValue($payload, ['special_instructions', 'instructions']),
            'handling_badges'      => $handlingBadges,
        ];
    }

    private function normalizeCheckoutInput(array $payload): array
    {
        $handlingBadges = $payload['handling_badges'] ?? [];
        if (!is_array($handlingBadges)) {
            $handlingBadges = array_filter(array_map('trim', explode(',', (string) $handlingBadges)));
        }

        return [
            'sender_name'          => trim((string) ($payload['sender_name']          ?? '')),
            'sender_phone'         => trim((string) ($payload['sender_phone']          ?? '')),
            'receiver_name'        => trim((string) ($payload['receiver_name']         ?? '')),
            'receiver_phone'       => trim((string) ($payload['receiver_phone']        ?? '')),
            'pickup_address'       => trim((string) ($payload['pickup_address']        ?? '')),
            'delivery_address'     => trim((string) ($payload['delivery_address']      ?? '')),
            'special_instructions' => trim((string) ($payload['special_instructions']  ?? '')),
            'handling_badges'      => $handlingBadges,
        ];
    }

    private function firstValue(array $payload, array $keys): string
    {
        foreach ($keys as $key) {
            if (!array_key_exists($key, $payload)) {
                continue;
            }

            $value = $payload[$key];
            if (is_array($value)) {
                $value = implode(', ', array_map('strval', $value));
            }

            return trim((string) $value);
        }

        return '';
    }
}
