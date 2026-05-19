<section class="page-header">
    <div>
        <p class="eyebrow">Operations Control</p>
        <h1>Admin Dashboard</h1>
        <p class="muted">Manage orders, products, categories, drivers, and support tickets.</p>
    </div>
</section>

<?php
$fs2 = new \App\Services\FreshnessService();
$expiringAlert = \App\Models\Product::expiringProducts(3);
if ($expiringAlert):
    $expiredAlert = array_filter($expiringAlert, fn($p) => $fs2->isExpired($p['expiry_date']));
    $soonAlert    = array_filter($expiringAlert, fn($p) => !$fs2->isExpired($p['expiry_date']));
?>
<section style="margin-bottom:1.2rem;">
    <?php if ($expiredAlert): ?>
    <div style="background:rgba(248,113,113,0.08);border:2px solid #ef4444;border-radius:10px;padding:1rem 1.2rem;margin-bottom:0.6rem;display:flex;align-items:flex-start;gap:1rem;">
        <span style="font-size:1.6rem;line-height:1;">⚠️</span>
        <div style="flex:1;">
            <strong style="color:var(--red);">Action Required — <?= count($expiredAlert) ?> Expired Product(s)</strong>
            <div style="margin-top:0.5rem;display:flex;flex-wrap:wrap;gap:0.4rem;">
                <?php foreach ($expiredAlert as $ep): ?>
                    <a href="<?= e(route_url('admin-product-edit', ['id' => $ep['id']])) ?>"
                       style="background:rgba(248,113,113,0.12);color:var(--red);border-radius:6px;padding:0.2rem 0.7rem;font-size:0.82rem;font-weight:600;text-decoration:none;">
                        <?= e($ep['name']) ?> · expired <?= e(date('d M', strtotime($ep['expiry_date']))) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
    <?php if ($soonAlert): ?>
    <div style="background:rgba(251,146,60,0.07);border:2px solid #fb923c;border-radius:10px;padding:1rem 1.2rem;display:flex;align-items:flex-start;gap:1rem;">
        <span style="font-size:1.6rem;line-height:1;">🕐</span>
        <div style="flex:1;">
            <strong style="color:#fb923c;"><?= count($soonAlert) ?> Product(s) Expiring Within 3 Days</strong>
            <div style="margin-top:0.5rem;display:flex;flex-wrap:wrap;gap:0.4rem;">
                <?php foreach ($soonAlert as $sp): ?>
                    <?php $d = $fs2->daysUntilExpiry($sp['expiry_date']); ?>
                    <a href="<?= e(route_url('admin-product-edit', ['id' => $sp['id']])) ?>"
                       style="background:rgba(251,146,60,0.10);color:#fb923c;border-radius:6px;padding:0.2rem 0.7rem;font-size:0.82rem;font-weight:600;text-decoration:none;">
                        <?= e($sp['name']) ?> · <?= $d === 0 ? 'today' : $d . 'd' ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
</section>
<?php endif; ?>

<!-- Quick-access nav tiles -->
<section class="stats-grid" style="margin-bottom:1.5rem;">
    <a href="<?= e(route_url('admin-driver-map')) ?>" class="metric-card" style="text-decoration:none;cursor:pointer;border-color:rgba(217,114,46,0.35);">
        <span>🗺 Live Map</span>
        <strong style="color:var(--accent);">Driver Positions</strong>
    </a>
    <a href="<?= e(route_url('admin-products')) ?>" class="metric-card" style="text-decoration:none;cursor:pointer;transition:box-shadow 0.2s;">
        <span>📦 Products</span>
        <strong>Manage</strong>
    </a>
    <a href="<?= e(route_url('admin-categories')) ?>" class="metric-card" style="text-decoration:none;cursor:pointer;">
        <span>🗂 Categories</span>
        <strong>Manage</strong>
    </a>
    <a href="<?= e(route_url('admin-drivers')) ?>" class="metric-card" style="text-decoration:none;cursor:pointer;">
        <span>🚴 Drivers</span>
        <strong>Manage</strong>
    </a>
    <a href="<?= e(route_url('admin-tickets')) ?>" class="metric-card" style="text-decoration:none;cursor:pointer;">
        <span>🎫 Support Tickets</span>
        <strong><?= (int)$openTickets ?> Open</strong>
    </a>
</section>

<!-- ── Smart Analytics Cards ──────────────────────────────────────── -->
<section class="stats-grid" style="margin-bottom:1.5rem;">
    <article class="metric-card" style="border-left:4px solid #6366f1;">
        <span>📦 Total Orders</span>
        <strong style="font-size:1.5rem;color:#6366f1;"><?= (int) $stats['total_orders'] ?></strong>
        <small style="color:var(--muted);font-size:0.78rem;">Today: <?= (int) ($todayOrders ?? 0) ?></small>
    </article>
    <article class="metric-card" style="border-left:4px solid #10b981;">
        <span>💰 Total Revenue</span>
        <strong style="font-size:1.5rem;color:#10b981;">₹<?= number_format((float)($totalRevenue ?? 0), 0) ?></strong>
        <small style="color:var(--muted);font-size:0.78rem;">Delivered orders only</small>
    </article>
    <article class="metric-card" style="border-left:4px solid #f59e0b;">
        <span>⏳ Active Orders</span>
        <strong style="font-size:1.5rem;color:#f59e0b;"><?= (int) $stats['active_orders'] ?></strong>
        <small style="color:var(--muted);font-size:0.78rem;">Delayed: <?= (int) $stats['delayed_orders'] ?></small>
    </article>
    <article class="metric-card" style="border-left:4px solid #ef4444;">
        <span>🚫 Out of Stock</span>
        <strong style="font-size:1.5rem;color:#ef4444;"><?= (int) ($outOfStock ?? 0) ?></strong>
        <small style="color:var(--muted);font-size:0.78rem;"><a href="<?= e(route_url('admin-products') . '?availability=out_of_stock') ?>" style="color:#ef4444;">View products →</a></small>
    </article>
    <article class="metric-card" style="border-left:4px solid #ec4899;">
        <span>🎂 Today's Birthdays</span>
        <strong style="font-size:1.5rem;color:#ec4899;"><?= count($todayBirthdays ?? []) ?></strong>
        <small style="color:var(--muted);font-size:0.78rem;">
            <?php if (!empty($todayBirthdays)): ?>
                <?= e(implode(', ', array_column(array_slice($todayBirthdays, 0, 3), 'name'))) ?>
                <?= count($todayBirthdays) > 3 ? ' +' . (count($todayBirthdays)-3) . ' more' : '' ?>
            <?php else: ?>
                No birthdays today
            <?php endif; ?>
        </small>
    </article>
    <article class="metric-card" style="border-left:4px solid #22c55e;">
        <span>✅ Delivered</span>
        <strong style="font-size:1.5rem;color:#22c55e;"><?= (int) $stats['delivered_orders'] ?></strong>
        <small style="color:var(--muted);font-size:0.78rem;">Support: <?= (int) ($openTickets ?? 0) ?> open ticket(s)</small>
    </article>
</section>

<h2 style="margin:2rem 0 1rem;font-size:1.25rem;">All Orders</h2>

<?php if (!$orders): ?>
    <section class="info-card">
        <p class="muted">No orders have been placed yet.</p>
    </section>
<?php endif; ?>

<?php foreach ($orders as $order): ?>
    <?php $orderBadges = array_filter(array_map('trim', explode(',', (string) $order['handling_badges']))); ?>
    <section class="info-card admin-order-card">
        <div class="section-head">
            <div>
                <h2><?= e($order['order_number']) ?> — <?= e($order['item_name']) ?></h2>
                <p class="muted">
                    Customer: <strong><?= e($order['customer_name']) ?></strong>
                    &nbsp;|&nbsp;
                    Driver: <strong><?= e($order['driver_name'] ?: 'Not assigned') ?></strong>
                    &nbsp;|&nbsp;
                    <small><?= e(format_datetime($order['created_at'])) ?></small>
                </p>
            </div>
            <span class="badge <?= e(status_class($order['status'])) ?>"><?= e($order['status']) ?></span>
        </div>

        <div class="grid-section two-up">
            <div>
                <p><strong>Qty:</strong> <?= (int)$order['quantity'] ?> &nbsp;|&nbsp; <strong>Freshness:</strong> <?= (int) $order['freshness_score'] ?>/100</p>
                <p><strong>Customer:</strong> <?= e($order['receiver_name']) ?> &nbsp;|&nbsp; <?= e($order['receiver_phone']) ?></p>
                <p><strong>Deliver to:</strong> <?= e($order['delivery_address']) ?></p>
                <p><strong>ETA:</strong> <?= e(format_datetime($order['estimated_delivery_at'])) ?></p>
                <?php if ($order['delay_reason']): ?>
                    <p><strong>Delay:</strong> <?= e($order['delay_reason']) ?></p>
                <?php endif; ?>
                <?php if ($orderBadges): ?>
                    <div class="tag-row">
                        <?php foreach ($orderBadges as $badge): ?>
                            <span class="tag"><?= e($badge) ?></span>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <form method="POST" action="<?= e(route_url('admin-update-order')) ?>" class="form-grid">
                <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">

                <label>
                    <span>Status</span>
                    <select name="status">
                        <?php foreach (config('statuses') as $status): ?>
                            <option value="<?= e($status) ?>" <?= selected_option($order['status'], $status) ?>><?= e($status) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>

                <label>
                    <span>Assign Driver</span>
                    <select name="driver_id">
                        <option value="">Keep current</option>
                        <?php foreach ($drivers as $driver): ?>
                            <option value="<?= (int) $driver['id'] ?>" <?= (int) $order['driver_id'] === (int) $driver['id'] ? 'selected' : '' ?>>
                                <?= e($driver['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>

                <label>
                    <span>Location Label</span>
                    <input type="text" name="location_label" value="<?= e($order['current_location_label']) ?>">
                </label>

                <label>
                    <span>ETA</span>
                    <input type="datetime-local" name="estimated_delivery_at" value="<?= $order['estimated_delivery_at'] ? e(date('Y-m-d\TH:i', strtotime($order['estimated_delivery_at']))) : '' ?>">
                </label>

                <label>
                    <span>Latitude</span>
                    <input type="text" name="latitude" value="<?= e((string) $order['current_lat']) ?>">
                </label>

                <label>
                    <span>Longitude</span>
                    <input type="text" name="longitude" value="<?= e((string) $order['current_lng']) ?>">
                </label>

                <label>
                    <span>Delay Cause</span>
                    <select name="delay_cause">
                        <option value="">No delay cause</option>
                        <?php foreach (config('delay_causes') as $key => $label): ?>
                            <option value="<?= e($key) ?>" <?= selected_option((string) ($order['delay_cause'] ?? ''), $key) ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>

                <label class="full-width">
                    <span>Tracking Note</span>
                    <textarea name="note" rows="2" placeholder="e.g. Left warehouse, en route."></textarea>
                </label>

                <fieldset class="full-width check-grid">
                    <legend>Handling Indicators</legend>
                    <?php foreach (config('handling_badges') as $badge): ?>
                        <label class="check-pill">
                            <input type="checkbox" name="handling_badges[]" value="<?= e($badge) ?>" <?= checked_value($badge, $orderBadges) ?>>
                            <span><?= e($badge) ?></span>
                        </label>
                    <?php endforeach; ?>
                </fieldset>

                <div class="full-width">
                    <button class="button" type="submit">Save Order Update</button>
                </div>
            </form>
        </div>

        <?php include dirname(__DIR__) . '/partials/admin_substitution_panel.php'; ?>
    </section>
<?php endforeach; ?>

<?php include dirname(__DIR__) . '/partials/admin_substitution_js.php'; ?>
