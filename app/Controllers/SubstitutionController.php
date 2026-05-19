<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Flash;
use App\Models\Order;
use App\Models\Product;
use App\Models\SubstitutionRequest;
use App\Services\SubstitutionService;
use Throwable;

/**
 * SubstitutionController
 *
 * Handles:
 *   Admin  → GET  admin-substitution-suggest   (AJAX: suggest substitute products)
 *   Admin  → POST admin-substitution-create    (create a substitution request)
 *   Customer → POST substitution-respond       (accept one item / reject all)
 */
class SubstitutionController
{
    private SubstitutionService $service;

    public function __construct(?SubstitutionService $service = null)
    {
        $this->service = $service ?? new SubstitutionService();
    }

    // ── Admin: AJAX suggest substitutes ──────────────────────────────────────

    /**
     * GET ?page=admin-substitution-suggest&product_name=X&price=Y[&category_id=N]
     * Returns JSON list of in-stock substitute candidates.
     */
    public function suggestSubstitutes(): void
    {
        Auth::requireRole('admin');
        header('Content-Type: application/json');

        $productName = trim($_GET['product_name'] ?? '');
        $price       = (float) ($_GET['price']       ?? 0);
        $categoryId  = (int)   ($_GET['category_id'] ?? 0) ?: null;

        if ($productName === '') {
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
    }

    // ── Admin: create substitution request ───────────────────────────────────

    /**
     * POST ?page=admin-substitution-create
     * Expects:
     *   order_id, original_item, reason (optional),
     *   substitute_ids[] (product IDs, 0 = free text),
     *   substitute_names[] (names for free-text entries),
     *   substitute_prices[] (prices for free-text entries)
     */
    public function createRequest(): void
    {
        Auth::requireRole('admin');

        if (!verify_csrf_token($_POST['_token'] ?? null)) {
            Flash::set('error', 'Invalid request token.');
            redirect(route_url('admin-dashboard'));
        }

        $orderId      = (int) ($_POST['order_id']     ?? 0);
        $originalItem = trim($_POST['original_item']  ?? '');

        if ($orderId === 0 || $originalItem === '') {
            Flash::set('error', 'Order ID and original item name are required.');
            redirect(route_url('admin-dashboard'));
        }

        $substituteIds    = $_POST['substitute_ids']    ?? [];
        $substituteNames  = $_POST['substitute_names']  ?? [];
        $substitutePrices = $_POST['substitute_prices'] ?? [];

        // Must have at least one valid substitute
        $hasProduct = !empty(array_filter($substituteIds, fn($id) => (int)$id > 0));
        $hasText    = !empty(array_filter($substituteNames, fn($n) => trim($n) !== ''));

        if (!$hasProduct && !$hasText) {
            Flash::set('error', 'Please select or enter at least one substitute product.');
            redirect(route_url('admin-dashboard'));
        }

        try {
            $this->service->createRequest($orderId, (int) Auth::id(), [
                'original_item'    => $originalItem,
                'reason'           => trim($_POST['reason'] ?? ''),
                'substitute_ids'   => $substituteIds,
                'substitute_names' => $substituteNames,
                'substitute_prices'=> $substitutePrices,
            ]);
            Flash::set('success', 'Substitution request sent to the customer.');
        } catch (\InvalidArgumentException $e) {
            Flash::set('error', $e->getMessage());
        } catch (Throwable) {
            Flash::set('error', 'Could not create the substitution request. Please try again.');
        }

        redirect(route_url('admin-dashboard'));
    }

    // ── Customer: respond to request ─────────────────────────────────────────

    /**
     * POST ?page=substitution-respond
     * Expects: request_id, decision (accepted|rejected), chosen_item_id (when accepting)
     */
    public function respondToRequest(): void
    {
        Auth::requireRole('customer');

        if (!verify_csrf_token($_POST['_token'] ?? null)) {
            Flash::set('error', 'Invalid request token.');
            redirect(route_url('dashboard'));
        }

        $requestId    = (int)    ($_POST['request_id']    ?? 0);
        $decision     = trim($_POST['decision']           ?? '');
        $chosenItemId = (int)    ($_POST['chosen_item_id'] ?? 0);

        if ($requestId === 0 || !in_array($decision, ['accepted', 'rejected'], true)) {
            Flash::set('error', 'Invalid substitution response.');
            redirect(route_url('dashboard'));
        }

        if ($decision === 'accepted' && $chosenItemId === 0) {
            Flash::set('error', 'Please select a substitute product to accept.');
            redirect(route_url('dashboard'));
        }

        // Get order id for redirect
        $request = SubstitutionRequest::findById($requestId);
        $orderId  = $request ? (int) $request['order_id'] : 0;

        try {
            $this->service->respondToRequest(
                $requestId,
                (int) Auth::id(),
                $decision,
                $chosenItemId
            );

            if ($decision === 'accepted') {
                Flash::set('success', 'Substitution accepted! Your order has been updated.');
            } else {
                Flash::set('info', 'You rejected the substitution. Your order has been cancelled and a refund will be processed.');
            }
        } catch (\InvalidArgumentException $e) {
            Flash::set('error', $e->getMessage());
        } catch (Throwable) {
            Flash::set('error', 'Could not process your response. Please try again.');
        }

        if ($orderId > 0) {
            redirect(route_url('order-show', ['id' => $orderId]));
        } else {
            redirect(route_url('dashboard'));
        }
    }
}
