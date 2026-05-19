<?php

namespace App\Services;

use App\Core\Database;
use App\Models\Notification;
use App\Models\Order;
use App\Models\Product;
use App\Models\SubstitutionRequest;
use App\Models\User;
use Throwable;

/**
 * SubstitutionService
 *
 * Handles all business logic for the product substitution flow:
 *   Admin creates a request → customer approves/rejects →
 *   order item updated or item/order cancelled.
 */
class SubstitutionService
{
    // ── Admin: create substitution request ───────────────────────────────────

    /**
     * Admin creates a substitution request for an order.
     *
     * $data = [
     *   'original_item'  => string          (item name)
     *   'reason'         => string|null
     *   'substitute_ids' => int[]            (product IDs; required at least 1)
     *   'substitute_names' => string[]       (free-text, used if product_id == 0)
     *   'substitute_prices' => float[]
     * ]
     */
    public function createRequest(int $orderId, int $adminId, array $data): int
    {
        $order = Order::findById($orderId);
        if (!$order) {
            throw new \RuntimeException('Order not found.');
        }

        if (empty($data['substitute_ids']) && empty($data['substitute_names'])) {
            throw new \InvalidArgumentException('At least one substitute product is required.');
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            // 1. Create the request row
            $requestId = SubstitutionRequest::create(
                $orderId,
                trim($data['original_item']),
                trim($data['reason'] ?? ''),
                $adminId
            );

            // 2. Attach substitute items
            $substituteIds    = (array) ($data['substitute_ids']    ?? []);
            $substituteNames  = (array) ($data['substitute_names']  ?? []);
            $substitutePrices = (array) ($data['substitute_prices'] ?? []);

            foreach ($substituteIds as $index => $productId) {
                $productId = (int) $productId;
                if ($productId > 0) {
                    $product = Product::findById($productId);
                    if (!$product) {
                        continue;
                    }
                    SubstitutionRequest::addItem(
                        $requestId,
                        $product['name'],
                        (float) $product['price'],
                        $productId,
                        $product['image_url'] ?? null,
                        $product['category_name'] ?? null,
                        $index
                    );
                } else {
                    // Free-text option
                    $name  = trim($substituteNames[$index] ?? '');
                    $price = (float) ($substitutePrices[$index] ?? 0);
                    if ($name !== '') {
                        SubstitutionRequest::addItem(
                            $requestId,
                            $name,
                            $price,
                            null,
                            null,
                            null,
                            $index
                        );
                    }
                }
            }

            // Handle free-text only mode (no product IDs passed at all)
            if (empty($substituteIds)) {
                foreach ($substituteNames as $index => $name) {
                    $name  = trim($name);
                    $price = (float) ($substitutePrices[$index] ?? 0);
                    if ($name !== '') {
                        SubstitutionRequest::addItem(
                            $requestId,
                            $name,
                            $price,
                            null,
                            null,
                            null,
                            $index
                        );
                    }
                }
            }

            // 3. Mark order substitution_status = 'pending'
            Order::updateOrder($orderId, [
                'substitution_status'         => 'pending',
                'substitution_original_item'  => trim($data['original_item']),
                'substitution_suggested_item' => '', // multi-item — cleared
            ]);

            // 4. History + notifications
            Order::addHistory(
                $orderId,
                'substitution_requested',
                'Admin requested substitution approval from customer. Original item: ' . trim($data['original_item']),
                $adminId
            );
            Notification::create(
                (int) $order['customer_id'],
                $orderId,
                '⚠️ Action needed: Substitution request',
                'An item in your order is unavailable. Please review and accept or reject the substitute options.'
            );

            $pdo->commit();
            return $requestId;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    // ── Customer: respond to substitution ────────────────────────────────────

    /**
     * Customer accepts one substitute item or rejects all.
     *
     * $decision = 'accepted' | 'rejected'
     * $chosenItemId = int (required when accepted), 0 = none
     */
    public function respondToRequest(
        int $requestId,
        int $customerId,
        string $decision,
        int $chosenItemId = 0
    ): void {
        $request = SubstitutionRequest::findById($requestId);
        if (!$request) {
            throw new \RuntimeException('Substitution request not found.');
        }
        if ($request['status'] !== 'pending') {
            throw new \RuntimeException('This substitution request has already been responded to.');
        }

        $order = Order::findById((int) $request['order_id']);
        if (!$order || (int) $order['customer_id'] !== $customerId) {
            throw new \RuntimeException('Order not found or permission denied.');
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            if ($decision === 'accepted') {
                // Validate the chosen item belongs to this request
                $items = SubstitutionRequest::itemsForRequest($requestId);
                $chosenItem = null;
                foreach ($items as $item) {
                    if ((int) $item['id'] === $chosenItemId) {
                        $chosenItem = $item;
                        break;
                    }
                }
                if (!$chosenItem) {
                    throw new \InvalidArgumentException('Invalid substitute item selected.');
                }

                // Record response
                SubstitutionRequest::recordResponse($requestId, $chosenItemId, 'accepted');

                // Update order: replace item_name and update status
                Order::updateOrder((int) $order['id'], [
                    'item_name'                   => $chosenItem['product_name'],
                    'substitution_status'         => 'approved',
                    'substitution_suggested_item' => $chosenItem['product_name'],
                    'status'                      => 'Substitution Approved',
                ]);

                // Decrement product stock if product_id is known
                if (!empty($chosenItem['product_id'])) {
                    $this->decrementStock((int) $chosenItem['product_id']);
                }

                Order::addHistory(
                    (int) $order['id'],
                    'substitution_approved',
                    'Customer accepted substitute: ' . $chosenItem['product_name'],
                    $customerId
                );

                $notifTitle = '✅ Substitution accepted';
                $notifMsg   = 'Customer accepted the substitute: ' . $chosenItem['product_name'];
            } else {
                // Customer rejected all substitutes → cancel item / order
                SubstitutionRequest::recordResponse($requestId, null, 'rejected');

                Order::updateOrder((int) $order['id'], [
                    'substitution_status' => 'rejected',
                    'status'              => 'Cancelled by User',
                ]);

                // Trigger refund placeholder
                $this->triggerRefund($order);

                Order::addHistory(
                    (int) $order['id'],
                    'substitution_rejected',
                    'Customer rejected all substitutes. Order cancelled and refund triggered.',
                    $customerId
                );

                $notifTitle = '❌ Substitution rejected — order cancelled';
                $notifMsg   = 'Customer rejected all substitutes. Order has been cancelled.';
            }

            // Notify admin and driver
            $admin = User::firstByRole('admin');
            if ($admin) {
                Notification::create((int) $admin['id'], (int) $order['id'], $notifTitle, $notifMsg);
            }
            if (!empty($order['driver_id'])) {
                Notification::create((int) $order['driver_id'], (int) $order['id'], $notifTitle, $notifMsg);
            }

            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function decrementStock(int $productId): void
    {
        try {
            Database::connection()->prepare(
                "UPDATE products
                 SET stock = GREATEST(0, stock - 1),
                     availability = CASE WHEN stock - 1 <= 0 THEN 'out_of_stock' ELSE availability END
                 WHERE id = :id"
            )->execute(['id' => $productId]);
        } catch (\PDOException) {
            // Non-fatal: stock tracking failure should not break substitution flow
        }
    }

    /**
     * Refund logic placeholder.
     * Replace with actual payment gateway reversal when payment is integrated.
     */
    private function triggerRefund(array $order): void
    {
        // TODO: integrate with payment gateway (Razorpay / Stripe refund API)
        // For now, log the intent in delivery_history.
        Order::addHistory(
            (int) $order['id'],
            'refund_initiated',
            'Refund triggered for cancelled substitution order. '
                . ($order['grand_total'] ? 'Amount: ₹' . number_format((float) $order['grand_total'], 2) : ''),
            null
        );
    }
}
