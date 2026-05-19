# SMART Delivery — Enhancement Changelog

## Setup: Database Migration

### Fresh install
Run `database/schema.sql` — it already includes all new columns.

### Existing database upgrade
Run **`database/otp_migration.sql`** after your existing migrations:
```sql
SOURCE database/otp_migration.sql;
```

This adds:
- `users.phone_verified` (TINYINT, default 0)
- `users.otp_code` (VARCHAR 10, nullable)
- `users.otp_expires_at` (DATETIME, nullable)
- `users.email` changed to nullable (drivers may not have email)
- Unique index on `users.phone`
- `orders.unavailable_items_handled` (JSON, nullable)
- `products.availability` ENUM (if not already present)

---

## Feature 1 — Phone + OTP Authentication

### Customer login
- Login page now has two tabs: **Login with Email** / **Login with Phone**
- Email tab: standard email + password (unchanged)
- Phone tab: enter phone → receive OTP → verify → logged in
- Drivers who try email login are redirected to Driver Login with a message

### Driver login (`?page=driver-login`)
- Completely separate page: phone input → OTP → logged in
- Password login is **disabled** for drivers at both controller and UI level
- Linked from the main nav ("🚗 Driver") and login page

### Admin login
- Unchanged — hardcoded credentials in `config.php` only
- Admin accounts cannot use phone OTP login

---

## Feature 2 — OTP System

### Endpoints
| Route | Method | Description |
|-------|--------|-------------|
| `?page=send-otp` | POST | Generate & send OTP (JSON response) |
| `?page=verify-otp` | POST | Verify OTP, log customer in |
| `?page=driver-verify-otp` | POST | Verify OTP, log driver in |

### OTP details
- 6-digit numeric code
- 5-minute expiry
- Stored in `users.otp_code` + `users.otp_expires_at`
- On success: `phone_verified = 1`, OTP fields cleared

### SMS Configuration (`app/Config/config.php`)
```php
'sms_provider'     => 'simulate',   // 'simulate' | 'fast2sms' | 'twilio'
'fast2sms_api_key' => 'YOUR_KEY',
'twilio_sid'       => 'YOUR_SID',
'twilio_token'     => 'YOUR_TOKEN',
'twilio_from'      => '+1234567890',
```
When `sms_provider` is `'simulate'` (default):
- OTP is written to PHP `error_log`
- OTP is displayed in a yellow dev banner on the login page
- Safe for local development — no external calls made

---

## Feature 3 — Login UI

- **Customer login**: tab switcher (email / phone)
- **Driver login**: dedicated page, phone-only, security notice
- **Admin login**: not shown publicly — admin uses direct credential login only
- Header nav shows "🚗 Driver" link for guests
- Register page: phone is now **required** (needed for phone login)

---

## Feature 4 — Out-of-Stock Display in Catalog

- Out-of-stock products are **shown** in the catalog (not hidden)
- "Add to Cart" button is **disabled** with `opacity: 0.45` and label "Out of Stock"
- Badge overlay shown on product image
- Already existing behaviour — confirmed and preserved

---

## Feature 5 — Smart Suggestions at Checkout

When proceeding to checkout with unavailable items in cart:

### Cart page
- Out-of-stock items highlighted with striped background
- Warning badge: "⚠ Out of Stock — handle at checkout"
- Quantity input disabled for OOS items

### Checkout page
- Unavailable items shown in an orange alert panel **above** the delivery form
- Per-item decision required before order can be placed:

  **Option A — Replace with similar**
  - Shows up to 3 alternative products from the same category
  - Sorted by closest price to the original
  - Select a card to pick replacement
  - On submit: old item removed, replacement added to cart at same quantity

  **Option B — Remove & continue**
  - Item removed from order
  - Option to request refund or proceed without

- Client-side JS blocks form submission if any unavailable item has no decision
- Server-side also validates all decisions and blocks checkout if missing

---

## Feature 6 — Backend: `Product::getSimilarProducts()`

```php
Product::getSimilarProducts(
    int $categoryId,
    float $referencePrice = 0.0,
    int $limit = 3,
    int $excludeProductId = 0
): array
```
- Same category, `availability = 'available'`, `stock > 0`
- Ordered by `ABS(price - referencePrice)` ascending (closest price first)

---

## Feature 7 — Order Flow: Unavailable Items Handling

- `orders.unavailable_items_handled` (JSON) stores a log of every decision made at checkout
- Recorded per item: action (replaced/removed), original name, replacement name, refund requested
- Displayed on the **Order Details** page in a collapsible log section
- `OrderService::createOrder()` accepts and stores this field transparently

---

## Feature 8 — Driver Security

| Constraint | Where enforced |
|-----------|---------------|
| Drivers cannot log in with email/password | `AuthController::login()` checks role before `Auth::attempt()` |
| Drivers cannot use customer OTP flow | `AuthController::verifyOtp()` blocks `role === 'driver'` |
| Driver OTP flow enforces driver role | `AuthController::verifyDriverOtp()` blocks non-driver accounts |
| Driver route guard redirects to driver-login | `public/index.php` guard section |
| Admin cannot create drivers without phone | `AdminController::driverStore()` requires phone |

---

## Files Changed

| File | Change |
|------|--------|
| `database/schema.sql` | Added OTP columns, unavailable_items_handled, nullable email |
| `database/otp_migration.sql` | **New** — migration for existing databases |
| `app/Config/config.php` | Added SMS provider config keys |
| `app/Models/User.php` | Added `findByPhone`, `generateOtp`, `verifyOtp`; nullable email in create |
| `app/Models/Product.php` | Added `getSimilarProducts()` |
| `app/Models/Order.php` | Added `unavailable_items_handled` to INSERT |
| `app/Services/OtpService.php` | **New** — Fast2SMS / Twilio / simulate |
| `app/Services/OrderService.php` | Passes `unavailable_items_handled` to Order::create |
| `app/Controllers/AuthController.php` | OTP endpoints, driver login, email-login block for drivers |
| `app/Controllers/OrderController.php` | Availability split, suggestion loading, decision processing |
| `app/Controllers/AdminController.php` | `driverStore` requires phone, validates uniqueness |
| `app/Views/auth/login.php` | Tab switcher + phone/OTP panel |
| `app/Views/auth/driver_login.php` | **New** — driver-only OTP login page |
| `app/Views/auth/register.php` | Phone required, driver login link |
| `app/Views/cart/index.php` | OOS item highlighting + warning badge |
| `app/Views/cart/checkout.php` | Full smart suggestions UI |
| `app/Views/orders/show.php` | Unavailable items handled log |
| `app/Views/admin/drivers/create.php` | Phone required, OTP-only note |
| `app/Views/admin/drivers/index.php` | Phone verified column |
| `app/Views/layouts/header.php` | Driver login nav link |
| `public/index.php` | New routes: driver-login, send-otp, verify-otp, driver-verify-otp |
| `public/assets/css/style.css` | All new component styles |

---

## Troubleshooting: "Database connection failed"

If you see this error when logging in as a customer (or anywhere), work through these checks in order:

### 1. PHP PDO MySQL extension missing
**Symptom:** "The PHP PDO MySQL extension is not installed"
```bash
# Ubuntu / Debian
sudo apt install php-mysql
sudo service apache2 restart   # or nginx/php-fpm

# Windows XAMPP: open php.ini, uncomment:
extension=pdo_mysql
# then restart XAMPP
```

### 2. Database does not exist
**Symptom:** "Unknown database 'smart_goods_tracking'"
```sql
CREATE DATABASE `smart_goods_tracking`
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE smart_goods_tracking;
SOURCE database/schema.sql;
SOURCE database/catalog_migration.sql;
SOURCE database/rbac_migration.sql;
SOURCE database/otp_migration.sql;
```

### 3. OTP columns missing (most common after upgrade)
**Symptom:** OTP login fails, or JS shows "Server configuration error: OTP columns are missing"
```sql
USE smart_goods_tracking;
SOURCE database/otp_migration.sql;
```
`otp_migration.sql` uses `INFORMATION_SCHEMA` guards and is safe to run on
**MySQL 5.7 and MySQL 8.0** — it will not error if columns already exist.

### 4. Wrong credentials / host
Edit `app/Config/config.php`:
```php
'db' => [
    'host'     => '127.0.0.1',   // use 127.0.0.1, not 'localhost', if socket issues
    'port'     => '3306',
    'name'     => 'smart_goods_tracking',
    'username' => 'root',
    'password' => '',             // your MySQL root password
    'charset'  => 'utf8mb4',
],
```

### 5. MySQL not running
```bash
sudo service mysql start       # Linux
# or start from XAMPP Control Panel on Windows
```
