<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Flash;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\SupportTicket;
use App\Models\User;
use App\Services\DeliveryFeeService;
use App\Services\ImageService;
use App\Services\OrderService;
use Throwable;

class AdminController
{
    private OrderService $orderService;

    public function __construct(?OrderService $orderService = null)
    {
        $this->orderService = $orderService ?? new OrderService();
    }

    // ── Dashboard ─────────────────────────────────────────────────────────────

    public function dashboard(): void
    {
        Auth::requireRole('admin');

        render('admin/index', [
            'title'          => 'Admin Dashboard',
            'orders'         => Order::listForAdmin(),
            'stats'          => Order::dashboardStats(),
            'drivers'        => User::allByRole('driver'),
            'openTickets'    => SupportTicket::countOpen(),
            'totalRevenue'   => Order::totalRevenue(),
            'outOfStock'     => Product::outOfStockCount(),
            'todayBirthdays' => User::todayBirthdays(),
            'todayOrders'    => Order::todayOrderCount(),
        ]);
    }

    // ── Order management ─────────────────────────────────────────────────────

    public function updateOrder(): void
    {
        Auth::requireRole('admin');

        if (!verify_csrf_token($_POST['_token'] ?? null)) {
            Flash::set('error', 'Invalid request token.');
            redirect(route_url('admin-dashboard'));
        }

        try {
            $estimated = trim($_POST['estimated_delivery_at'] ?? '');
            $this->orderService->updateOrderByAdmin((int) $_POST['order_id'], (int) Auth::id(), [
                'status'               => trim($_POST['status'] ?? ''),
                'driver_id'            => trim($_POST['driver_id'] ?? ''),
                'location_label'       => trim($_POST['location_label'] ?? ''),
                'latitude'             => trim($_POST['latitude'] ?? ''),
                'longitude'            => trim($_POST['longitude'] ?? ''),
                'note'                 => trim($_POST['note'] ?? ''),
                'delay_cause'          => trim($_POST['delay_cause'] ?? ''),
                'handling_badges'      => implode(', ', $_POST['handling_badges'] ?? []),
                'estimated_delivery_at'=> $estimated !== '' ? date('Y-m-d H:i:s', strtotime($estimated)) : '',
            ]);
            Flash::set('success', 'Order updated successfully.');
        } catch (Throwable) {
            Flash::set('error', 'Could not update the order.');
        }

        redirect(route_url('admin-dashboard'));
    }

    public function requestSubstitution(): void
    {
        Auth::requireRole('admin');

        if (!verify_csrf_token($_POST['_token'] ?? null)) {
            Flash::set('error', 'Invalid request token.');
            redirect(route_url('admin-dashboard'));
        }

        try {
            $this->orderService->requestSubstitution((int) $_POST['order_id'], (int) Auth::id(), [
                'original_item'  => trim($_POST['original_item'] ?? ''),
                'suggested_item' => trim($_POST['suggested_item'] ?? ''),
                'reason'         => trim($_POST['reason'] ?? ''),
            ]);
            Flash::set('success', 'Substitution request sent to the customer.');
        } catch (Throwable) {
            Flash::set('error', 'Could not create the substitution request.');
        }

        redirect(route_url('admin-dashboard'));
    }

    // ── Product management ───────────────────────────────────────────────────

    public function productList(): void
    {
        Auth::requireRole('admin');

        $query      = trim($_GET['q']           ?? '');
        $categoryId = (int) ($_GET['category_id'] ?? 0);
        $avail      = trim($_GET['availability']  ?? '');
        $priceMin   = (float) ($_GET['price_min'] ?? 0);
        $priceMax   = (float) ($_GET['price_max'] ?? 0);
        $sort       = trim($_GET['sort']          ?? 'newest');
        $page       = max(1, (int) ($_GET['pno']  ?? 1));   // 'pno' avoids collision with route 'page' param
        $perPage    = 20;

        $products   = Product::adminSearch($query, $categoryId, $avail, $priceMin, $priceMax, $sort, $page, $perPage);
        $totalCount = Product::adminSearchCount($query, $categoryId, $avail, $priceMin, $priceMax);
        $totalPages = (int) ceil($totalCount / $perPage);

        render('admin/products/index', [
            'title'       => 'Manage Products',
            'products'    => $products,
            'categories'  => Category::all(),
            'search'      => [
                'q'            => $query,
                'category_id'  => $categoryId,
                'availability' => $avail,
                'price_min'    => $priceMin,
                'price_max'    => $priceMax,
                'sort'         => $sort,
                'page'         => $page,
                'total_pages'  => $totalPages,
                'total_count'  => $totalCount,
            ],
        ]);
    }

    public function productCreate(): void
    {
        Auth::requireRole('admin');
        render('admin/products/create', [
            'title'      => 'Add New Product',
            'categories' => Category::all(),
        ]);
    }

    public function productStore(): void
    {
        Auth::requireRole('admin');

        if (!verify_csrf_token($_POST['_token'] ?? null)) {
            Flash::set('error', 'Invalid request token.');
            redirect(route_url('admin-products'));
        }

        $name = trim($_POST['name'] ?? '');
        if ($name === '') {
            Flash::set('error', 'Product name is required.');
            redirect(route_url('admin-product-create'));
        }

        try {
            Product::create([
                'name'         => $name,
                'description'  => trim($_POST['description'] ?? ''),
                'price'        => (float) ($_POST['price'] ?? 0),
                'category_id'  => (int) ($_POST['category_id'] ?? 0),
                'stock'        => (int) ($_POST['stock'] ?? 0),
                'image_url'    => trim($_POST['image_url'] ?? '') ?: null,
                'availability' => $_POST['availability'] === 'out_of_stock' ? 'out_of_stock' : 'available',
                'expiry_date'  => trim($_POST['expiry_date'] ?? '') ?: null,
                'health_tags'  => trim($_POST['health_tags'] ?? '') ?: null,
                'event_tag'    => trim($_POST['event_tag']   ?? '') ?: null,
            ]);
            Flash::set('success', 'Product added successfully.');
        } catch (Throwable) {
            Flash::set('error', 'Could not add product. Make sure the category exists.');
        }

        redirect(route_url('admin-products'));
    }

    public function productEdit(): void
    {
        Auth::requireRole('admin');
        $product = Product::findById((int) ($_GET['id'] ?? 0));

        if (!$product) {
            Flash::set('error', 'Product not found.');
            redirect(route_url('admin-products'));
        }

        render('admin/products/edit', [
            'title'      => 'Edit Product',
            'product'    => $product,
            'categories' => Category::all(),
        ]);
    }

    public function productUpdate(): void
    {
        Auth::requireRole('admin');

        if (!verify_csrf_token($_POST['_token'] ?? null)) {
            Flash::set('error', 'Invalid request token.');
            redirect(route_url('admin-products'));
        }

        $id   = (int) ($_POST['product_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');

        if ($name === '' || $id === 0) {
            Flash::set('error', 'Product name and ID are required.');
            redirect(route_url('admin-product-edit', ['id' => $id]));
        }

        try {
            Product::update($id, [
                'name'         => $name,
                'description'  => trim($_POST['description'] ?? ''),
                'price'        => (float) ($_POST['price'] ?? 0),
                'category_id'  => (int) ($_POST['category_id'] ?? 0),
                'stock'        => (int) ($_POST['stock'] ?? 0),
                'image_url'    => trim($_POST['image_url'] ?? '') ?: null,
                'availability' => $_POST['availability'] === 'out_of_stock' ? 'out_of_stock' : 'available',
                'expiry_date'  => trim($_POST['expiry_date'] ?? '') ?: null,
                'health_tags'  => trim($_POST['health_tags'] ?? '') ?: null,
                'event_tag'    => trim($_POST['event_tag']   ?? '') ?: null,
            ]);
            Flash::set('success', 'Product updated successfully.');
        } catch (Throwable) {
            Flash::set('error', 'Could not update product.');
        }

        redirect(route_url('admin-products'));
    }

    public function productDelete(): void
    {
        Auth::requireRole('admin');

        if (!verify_csrf_token($_POST['_token'] ?? null)) {
            Flash::set('error', 'Invalid request token.');
            redirect(route_url('admin-products'));
        }

        try {
            Product::delete((int) ($_POST['product_id'] ?? 0));
            Flash::set('success', 'Product deleted.');
        } catch (Throwable) {
            Flash::set('error', 'Could not delete product.');
        }

        redirect(route_url('admin-products'));
    }

    public function productAvailability(): void
    {
        Auth::requireRole('admin');

        if (!verify_csrf_token($_POST['_token'] ?? null)) {
            Flash::set('error', 'Invalid request token.');
            redirect(route_url('admin-products'));
        }

        $availability = $_POST['availability'] === 'out_of_stock' ? 'out_of_stock' : 'available';

        try {
            Product::setAvailability((int) ($_POST['product_id'] ?? 0), $availability);
            Flash::set('success', 'Product availability updated.');
        } catch (Throwable) {
            Flash::set('error', 'Could not update availability.');
        }

        redirect(route_url('admin-products'));
    }

    // ── Category management ──────────────────────────────────────────────────

    public function categoryList(): void
    {
        Auth::requireRole('admin');

        $categories = Category::all();
        foreach ($categories as &$cat) {
            $cat['product_count'] = Category::productCount((int) $cat['id']);
        }

        render('admin/categories/index', [
            'title'      => 'Manage Categories',
            'categories' => $categories,
        ]);
    }

    public function categoryStore(): void
    {
        Auth::requireRole('admin');

        if (!verify_csrf_token($_POST['_token'] ?? null)) {
            Flash::set('error', 'Invalid request token.');
            redirect(route_url('admin-categories'));
        }

        $name = trim($_POST['name'] ?? '');
        if ($name === '') {
            Flash::set('error', 'Category name is required.');
            redirect(route_url('admin-categories'));
        }

        try {
            Category::create($name, trim($_POST['icon'] ?? ''));
            Flash::set('success', 'Category created.');
        } catch (Throwable) {
            Flash::set('error', 'Could not create category. It may already exist.');
        }

        redirect(route_url('admin-categories'));
    }

    public function categoryUpdate(): void
    {
        Auth::requireRole('admin');

        if (!verify_csrf_token($_POST['_token'] ?? null)) {
            Flash::set('error', 'Invalid request token.');
            redirect(route_url('admin-categories'));
        }

        $id   = (int) ($_POST['category_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');

        if ($name === '' || $id === 0) {
            Flash::set('error', 'Category name and ID are required.');
            redirect(route_url('admin-categories'));
        }

        try {
            Category::update($id, $name, trim($_POST['icon'] ?? ''));
            Flash::set('success', 'Category updated.');
        } catch (Throwable) {
            Flash::set('error', 'Could not update category.');
        }

        redirect(route_url('admin-categories'));
    }

    public function categoryDelete(): void
    {
        Auth::requireRole('admin');

        if (!verify_csrf_token($_POST['_token'] ?? null)) {
            Flash::set('error', 'Invalid request token.');
            redirect(route_url('admin-categories'));
        }

        $id = (int) ($_POST['category_id'] ?? 0);

        if (Category::productCount($id) > 0) {
            Flash::set('error', 'Cannot delete a category that has products. Remove products first.');
            redirect(route_url('admin-categories'));
        }

        try {
            Category::delete($id);
            Flash::set('success', 'Category deleted.');
        } catch (Throwable) {
            Flash::set('error', 'Could not delete category.');
        }

        redirect(route_url('admin-categories'));
    }

    // ── Support tickets ──────────────────────────────────────────────────────

    public function ticketList(): void
    {
        Auth::requireRole('admin');

        render('admin/tickets/index', [
            'title'   => 'Support Tickets',
            'tickets' => SupportTicket::listAll(),
        ]);
    }

    public function ticketReply(): void
    {
        Auth::requireRole('admin');

        if (!verify_csrf_token($_POST['_token'] ?? null)) {
            Flash::set('error', 'Invalid request token.');
            redirect(route_url('admin-tickets'));
        }

        $reply  = trim($_POST['admin_reply'] ?? '');
        $status = in_array($_POST['status'] ?? '', ['open', 'in_progress', 'resolved', 'closed'], true)
            ? $_POST['status']
            : 'resolved';

        if ($reply === '') {
            Flash::set('error', 'Reply cannot be empty.');
            redirect(route_url('admin-tickets'));
        }

        try {
            SupportTicket::adminReply((int) ($_POST['ticket_id'] ?? 0), $reply, $status);
            Flash::set('success', 'Reply sent and ticket updated.');
        } catch (Throwable) {
            Flash::set('error', 'Could not send reply.');
        }

        redirect(route_url('admin-tickets'));
    }

    // ── Driver management ────────────────────────────────────────────────────

    public function driverList(): void
    {
        Auth::requireRole('admin');

        render('admin/drivers/index', [
            'title'   => 'Manage Drivers',
            'drivers' => User::allByRole('driver'),
        ]);
    }

    public function driverCreate(): void
    {
        Auth::requireRole('admin');
        render('admin/drivers/create', ['title' => 'Add Driver Account']);
    }

    public function driverStore(): void
    {
        Auth::requireRole('admin');

        if (!verify_csrf_token($_POST['_token'] ?? null)) {
            Flash::set('error', 'Invalid request token.');
            redirect(route_url('admin-drivers'));
        }

        $name     = trim($_POST['name']     ?? '');
        $email    = trim($_POST['email']    ?? '');
        $phone    = trim($_POST['phone']    ?? '');
        $password = trim($_POST['password'] ?? '');

        // Phone is required — drivers log in via OTP only
        if ($name === '' || $phone === '' || $password === '') {
            Flash::set('error', 'Name, phone number, and password are required for driver accounts.');
            redirect(route_url('admin-driver-create'));
        }

        if (!\App\Core\Validator::phone($phone)) {
            Flash::set('error', 'Phone number must be 10–15 digits only.');
            redirect(route_url('admin-driver-create'));
        }

        if (\App\Models\User::findByPhone($phone) !== null) {
            Flash::set('error', 'A user with this phone number already exists.');
            redirect(route_url('admin-driver-create'));
        }

        if ($email !== '' && \App\Models\User::findByEmail($email) !== null) {
            Flash::set('error', 'A user with this email already exists.');
            redirect(route_url('admin-driver-create'));
        }

        try {
            \App\Models\User::create([
                'name'     => $name,
                'email'    => $email ?: null,
                'phone'    => $phone,
                'password' => $password,
                'role'     => 'driver',
            ]);
            Flash::set('success', 'Driver account created. They can now log in via phone + OTP at the Driver Login page.');
        } catch (Throwable) {
            Flash::set('error', 'Could not create driver account. Phone number may already be in use.');
        }

        redirect(route_url('admin-drivers'));
    }

    // ── Image auto-assignment ─────────────────────────────────────────────────

    public function imageRefreshBulk(): void
    {
        Auth::requireRole('admin');
        header('Content-Type: application/json');
        $token = $_POST['_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
        if (!verify_csrf_token($token)) {
            echo json_encode(['ok' => false, 'message' => 'Invalid CSRF token.']);
            exit;
        }
        $stats   = (new ImageService())->bulkAssign(overwritePlaceholders: true);
        $updated = $stats['exact'] + $stats['partial'] + $stats['category'] + $stats['generic'];
        echo json_encode([
            'ok'       => true,
            'scanned'  => $stats['scanned'],
            'updated'  => $updated,
            'exact'    => $stats['exact'],
            'partial'  => $stats['partial'],
            'category' => $stats['category'],
            'generic'  => $stats['generic'],
            'message'  => "Done: {$updated} images assigned.",
        ]);
        exit;
    }

    public function imageRefreshOne(): void
    {
        Auth::requireRole('admin');
        header('Content-Type: application/json');
        $token = $_POST['_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
        if (!verify_csrf_token($token)) {
            echo json_encode(['ok' => false, 'message' => 'Invalid CSRF token.']);
            exit;
        }
        $productId = (int) ($_POST['product_id'] ?? 0);
        if ($productId <= 0) {
            echo json_encode(['ok' => false, 'message' => 'Invalid product ID.']);
            exit;
        }
        $url = (new ImageService())->assignIfMissing($productId);
        echo $url !== null
            ? json_encode(['ok' => true,  'image_url' => $url])
            : json_encode(['ok' => false, 'message'   => 'Product not found.']);
        exit;
    }
}
