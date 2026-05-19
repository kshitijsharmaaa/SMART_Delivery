<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Flash;
use App\Models\Order;
use App\Services\OrderService;
use Throwable;

class DriverController
{
    private OrderService $orderService;

    public function __construct(?OrderService $orderService = null)
    {
        $this->orderService = $orderService ?? new OrderService();
    }

    public function dashboard(): void
    {
        Auth::requireRole('driver');

        render('driver/index', [
            'title'  => 'Driver Dashboard',
            'orders' => Order::listForDriver((int) Auth::id()),
        ]);
    }

    public function updateOrder(): void
    {
        Auth::requireRole('driver');

        if (!verify_csrf_token($_POST['_token'] ?? null)) {
            Flash::set('error', 'Invalid request token.');
            redirect(route_url('driver-dashboard'));
        }

        try {
            $this->orderService->updateOrderByDriver((int) $_POST['order_id'], (int) Auth::id(), [
                'status'               => trim($_POST['status'] ?? ''),
                'location_label'       => trim($_POST['location_label'] ?? ''),
                'latitude'             => trim($_POST['latitude'] ?? ''),
                'longitude'            => trim($_POST['longitude'] ?? ''),
                'note'                 => trim($_POST['note'] ?? ''),
                'delay_cause'          => trim($_POST['delay_cause'] ?? ''),
                'handling_badges'      => implode(', ', $_POST['handling_badges'] ?? []),
                'estimated_delivery_at'=> '',
            ]);
            Flash::set('success', 'Tracking update submitted.');
        } catch (Throwable) {
            Flash::set('error', 'Could not update the delivery.');
        }

        redirect(route_url('driver-dashboard'));
    }

    public function acceptOrder(): void
    {
        Auth::requireRole('driver');

        if (!verify_csrf_token($_POST['_token'] ?? null)) {
            Flash::set('error', 'Invalid request token.');
            redirect(route_url('driver-dashboard'));
        }

        $orderId  = (int) ($_POST['order_id'] ?? 0);
        $driverId = (int) Auth::id();

        $order = Order::findById($orderId);

        if (!$order || (int) $order['driver_id'] !== $driverId) {
            Flash::set('error', 'Order not found or not assigned to you.');
            redirect(route_url('driver-dashboard'));
        }

        if (!empty($order['driver_accepted'])) {
            Flash::set('error', 'You have already accepted this order.');
            redirect(route_url('driver-dashboard'));
        }

        try {
            Order::driverAccept($orderId, $driverId);
            Flash::set('success', 'Order accepted. Head to the pickup address.');
        } catch (Throwable) {
            Flash::set('error', 'Could not accept order.');
        }

        redirect(route_url('driver-dashboard'));
    }

    public function markPickedUp(): void
    {
        Auth::requireRole('driver');

        if (!verify_csrf_token($_POST['_token'] ?? null)) {
            Flash::set('error', 'Invalid request token.');
            redirect(route_url('driver-dashboard'));
        }

        $orderId  = (int) ($_POST['order_id'] ?? 0);
        $driverId = (int) Auth::id();
        $order    = Order::findById($orderId);

        if (!$order || (int) $order['driver_id'] !== $driverId) {
            Flash::set('error', 'Order not found or not assigned to you.');
            redirect(route_url('driver-dashboard'));
        }

        try {
            Order::driverPickUp($orderId, $driverId);
            Flash::set('success', 'Order marked as picked up. Proceed to delivery address.');
        } catch (Throwable) {
            Flash::set('error', 'Could not update pickup status.');
        }

        redirect(route_url('driver-dashboard'));
    }

    public function markDelivered(): void
    {
        Auth::requireRole('driver');

        if (!verify_csrf_token($_POST['_token'] ?? null)) {
            Flash::set('error', 'Invalid request token.');
            redirect(route_url('driver-dashboard'));
        }

        $orderId  = (int) ($_POST['order_id'] ?? 0);
        $driverId = (int) Auth::id();
        $order    = Order::findById($orderId);

        if (!$order || (int) $order['driver_id'] !== $driverId) {
            Flash::set('error', 'Order not found or not assigned to you.');
            redirect(route_url('driver-dashboard'));
        }

        try {
            $this->orderService->updateOrderByDriver($orderId, $driverId, [
                'status'               => 'Delivered',
                'location_label'       => trim($_POST['location_label'] ?? $order['delivery_address']),
                'latitude'             => (string) ($order['current_lat'] ?? ''),
                'longitude'            => (string) ($order['current_lng'] ?? ''),
                'note'                 => trim($_POST['note'] ?? 'Order delivered to customer.'),
                'delay_cause'          => '',
                'handling_badges'      => (string) ($order['handling_badges'] ?? ''),
                'estimated_delivery_at'=> '',
            ]);
            Flash::set('success', 'Order marked as delivered. Great job!');
        } catch (Throwable) {
            Flash::set('error', 'Could not mark order as delivered.');
        }

        redirect(route_url('driver-dashboard'));
    }
}
