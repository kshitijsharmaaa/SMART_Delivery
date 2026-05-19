<?php

namespace App\Services;

use App\Core\Database;
use App\Models\Notification;
use App\Models\Order;
use App\Models\User;
use Throwable;

class OrderService
{
    private FreshnessService $freshnessService;
    private DelayReasonService $delayReasonService;
    private TrackingService $trackingService;

    public function __construct(
        ?FreshnessService $freshnessService = null,
        ?DelayReasonService $delayReasonService = null,
        ?TrackingService $trackingService = null,
    ) {
        $this->freshnessService   = $freshnessService   ?? new FreshnessService();
        $this->delayReasonService = $delayReasonService ?? new DelayReasonService();
        $this->trackingService    = $trackingService    ?? new TrackingService();
    }

    public function createOrder(int $customerId, array $data): int
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $driver         = User::firstByRole('driver');
            $status         = 'Order Confirmed';
            $point          = $this->trackingService->pointForStatus($status);
            $freshnessScore = $this->freshnessService->score(
                $data['category'],
                (int) $data['quantity'],
                $data['item_name']
            );

            // ── FIX: store the customer's destination coordinates ──────────
            // delivery_lat / delivery_lng come from the checkout form (browser
            // geolocation or a geocoded address).  They default to null when
            // the customer did not share their location — the map will still
            // show the warehouse marker and the address text label.
            $deliveryLat = isset($data['delivery_lat']) && $data['delivery_lat'] !== ''
                ? (float) $data['delivery_lat'] : null;
            $deliveryLng = isset($data['delivery_lng']) && $data['delivery_lng'] !== ''
                ? (float) $data['delivery_lng'] : null;
            // ────────────────────────────────────────────────────────────────

            $orderId = Order::create([
                'order_number'          => 'SGD-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6)),
                'customer_id'           => $customerId,
                'driver_id'             => $driver['id'] ?? null,
                'item_name'             => $data['item_name'],
                'category'              => $data['category'],
                'quantity'              => (int) $data['quantity'],
                'freshness_score'       => $freshnessScore,
                'sender_name'           => $data['sender_name'],
                'sender_phone'          => $data['sender_phone'],
                'receiver_name'         => $data['receiver_name'],
                'receiver_phone'        => $data['receiver_phone'],
                'pickup_address'        => $data['pickup_address'],
                'delivery_address'      => $data['delivery_address'],
                'special_instructions'  => $data['special_instructions'],
                'status'                => $status,
                'customer_available'    => 0,
                'handling_badges'       => $data['handling_badges'],
                'unavailable_items_handled' => $data['unavailable_items_handled'] ?? null,
                'delay_cause'           => null,
                'delay_reason'          => null,
                // current_lat/lng = driver/warehouse position (changes as driver moves)
                'current_lat'           => $point['latitude'],
                'current_lng'           => $point['longitude'],
                'current_location_label'=> $point['location_label'],
                // delivery_lat/lng = customer destination (fixed at order time)
                'delivery_lat'          => $deliveryLat,
                'delivery_lng'          => $deliveryLng,
                'estimated_delivery_at' => $this->trackingService->estimatedDeliveryTime($data['category']),
                'delivered_at'          => null,
            ]);

            Order::addTrackingUpdate($orderId, [
                'status'         => $status,
                'location_label' => $point['location_label'],
                'latitude'       => $point['latitude'],
                'longitude'      => $point['longitude'],
                'note'           => 'Order was created successfully and entered the tracking workflow.',
                'created_by'     => $customerId,
            ]);

            Order::addHistory($orderId, 'order_created', 'Order placed by customer and queued for processing.', $customerId);
            Notification::create($customerId, $orderId, 'Order placed successfully', 'Your order has been created and tracking is now active.');

            $admin = User::firstByRole('admin');
            if ($admin) {
                Notification::create($admin['id'], $orderId, 'New order received', 'A new customer order requires monitoring in the admin panel.');
            }
            if ($driver) {
                Notification::create($driver['id'], $orderId, 'Order assigned to you', 'A new delivery has been assigned to your driver dashboard.');
            }

            $pdo->commit();
            return $orderId;
        } catch (Throwable $exception) {
            $pdo->rollBack();
            throw $exception;
        }
    }

    public function updateOrderByAdmin(int $orderId, int $adminId, array $data): void
    {
        $this->applyOperationalUpdate($orderId, $adminId, $data, true);
    }

    public function updateOrderByDriver(int $orderId, int $driverId, array $data): void
    {
        $this->applyOperationalUpdate($orderId, $driverId, $data, false);
    }

    private function applyOperationalUpdate(int $orderId, int $actorId, array $data, bool $canAssignDriver): void
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $order = Order::findById($orderId);
            if (!$order) {
                throw new \RuntimeException('Order not found.');
            }

            $status    = $data['status'] ?: $order['status'];
            $point     = $this->trackingService->pointForStatus($status);
            $location  = $data['location_label'] ?: $point['location_label'];

            // For manual overrides the admin may pass explicit coords;
            // otherwise fall back to the warehouse origin from TrackingService.
            $latitude  = $data['latitude']  !== '' ? (float) $data['latitude']  : (float) $point['latitude'];
            $longitude = $data['longitude'] !== '' ? (float) $data['longitude'] : (float) $point['longitude'];

            $delayCause  = $data['delay_cause'] ?: null;
            $delayReason = $status === 'Delayed'
                ? $this->delayReasonService->generate($delayCause ?: 'traffic', $location)
                : null;

            $updateData = [
                'status'                 => $status,
                'handling_badges'        => $data['handling_badges'],
                'delay_cause'            => $delayCause,
                'delay_reason'           => $delayReason,
                'current_lat'            => $latitude,
                'current_lng'            => $longitude,
                'current_location_label' => $location,
            ];

            if (!empty($data['estimated_delivery_at'])) {
                $updateData['estimated_delivery_at'] = $data['estimated_delivery_at'];
            }

            if ($status === 'Delivered') {
                $updateData['delivered_at'] = date('Y-m-d H:i:s');
            }

            if ($canAssignDriver && !empty($data['driver_id'])) {
                $updateData['driver_id'] = (int) $data['driver_id'];
            }

            Order::updateOrder($orderId, $updateData);
            Order::addTrackingUpdate($orderId, [
                'status'         => $status,
                'location_label' => $location,
                'latitude'       => $latitude,
                'longitude'      => $longitude,
                'note'           => $data['note'] ?: 'Tracking update added.',
                'created_by'     => $actorId,
            ]);

            $historyText = $data['note']
                ? $status . ': ' . $data['note']
                : 'Order moved to "' . $status . '" stage.';
            Order::addHistory($orderId, 'status_update', $historyText, $actorId);

            Notification::create((int) $order['customer_id'], $orderId, 'Delivery update', 'Your order is now marked as "' . $status . '".');

            if (!empty($data['driver_id']) && $canAssignDriver) {
                Notification::create((int) $data['driver_id'], $orderId, 'Order assigned', 'An admin assigned this order to your route.');
            }

            $pdo->commit();
        } catch (Throwable $exception) {
            $pdo->rollBack();
            throw $exception;
        }
    }

    public function requestSubstitution(int $orderId, int $adminId, array $data): void
    {
        $order = Order::findById($orderId);
        if (!$order) {
            throw new \RuntimeException('Order not found.');
        }

        Order::createSubstitutionRequest($orderId, $data);
        Order::updateOrder($orderId, [
            'substitution_status'           => 'pending',
            'substitution_original_item'    => $data['original_item'],
            'substitution_suggested_item'   => $data['suggested_item'],
        ]);
        Order::addHistory($orderId, 'substitution_requested', 'Customer approval requested for a suggested substitute item.', $adminId);
        Notification::create((int) $order['customer_id'], $orderId, 'Substitution approval needed', 'Please approve or reject the suggested substitute item.');
    }

    public function respondToSubstitution(int $orderId, int $customerId, string $decision): void
    {
        $status = $decision === 'approved' ? 'approved' : 'rejected';
        $order  = Order::findById($orderId);

        if (!$order || (int) $order['customer_id'] !== $customerId) {
            throw new \RuntimeException('Order not found.');
        }

        Order::respondToSubstitution($orderId, $status);
        Order::updateOrder($orderId, ['substitution_status' => $status]);
        Order::addHistory($orderId, 'substitution_' . $status, 'Customer ' . $status . ' the suggested substitute item.', $customerId);

        if (!empty($order['driver_id'])) {
            Notification::create((int) $order['driver_id'], $orderId, 'Substitution response', 'Customer ' . $status . ' the substitution request.');
        }

        $admin = User::firstByRole('admin');
        if ($admin) {
            Notification::create($admin['id'], $orderId, 'Substitution response', 'The customer ' . $status . ' the substitution request.');
        }
    }

    public function confirmAvailability(int $orderId, int $customerId): void
    {
        $order = Order::findById($orderId);
        if (!$order || (int) $order['customer_id'] !== $customerId) {
            throw new \RuntimeException('Order not found.');
        }

        Order::updateOrder($orderId, ['customer_available' => 1]);
        Order::addHistory($orderId, 'availability_confirmed', 'Customer confirmed availability for final delivery.', $customerId);

        if (!empty($order['driver_id'])) {
            Notification::create((int) $order['driver_id'], $orderId, 'Customer available', 'The customer confirmed availability for final delivery.');
        }
    }
}
