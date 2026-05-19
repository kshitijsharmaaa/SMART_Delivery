<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Models\DriverLocation;
use App\Models\Order;

/**
 * LocationController — thin wrapper around location APIs for the page router.
 * The heavy lifting is done by /public/api/*.php endpoints (polled via fetch).
 * This controller handles the admin driver-map page.
 */
class LocationController
{
    public function adminMap(): void
    {
        Auth::requireRole('admin');

        $drivers = DriverLocation::allActive(10);

        render('admin/driver_map', [
            'title'   => 'Live Driver Map',
            'drivers' => $drivers,
        ]);
    }

    public function orderTrack(): void
    {
        Auth::requireLogin();

        $orderId = (int) ($_GET['order_id'] ?? 0);
        $order   = Order::findById($orderId);

        if (!$order) {
            \App\Core\Flash::set('error', 'Order not found.');
            redirect(route_url('dashboard'));
        }

        // Customers can only see their own orders
        $user = Auth::user();
        if ($user['role'] === 'customer' && (int) $order['customer_id'] !== (int) $user['id']) {
            \App\Core\Flash::set('error', 'You do not have permission to view this order.');
            redirect(route_url('dashboard'));
        }

        $driverLocation = DriverLocation::forOrder($orderId);
        $etaMinutes     = DriverLocation::estimatedMinutesRemaining($orderId);

        render('tracking/live', [
            'title'          => 'Live Tracking — ' . $order['order_number'],
            'order'          => $order,
            'driverLocation' => $driverLocation,
            'etaMinutes'     => $etaMinutes,
        ]);
    }
}
