<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Flash;
use App\Models\Category;
use App\Models\Notification;
use App\Models\Order;
use App\Models\Product;

class DashboardController
{
    public function home(): void
    {
        if (Auth::check()) {
            redirect(route_url('dashboard'));
        }

        render('home', [
            'title'            => config('app_name'),
            'categories'       => Category::all(),
            'featuredProducts' => Product::featured(8),
        ]);
    }

    public function dashboard(): void
    {
        Auth::requireLogin();

        // Strict role routing — admins and drivers never land here
        if (Auth::hasRole('admin')) {
            redirect(route_url('admin-dashboard'));
        }

        if (Auth::hasRole('driver')) {
            redirect(route_url('driver-dashboard'));
        }

        $user          = Auth::user();
        $orders        = Order::listByCustomer((int) $user['id']);
        $notifications = Notification::listForUser((int) $user['id']);
        $activeOrders  = array_filter($orders, static fn(array $o): bool => $o['status'] !== 'Delivered');

        // Smart features
        $frequentProducts = Order::getFrequentProductsByUser((int) $user['id'], 8);
        $healthyProducts  = Product::healthyUnderPrice(500, 8);
        $activeEvent      = self::detectActiveEvent();
        $eventProducts    = $activeEvent ? Product::eventProducts($activeEvent['tag'], 8) : [];
        $isBirthday       = \App\Models\User::isBirthday($user);

        render('dashboard/index', [
            'title'            => 'My Dashboard',
            'orders'           => $orders,
            'activeOrderCount' => count($activeOrders),
            'notifications'    => $notifications,
            'categories'       => array_slice(Category::all(), 0, 10),
            'featuredProducts' => Product::featured(8),
            'frequentProducts' => $frequentProducts,
            'healthyProducts'  => $healthyProducts,
            'eventProducts'    => $eventProducts,
            'activeEvent'      => $activeEvent,
            'isBirthday'       => $isBirthday,
            'currentUser'      => $user,
        ]);
    }

    public function markNotificationsRead(): void
    {
        Auth::requireLogin();
        // Only customers have a notification panel
        Auth::requireRole('customer');
        Notification::markAllRead((int) Auth::id());
        Flash::set('success', 'Notifications marked as read.');
        redirect(route_url('dashboard'));
    }

    /**
     * Detect the current seasonal/event based on today's date.
     * Returns ['tag' => '...', 'label' => '...', 'emoji' => '...'] or null.
     */
    private static function detectActiveEvent(): ?array
    {
        $md = (int) date('md'); // e.g. 1025 for 25 Oct

        // Diwali window: Oct 15 – Nov 10
        if ($md >= 1015 && $md <= 1110) {
            return ['tag' => 'diwali', 'label' => 'Diwali', 'emoji' => '🪔'];
        }
        // Christmas: Dec 20 – Dec 26
        if ($md >= 1220 && $md <= 1226) {
            return ['tag' => 'christmas', 'label' => 'Christmas', 'emoji' => '🎄'];
        }
        // New Year: Dec 28 – Jan 2
        if ($md >= 1228 || $md <= 102) {
            return ['tag' => 'new_year', 'label' => 'New Year', 'emoji' => '🎉'];
        }
        // Holi: March 10 – March 30
        if ($md >= 310 && $md <= 330) {
            return ['tag' => 'holi', 'label' => 'Holi', 'emoji' => '🎨'];
        }

        return null;
    }
}
