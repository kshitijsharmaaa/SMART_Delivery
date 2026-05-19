# SMART Delivery — Product Substitution Feature: Integration Guide

## Overview

This document describes every file to **create** and every file to **modify** to add the full substitution flow. The existing schema already has a basic `substitution_requests` table (single-option); this update replaces it with a proper multi-option design, adds a `substitution_items` table, and a `substitution_responses` table.

---

## 1. Database Migration

**File:** `database/substitution_migration.sql` ← **NEW** (already generated)

Run this **after** `schema.sql`:

```sql
-- drops and recreates substitution_requests (multi-item)
-- adds substitution_items
-- adds substitution_responses
```

> ⚠️ If you have production data in `substitution_requests`, back it up first.
> The migration drops and recreates the table.

---

## 2. New Files (created, copy to project)

| File | Purpose |
|------|---------|
| `app/Models/SubstitutionRequest.php` | All DB operations for substitution tables |
| `app/Services/SubstitutionService.php` | Business logic: create request, respond, refund |
| `app/Controllers/SubstitutionController.php` | Admin create + customer respond controllers |
| `app/Views/partials/admin_substitution_panel.php` | Admin order card panel (replaces old `<details>`) |
| `app/Views/partials/admin_substitution_js.php` | JS for auto-suggest + item selection |
| `app/Views/partials/substitution_response_panel.php` | Customer accept/reject UI |
| `public/api/substitution_suggest.php` | AJAX endpoint: suggest in-stock substitutes |

---

## 3. Modified Files

### 3a. `public/index.php` — Router

**Add** the new controller import after line 17 (after `use App\Controllers\SupportController;`):

```php
use App\Controllers\SubstitutionController;
```

**Add** to `$adminPages` array (line ~26):

```php
'admin-substitution-create', 'admin-substitution-suggest',
```

**Add** to `$customerPages` array (line ~49):

```php
'substitution-respond',
```

**Add** controller instantiation after line 110 (after `$supportController`):

```php
$substitutionController = new SubstitutionController();
```

**Add** these route `case` blocks inside the `switch ($page)`:

```php
// ── Substitution (Admin) ─────────────────────────────────────────────────
case 'admin-substitution-suggest':
    $substitutionController->suggestSubstitutes();
    break;

case 'admin-substitution-create':
    $substitutionController->createRequest();
    break;

// ── Substitution (Customer) ──────────────────────────────────────────────
case 'substitution-respond':
    $substitutionController->respondToRequest();
    break;
```

**Remove** (or keep for backward compatibility) the old `admin-request-substitution` and `substitution-response` cases — the new controller handles the same logic with enhancements. To keep backward compatibility during transition, you can alias them:

```php
case 'admin-request-substitution':     // legacy alias
    $adminController->requestSubstitution();
    break;

case 'substitution-response':          // legacy alias
    $orderController->respondToSubstitution();
    break;
```

---

### 3b. `app/helpers.php` — Add route_url entries

Add the new route names to your `route_url()` helper (wherever routes are mapped).
Find the route map array and add:

```php
'admin-substitution-suggest' => '?page=admin-substitution-suggest',
'admin-substitution-create'  => '?page=admin-substitution-create',
'substitution-respond'       => '?page=substitution-respond',
```

> If your `route_url()` just returns `?page={name}`, no change is needed — it works automatically.

---

### 3c. `app/Views/admin/index.php` — Replace old substitution `<details>` block

**Find** (around line 237):
```php
<!-- Substitution form -->
<details style="margin-top:1rem;">
    <summary style="cursor:pointer;color:var(--muted);font-size:0.9rem;padding:0.5rem 0;">▸ Request Item Substitution</summary>
    <form method="POST" action="<?= e(route_url('admin-request-substitution')) ?>" class="form-grid three-columns top-spaced">
        ...
    </form>
</details>
```

**Replace with:**
```php
<?php include dirname(__DIR__) . '/partials/admin_substitution_panel.php'; ?>
```

**Also add** at the **bottom** of the file (before `</section>` or after the last `endforeach`):
```php
<?php include dirname(__DIR__) . '/partials/admin_substitution_js.php'; ?>
```

> Add the JS include **once** per page, not inside the order loop.

---

### 3d. `app/Views/orders/show.php` — Replace old substitution block

**Find** (around line 279):
```php
<?php if ($substitution && $substitution['status'] === 'pending' && current_user()['role'] === 'customer'): ?>
    <div class="action-panel">
        <h3>Substitution Approval Needed</h3>
        <p><strong>Original Item:</strong> <?= e($substitution['original_item']) ?></p>
        ...
    </div>
<?php elseif ($substitution): ?>
    <div class="action-panel">
        <h3>Latest Substitution Status</h3>
        <p><?= e(ucfirst($substitution['status'])) ?> for <?= e($substitution['suggested_item']) ?></p>
    </div>
<?php endif; ?>
```

**Replace with:**
```php
<?php include dirname(__DIR__) . '/../partials/substitution_response_panel.php'; ?>
```

**Also update** where `$substitution` is fetched at the top of the file.

**Find** the line that calls `Order::latestSubstitution()` (or similar):
```php
$substitution = Order::latestSubstitution((int) $order['id']);
```

**Replace with:**
```php
use App\Models\SubstitutionRequest;
$substitution = SubstitutionRequest::latestForOrder((int) $order['id']);
```

---

### 3e. `app/Controllers/OrderController.php` — Update `show()` method

In the `show()` method, update the data passed to the view.

**Find:**
```php
$substitution = Order::latestSubstitution($orderId);
```

**Replace with:**
```php
$substitution = \App\Models\SubstitutionRequest::latestForOrder($orderId);
```

---

### 3f. `app/Controllers/AdminController.php` — Update `requestSubstitution()`

The old method still works but only supports a single substitute. It can remain for backward compatibility. To use the new multi-option flow, the router now routes `admin-substitution-create` to `SubstitutionController::createRequest()`.

No changes required to `AdminController.php` unless you want to remove the old method.

---

## 4. Status Values Used

| Status in `orders.status` | Meaning |
|---------------------------|---------|
| `Substitution Approved` | Customer accepted a substitute |
| `Cancelled by User` | Customer rejected all substitutes |

| Status in `orders.substitution_status` | Meaning |
|----------------------------------------|---------|
| `none` | No substitution request |
| `pending` | Awaiting customer response |
| `approved` | Customer accepted |
| `rejected` | Customer rejected |

---

## 5. API Endpoints Reference

| Method | Route | Auth | Purpose |
|--------|-------|------|---------|
| GET | `?page=admin-substitution-suggest&product_name=X&price=Y` | admin | AJAX: suggest in-stock substitutes |
| POST | `?page=admin-substitution-create` | admin | Create substitution request |
| POST | `?page=substitution-respond` | customer | Accept or reject substitutes |

### POST `admin-substitution-create` params:
```
_token           CSRF token
order_id         int
original_item    string
reason           string (optional)
substitute_ids[] int[] — product IDs (0 = free-text)
substitute_names[] string[] — names (for free-text items)
substitute_prices[] float[] — prices (for free-text items)
```

### POST `substitution-respond` params:
```
_token          CSRF token
request_id      int
decision        "accepted" | "rejected"
chosen_item_id  int — required when decision=accepted
```

---

## 6. Step-by-Step Integration Checklist

- [ ] **1.** Run `database/substitution_migration.sql` on your DB
- [ ] **2.** Copy all 7 new files to their paths
- [ ] **3.** Edit `public/index.php`: add import, routes array entries, instantiation, case blocks
- [ ] **4.** Edit `app/Views/admin/index.php`: replace old `<details>` substitution block + add JS include
- [ ] **5.** Edit `app/Views/orders/show.php`: replace old substitution block + update `$substitution` fetch
- [ ] **6.** Edit `app/Controllers/OrderController.php`: update `show()` method to use new model
- [ ] **7.** Test: admin creates request → customer sees panel → customer accepts/rejects
- [ ] **8.** Verify: order status updates, inventory decrements, notifications sent

---

## 7. Notification Integration

The existing `Notification` model is reused. New notifications created:

- **Admin → Customer**: "⚠️ Action needed: Substitution request" (when request created)
- **Admin + Driver → notified**: when customer responds (accepted or rejected)

No changes needed to the Notification model or UI — existing notification bell will pick these up automatically.

---

## 8. Refund Hook

`SubstitutionService::triggerRefund()` currently logs a `refund_initiated` history entry. To wire up a real payment gateway:

```php
// In SubstitutionService::triggerRefund()
// TODO: call your payment gateway refund API here
// Example for Razorpay:
// $razorpay->payment->fetch($order['payment_id'])->refund(['amount' => $order['grand_total'] * 100]);
```

---

## 9. Minimal CSS (optional)

The panels use inline styles consistent with the existing `style.css` variables (`var(--fg)`, `var(--muted)`, `var(--green)`, `var(--red)`, `var(--accent)`). No new CSS classes are required. If you want to extract to a stylesheet, look for `sub-option-card` and `substitution-panel` class names in the partials.
