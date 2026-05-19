<?php

declare(strict_types=1);

// Resolve project root reliably on all platforms (Windows XAMPP + Linux)
$_projectRoot = realpath(__DIR__ . '/../');
if (!$_projectRoot || !file_exists($_projectRoot . '/app/bootstrap.php')) {
    // Fallback: walk up from __DIR__ manually
    $_projectRoot = dirname(__DIR__);
}
require $_projectRoot . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'bootstrap.php';

use App\Controllers\AdminController;
use App\Controllers\AuthController;
use App\Controllers\CartController;
use App\Controllers\CatalogController;
use App\Controllers\CouponController;
use App\Controllers\DashboardController;
use App\Controllers\DriverController;
use App\Controllers\OrderController;
use App\Controllers\LocationController;
use App\Controllers\ProfileController;
use App\Controllers\SupportController;
use App\Controllers\SubstitutionController;

$page   = $_GET['page'] ?? 'home';
$method = $_SERVER['REQUEST_METHOD'];

// ── Central route-access guard ───────────────────────────────────────────────
// Define which route prefixes require which role.
// This is checked BEFORE controllers, so no controller can be bypassed.
$adminPages = [
    'admin-dashboard','admin-update-order','admin-request-substitution',
    'admin-products','admin-product-create','admin-product-store',
    'admin-product-edit','admin-product-update','admin-product-delete',
    'admin-product-availability','admin-image-refresh','admin-image-refresh-one',
    'admin-categories','admin-category-store','admin-category-update','admin-category-delete',
    'admin-tickets','admin-ticket-reply',
    'admin-drivers','admin-driver-create','admin-driver-store',
    'admin-driver-map',
    'admin-substitution-create', 'admin-substitution-suggest',
    'admin-coupons','admin-coupon-create','admin-coupon-store',
    'admin-coupon-edit','admin-coupon-update','admin-coupon-delete',
    'admin-coupon-toggle','admin-coupon-report',
];

$driverPages = [
    'driver-dashboard','driver-update-order','driver-accept-order',
    'driver-pickup-order','driver-deliver-order',
];

$customerPages = [
    'dashboard','notifications-read',
    'cart','cart-add','cart-update','cart-remove','cart-checkout',
    'cart-ajax-set','cart-ajax-count',
    'coupon-validate','coupon-remove',
    'order-create','order-show','availability-confirm','substitution-response',
    'substitution-respond',
    'support','support-store',
    'live-track',
    'profile','profile-update',
];

$_user = \App\Core\Auth::user();
$_role = $_user['role'] ?? null;

if (in_array($page, $adminPages, true)) {
    if (!$_user) {
        \App\Core\Flash::set('error', 'Please log in to continue.');
        header('Location: index.php?page=login');
        exit;
    }
    if ($_role !== 'admin') {
        \App\Core\Flash::set('error', 'You do not have permission to access that page.');
        header('Location: index.php?page=dashboard');
        exit;
    }
}

if (in_array($page, $driverPages, true)) {
    if (!$_user) {
        \App\Core\Flash::set('error', 'Please log in to continue.');
        header('Location: index.php?page=driver-login');
        exit;
    }
    if ($_role !== 'driver') {
        \App\Core\Flash::set('error', 'You do not have permission to access that page.');
        header('Location: index.php?page=dashboard');
        exit;
    }
}

if (in_array($page, $customerPages, true)) {
    if (!$_user) {
        \App\Core\Flash::set('error', 'Please log in to continue.');
        header('Location: index.php?page=login');
        exit;
    }
    if ($_role === 'admin') {
        // Admin should never use customer-facing pages
        header('Location: index.php?page=admin-dashboard');
        exit;
    }
    if ($_role === 'driver') {
        header('Location: index.php?page=driver-dashboard');
        exit;
    }
}
// ── End route guard ───────────────────────────────────────────────────────────

$authController      = new AuthController();
$dashboardController = new DashboardController();
$orderController     = new OrderController();
$adminController     = new AdminController();
$driverController    = new DriverController();
$catalogController   = new CatalogController();
$cartController      = new CartController();
$locationController  = new LocationController();
$supportController   = new SupportController();
$substitutionController = new SubstitutionController();
$profileController   = new ProfileController();
$couponController    = new CouponController();

switch ($page) {

    // ── Public ───────────────────────────────────────────────────────────────
    case 'home':
        $dashboardController->home();
        break;

    case 'catalog':
        $catalogController->index();
        break;

    // ── Auth ─────────────────────────────────────────────────────────────────
    case 'login':
        $method === 'POST' ? $authController->login() : $authController->showLogin();
        break;

    case 'driver-login':
        // GET  → show driver login page
        // POST → not used (OTP verify goes to driver-verify-otp)
        $authController->showDriverLogin();
        break;

    case 'send-otp':
        // AJAX POST only — returns JSON — handles both customer and driver roles
        $authController->sendOtp();
        break;

    case 'verify-otp':
        // Customer OTP form submit
        $authController->verifyOtp();
        break;

    case 'driver-verify-otp':
        // Driver OTP form submit
        $authController->verifyDriverOtp();
        break;

    case 'register':
        $method === 'POST' ? $authController->register() : $authController->showRegister();
        break;

    case 'logout':
        $authController->logout();
        break;

    // ── Customer Dashboard ───────────────────────────────────────────────────
    case 'dashboard':
        $dashboardController->dashboard();
        break;

    case 'notifications-read':
        $dashboardController->markNotificationsRead();
        break;

    // ── Customer Cart ────────────────────────────────────────────────────────
    case 'cart':
        $cartController->show();
        break;

    case 'cart-add':
        $cartController->add();
        break;

    case 'cart-update':
        $cartController->update();
        break;

    case 'cart-remove':
        $cartController->remove();
        break;

    case 'cart-ajax-set':
        $cartController->ajaxSet();
        break;

    case 'cart-ajax-count':
        $cartController->ajaxCount();
        break;

    // ── Coupon ───────────────────────────────────────────────────────────────
    case 'coupon-validate':
        $couponController->validate();
        break;

    case 'coupon-remove':
        $couponController->remove();
        break;

    case 'cart-checkout':
        $method === 'POST' ? $orderController->storeCheckout() : $orderController->checkout();
        break;

    // ── Customer Orders ──────────────────────────────────────────────────────
    case 'order-create':
        $method === 'POST' ? $orderController->store() : $orderController->create();
        break;

    case 'order-show':
        $orderController->show();
        break;

    case 'availability-confirm':
        $orderController->confirmAvailability();
        break;

    case 'substitution-response':    // legacy alias
        $orderController->respondToSubstitution();
        break;

    case 'substitution-respond':
        $substitutionController->respondToRequest();
        break;

    // ── Customer Support Tickets ─────────────────────────────────────────────
    case 'support':
        $supportController->index();
        break;

    case 'support-store':
        $supportController->store();
        break;

    // ── Customer Profile ──────────────────────────────────────────────────────
    case 'profile':
        $profileController->show();
        break;

    case 'profile-update':
        $profileController->update();
        break;

    // ── Admin ────────────────────────────────────────────────────────────────
    case 'admin-dashboard':
        $adminController->dashboard();
        break;

    case 'admin-update-order':
        $adminController->updateOrder();
        break;

    case 'admin-request-substitution':  // legacy alias
        $adminController->requestSubstitution();
        break;

    // ── Substitution (Admin) ─────────────────────────────────────────────────
    case 'admin-substitution-create':
        $substitutionController->createRequest();
        break;

    case 'admin-substitution-suggest':
        $substitutionController->suggestSubstitutes();
        break;

    // Admin — Products
    case 'admin-products':
        $adminController->productList();
        break;

    case 'admin-product-create':
        $adminController->productCreate();
        break;

    case 'admin-product-store':
        $adminController->productStore();
        break;

    case 'admin-product-edit':
        $adminController->productEdit();
        break;

    case 'admin-product-update':
        $adminController->productUpdate();
        break;

    case 'admin-product-delete':
        $adminController->productDelete();
        break;

    case 'admin-product-availability':
        $adminController->productAvailability();
        break;

    case 'admin-image-refresh':
        $adminController->imageRefreshBulk();
        break;

    case 'admin-image-refresh-one':
        $adminController->imageRefreshOne();
        break;


    // Admin — Categories
    case 'admin-categories':
        $adminController->categoryList();
        break;

    case 'admin-category-store':
        $adminController->categoryStore();
        break;

    case 'admin-category-update':
        $adminController->categoryUpdate();
        break;

    case 'admin-category-delete':
        $adminController->categoryDelete();
        break;

    // Admin — Support Tickets
    case 'admin-tickets':
        $adminController->ticketList();
        break;

    case 'admin-ticket-reply':
        $adminController->ticketReply();
        break;

    // Admin — Drivers
    case 'admin-drivers':
        $adminController->driverList();
        break;

    case 'admin-driver-create':
        $adminController->driverCreate();
        break;

    case 'admin-driver-store':
        $adminController->driverStore();
        break;

    // ── Admin — Coupons ───────────────────────────────────────────────────────
    case 'admin-coupons':
        $couponController->adminList();
        break;

    case 'admin-coupon-create':
        $couponController->adminCreate();
        break;

    case 'admin-coupon-store':
        $couponController->adminStore();
        break;

    case 'admin-coupon-edit':
        $couponController->adminEdit();
        break;

    case 'admin-coupon-update':
        $couponController->adminUpdate();
        break;

    case 'admin-coupon-delete':
        $couponController->adminDelete();
        break;

    case 'admin-coupon-toggle':
        $couponController->adminToggle();
        break;

    case 'admin-coupon-report':
        $couponController->adminReport();
        break;

    // ── Live Tracking ────────────────────────────────────────────────────────
    case 'live-track':
        $locationController->orderTrack();
        break;

    case 'admin-driver-map':
        $locationController->adminMap();
        break;

    // ── Driver ───────────────────────────────────────────────────────────────
    case 'driver-dashboard':
        $driverController->dashboard();
        break;

    case 'driver-update-order':
        $driverController->updateOrder();
        break;

    case 'driver-accept-order':
        $driverController->acceptOrder();
        break;

    case 'driver-pickup-order':
        $driverController->markPickedUp();
        break;

    case 'driver-deliver-order':
        $driverController->markDelivered();
        break;

    // ── Fallback ─────────────────────────────────────────────────────────────
    default:
        http_response_code(404);
        echo '<div style="font-family:sans-serif;padding:3rem;text-align:center;"><h1>404 — Page not found</h1><p><a href="index.php">Go home</a></p></div>';
        break;
}
