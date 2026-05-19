<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Flash;
use App\Models\Coupon;
use App\Services\CartService;
use App\Services\DeliveryFeeService;

class CouponController
{
    // ── AJAX: validate coupon (customer) ─────────────────────────────────────

    /**
     * POST index.php?page=coupon-validate
     * Body: { code, _token }
     * Returns JSON with discount breakdown
     */
    public function validate(): void
    {
        header('Content-Type: application/json');

        if (!Auth::check() || Auth::user()['role'] !== 'customer') {
            echo json_encode(['ok' => false, 'error' => '❌ Please log in first.']);
            exit;
        }

        $token = $_POST['_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        if (!verify_csrf_token($token)) {
            echo json_encode(['ok' => false, 'error' => '❌ Invalid request token.']);
            exit;
        }

        $code = strtoupper(trim($_POST['code'] ?? ''));
        if ($code === '') {
            echo json_encode(['ok' => false, 'error' => '❌ Please enter a coupon code.']);
            exit;
        }

        $userId  = (int) Auth::id();
        $user    = Auth::user();
        $cart    = new CartService();
        $lines   = $cart->lineItems();
        $subtotal = $cart->totalAmount();

        $result = Coupon::validate($code, $userId, $subtotal, $lines, $user);

        if (!$result['ok']) {
            echo json_encode(['ok' => false, 'error' => $result['error']]);
            exit;
        }

        $coupon   = $result['coupon'];
        $discount = $result['discount'];

        $feeService  = new DeliveryFeeService();
        $isFreeDel   = $coupon['type'] === 'free_delivery';
        $deliveryFee = $isFreeDel ? 0.0 : $feeService->calculate($subtotal);
        $grandTotal  = max(0.0, $subtotal - $discount + $deliveryFee);

        // Store in session so storeCheckout can read it without re-validating
        $_SESSION['applied_coupon'] = [
            'code'         => $coupon['code'],
            'coupon_id'    => (int)$coupon['id'],
            'type'         => $coupon['type'],
            'discount'     => $discount,
            'is_free_del'  => $isFreeDel,
            'label'        => Coupon::summaryLabel($coupon),
        ];

        echo json_encode([
            'ok'          => true,
            'code'        => $coupon['code'],
            'label'       => Coupon::summaryLabel($coupon),
            'description' => $coupon['description'],
            'discount'    => $discount,
            'isFreeDel'   => $isFreeDel,
            'subtotal'    => $subtotal,
            'deliveryFee' => $deliveryFee,
            'grandTotal'  => $grandTotal,
        ]);
        exit;
    }

    /** POST index.php?page=coupon-remove — clear session coupon */
    public function remove(): void
    {
        header('Content-Type: application/json');
        if (!Auth::check()) {
            echo json_encode(['ok' => false]);
            exit;
        }
        $token = $_POST['_token'] ?? '';
        if (!verify_csrf_token($token)) {
            echo json_encode(['ok' => false]);
            exit;
        }
        unset($_SESSION['applied_coupon']);

        $cart        = new CartService();
        $subtotal    = $cart->totalAmount();
        $feeService  = new DeliveryFeeService();
        $deliveryFee = $feeService->calculate($subtotal);

        echo json_encode([
            'ok'          => true,
            'subtotal'    => $subtotal,
            'deliveryFee' => $deliveryFee,
            'grandTotal'  => $subtotal + $deliveryFee,
            'isFreeDelivery' => $feeService->isFree($subtotal),
        ]);
        exit;
    }

    // ── Admin CRUD ────────────────────────────────────────────────────────────

    public function adminList(): void
    {
        Auth::requireRole('admin');
        render('admin/coupons/index', [
            'title'   => 'Manage Coupons',
            'coupons' => Coupon::all(),
        ]);
    }

    public function adminCreate(): void
    {
        Auth::requireRole('admin');
        render('admin/coupons/create', ['title' => 'Create Coupon']);
    }

    public function adminStore(): void
    {
        Auth::requireRole('admin');
        if (!verify_csrf_token($_POST['_token'] ?? null)) {
            Flash::set('error', 'Invalid token.');
            redirect(route_url('admin-coupons'));
        }

        $code = strtoupper(trim($_POST['code'] ?? ''));
        if ($code === '' || Coupon::findByCode($code)) {
            Flash::set('error', 'Coupon code is empty or already exists.');
            redirect(route_url('admin-coupon-create'));
        }

        try {
            Coupon::create($_POST);
            Flash::set('success', 'Coupon ' . $code . ' created successfully.');
        } catch (\Throwable $e) {
            Flash::set('error', 'Could not create coupon: ' . $e->getMessage());
        }
        redirect(route_url('admin-coupons'));
    }

    public function adminEdit(): void
    {
        Auth::requireRole('admin');
        $id     = (int)($_GET['id'] ?? 0);
        $coupon = Coupon::findById($id);
        if (!$coupon) {
            Flash::set('error', 'Coupon not found.');
            redirect(route_url('admin-coupons'));
        }
        render('admin/coupons/edit', ['title' => 'Edit Coupon', 'coupon' => $coupon]);
    }

    public function adminUpdate(): void
    {
        Auth::requireRole('admin');
        $id = (int)($_POST['id'] ?? 0);
        if (!verify_csrf_token($_POST['_token'] ?? null)) {
            Flash::set('error', 'Invalid token.');
            redirect(route_url('admin-coupons'));
        }
        try {
            Coupon::update($id, $_POST);
            Flash::set('success', 'Coupon updated.');
        } catch (\Throwable) {
            Flash::set('error', 'Could not update coupon.');
        }
        redirect(route_url('admin-coupons'));
    }

    public function adminToggle(): void
    {
        Auth::requireRole('admin');
        if (!verify_csrf_token($_POST['_token'] ?? null)) {
            Flash::set('error', 'Invalid token.');
            redirect(route_url('admin-coupons'));
        }
        Coupon::toggleActive((int)($_POST['id'] ?? 0));
        Flash::set('success', 'Coupon status updated.');
        redirect(route_url('admin-coupons'));
    }

    public function adminDelete(): void
    {
        Auth::requireRole('admin');
        if (!verify_csrf_token($_POST['_token'] ?? null)) {
            Flash::set('error', 'Invalid token.');
            redirect(route_url('admin-coupons'));
        }
        Coupon::delete((int)($_POST['id'] ?? 0));
        Flash::set('success', 'Coupon deleted.');
        redirect(route_url('admin-coupons'));
    }

    public function adminReport(): void
    {
        Auth::requireRole('admin');
        $id     = (int)($_GET['id'] ?? 0);
        $coupon = Coupon::findById($id);
        if (!$coupon) {
            Flash::set('error', 'Coupon not found.');
            redirect(route_url('admin-coupons'));
        }
        render('admin/coupons/report', [
            'title'   => 'Coupon Usage Report',
            'coupon'  => $coupon,
            'usages'  => Coupon::usageReport($id),
            'totalUses' => Coupon::totalUseCount($id),
        ]);
    }
}
