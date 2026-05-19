<section class="page-header">
    <div>
        <p class="eyebrow">Customer Workspace</p>
        <h1>Your Dashboard</h1>
        <p class="muted">Track orders, browse products, and get support — all in one place.</p>
    </div>
    <div class="button-row">
        <a class="button button-secondary" href="<?= e(route_url('catalog')) ?>">Browse Products</a>
        <a class="button" href="<?= e(route_url('order-create')) ?>">Place Order</a>
    </div>
</section>

<?php /* ── Birthday Banner ─────────────────────────────────────────────────── */ ?>
<?php if (!empty($isBirthday)): ?>
<div id="birthday-banner" style="background:linear-gradient(135deg,#fdf2f8,#fce7f3);border:2px solid #f9a8d4;border-radius:14px;padding:1.2rem 1.5rem;margin-bottom:1.5rem;display:flex;align-items:center;gap:1rem;position:relative;">
    <span style="font-size:2.5rem;line-height:1;">🎂</span>
    <div style="flex:1;">
        <strong style="font-size:1.15rem;color:#be185d;">Happy Birthday, <?= e($currentUser['name'] ?? 'Friend') ?>! 🎉</strong>
        <p style="margin:0.2rem 0 0.5rem;color:#9d174d;font-size:0.92rem;">
            We have a special gift for you today — use coupon <strong>HAPPYBDAY10</strong> for <strong>10% OFF</strong> on your next order!
        </p>
        <div style="display:inline-block;background:#be185d;color:#fff;border-radius:8px;padding:0.3rem 1rem;font-weight:700;letter-spacing:1.5px;font-size:0.9rem;">
            HAPPYBDAY10
        </div>
    </div>
    <button onclick="document.getElementById('birthday-banner').style.display='none'"
            style="position:absolute;top:0.6rem;right:0.8rem;background:none;border:none;font-size:1.2rem;cursor:pointer;color:#be185d;">✕</button>
</div>
<?php endif; ?>

<!-- Stats row -->
<section class="stats-grid">
    <article class="metric-card">
        <span>Total Orders</span>
        <strong><?= count($orders) ?></strong>
    </article>
    <article class="metric-card">
        <span>Active Orders</span>
        <strong><?= (int) $activeOrderCount ?></strong>
    </article>
    <article class="metric-card">
        <span>Unread Alerts</span>
        <strong><?= count(array_filter($notifications, static fn(array $n): bool => (int) $n['is_read'] === 0)) ?></strong>
    </article>
    <a href="<?= e(route_url('support')) ?>" class="metric-card" style="text-decoration:none;cursor:pointer;">
        <span>🎫 Support</span>
        <strong>Tickets</strong>
    </a>
</section>

<!-- Quick shop tiles -->
<h2 style="margin:2rem 0 0.8rem;font-size:1.1rem;">Shop by Category</h2>
<?php if ($categories): ?>
<section style="display:flex;flex-wrap:wrap;gap:0.6rem;margin-bottom:2rem;">
    <?php foreach ($categories as $cat): ?>
        <a href="<?= e(route_url('catalog', ['category_id' => $cat['id']])) ?>"
           style="display:inline-flex;align-items:center;gap:0.4rem;padding:0.45rem 0.9rem;border:1px solid var(--line);border-radius:999px;background:var(--surface);font-size:0.88rem;color:var(--text);text-decoration:none;">
            <?= e($cat['icon'] ?? '') ?> <?= e($cat['name']) ?>
        </a>
    <?php endforeach; ?>
    <a href="<?= e(route_url('catalog')) ?>"
       style="display:inline-flex;align-items:center;gap:0.4rem;padding:0.45rem 0.9rem;border:1px solid var(--accent);border-radius:999px;background:rgba(217,114,46,0.08);font-size:0.88rem;color:var(--accent-dark);text-decoration:none;">
        View All →
    </a>
</section>
<?php endif; ?>

<?php /* ── Event-Based Recommendations ─────────────────────────────── */ ?>
<?php if (!empty($activeEvent) && !empty($eventProducts)): ?>
<div style="margin:1.8rem 0 0.8rem;display:flex;align-items:center;gap:0.6rem;">
    <span style="font-size:1.6rem;"><?= $activeEvent['emoji'] ?></span>
    <h2 style="margin:0;font-size:1.1rem;"><?= e($activeEvent['label']) ?> Picks</h2>
    <span style="font-size:0.8rem;padding:0.2rem 0.7rem;background:rgba(217,114,46,0.12);color:var(--accent-dark);border-radius:999px;font-weight:600;">Special Picks</span>
</div>
<section style="display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:0.9rem;margin-bottom:2rem;">
    <?php foreach ($eventProducts as $ep): ?>
    <article style="background:var(--surface);border:1px solid var(--line);border-radius:12px;overflow:hidden;display:flex;flex-direction:column;">
        <?php if (!empty($ep['image_url'])): ?>
        <img src="<?= e($ep['image_url']) ?>" alt="<?= e($ep['name']) ?>" loading="lazy" onerror="this.src='';this.style.display='none';" style="width:100%;height:110px;object-fit:cover;">
        <?php else: ?>
        <div style="height:80px;display:flex;align-items:center;justify-content:center;font-size:2rem;background:#f8f4ef;"><?= $activeEvent['emoji'] ?></div>
        <?php endif; ?>
        <div style="padding:0.6rem 0.7rem;flex:1;display:flex;flex-direction:column;gap:0.3rem;">
            <strong style="font-size:0.88rem;line-height:1.3;"><?= e($ep['name']) ?></strong>
            <span style="font-size:0.82rem;color:var(--accent-dark);font-weight:700;">₹<?= number_format((float)$ep['price'], 2) ?></span>
            <div
                data-product-id="<?= (int)$ep['id'] ?>"
                data-stock="<?= (int)($ep['stock'] ?? 99) ?>"
                style="margin-top:auto;padding-top:0.4rem;"
            ></div>
        </div>
    </article>
    <?php endforeach; ?>
</section>
<?php endif; ?>

<?php /* ── Order Again ───────────────────────────────────────────── */ ?>
<?php if (!empty($frequentProducts)): ?>
<div style="margin:1.8rem 0 0.8rem;display:flex;align-items:center;gap:0.6rem;">
    <span style="font-size:1.4rem;">🔁</span>
    <h2 style="margin:0;font-size:1.1rem;">Buy Again</h2>
    <span style="font-size:0.8rem;padding:0.2rem 0.7rem;background:rgba(16,185,129,0.12);color:#065f46;border-radius:999px;font-weight:600;">Based on Your History</span>
</div>
<section style="display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:0.9rem;margin-bottom:2rem;">
    <?php foreach ($frequentProducts as $fp): ?>
    <?php $oos = ($fp['availability'] !== 'available' || (int)$fp['stock'] < 1); ?>
    <article style="background:var(--surface);border:1px solid var(--line);border-radius:12px;overflow:hidden;display:flex;flex-direction:column;<?= $oos ? 'opacity:0.6;' : '' ?>">
        <?php if (!empty($fp['image_url'])): ?>
        <img src="<?= e($fp['image_url']) ?>" alt="<?= e($fp['name']) ?>" loading="lazy" onerror="this.src='';this.style.display='none';" style="width:100%;height:110px;object-fit:cover;">
        <?php else: ?>
        <div style="height:80px;display:flex;align-items:center;justify-content:center;font-size:2rem;background:#f8f4ef;"><?= e($fp['category_icon'] ?? '📦') ?></div>
        <?php endif; ?>
        <div style="padding:0.6rem 0.7rem;flex:1;display:flex;flex-direction:column;gap:0.25rem;">
            <strong style="font-size:0.88rem;line-height:1.3;"><?= e($fp['name']) ?></strong>
            <span style="font-size:0.82rem;color:var(--accent-dark);font-weight:700;">₹<?= number_format((float)$fp['price'], 2) ?></span>
            <small style="font-size:0.75rem;color:var(--muted);">
                Last ordered: <?= date('d M Y', strtotime($fp['last_ordered_at'])) ?>
            </small>
            <small style="font-size:0.73rem;color:#6366f1;font-weight:600;">Ordered <?= (int)$fp['order_count'] ?>×</small>
            <?php if ($oos): ?>
                <span style="margin-top:auto;padding-top:0.4rem;display:block;text-align:center;font-size:0.78rem;color:#ef4444;font-weight:600;">Out of Stock</span>
            <?php else: ?>
            <div
                data-product-id="<?= (int)$fp['id'] ?>"
                data-stock="<?= (int)($fp['stock'] ?? 99) ?>"
                data-btn-color="#10b981"
                style="margin-top:auto;padding-top:0.4rem;"
            ></div>
            <?php endif; ?>
        </div>
    </article>
    <?php endforeach; ?>
</section>
<?php endif; ?>

<?php /* ── Healthy Picks Under ₹500 ──────────────────────────────── */ ?>
<?php if (!empty($healthyProducts)): ?>
<div style="margin:1.8rem 0 0.8rem;display:flex;align-items:center;gap:0.6rem;">
    <span style="font-size:1.4rem;">🥗</span>
    <h2 style="margin:0;font-size:1.1rem;">Healthy Picks</h2>
    <span style="font-size:0.8rem;padding:0.2rem 0.7rem;background:rgba(34,197,94,0.12);color:#15803d;border-radius:999px;font-weight:600;">Under ₹500</span>
</div>
<section style="display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:0.9rem;margin-bottom:2rem;">
    <?php foreach ($healthyProducts as $hp): ?>
    <article style="background:var(--surface);border:1px solid #bbf7d0;border-radius:12px;overflow:hidden;display:flex;flex-direction:column;">
        <?php if (!empty($hp['image_url'])): ?>
        <img src="<?= e($hp['image_url']) ?>" alt="<?= e($hp['name']) ?>" style="width:100%;height:110px;object-fit:cover;">
        <?php else: ?>
        <div style="height:80px;display:flex;align-items:center;justify-content:center;font-size:2rem;background:#f0fdf4;">🥗</div>
        <?php endif; ?>
        <div style="padding:0.6rem 0.7rem;flex:1;display:flex;flex-direction:column;gap:0.25rem;">
            <strong style="font-size:0.88rem;line-height:1.3;"><?= e($hp['name']) ?></strong>
            <?php
                $htags = array_filter(array_map('trim', explode(',', $hp['health_tags'] ?? '')));
                foreach (array_slice($htags, 0, 2) as $tag):
            ?>
            <span style="display:inline-block;font-size:0.7rem;background:rgba(74,222,128,0.12);color:#15803d;border-radius:5px;padding:0.1rem 0.4rem;margin:0.1rem 0;"><?= e(ucfirst($tag)) ?></span>
            <?php endforeach; ?>
            <span style="font-size:0.82rem;color:#15803d;font-weight:700;">₹<?= number_format((float)$hp['price'], 2) ?></span>
            <div
                data-product-id="<?= (int)$hp['id'] ?>"
                data-stock="<?= (int)($hp['stock'] ?? 99) ?>"
                data-btn-color="#22c55e"
                style="margin-top:auto;padding-top:0.4rem;"
            ></div>
        </div>
    </article>
    <?php endforeach; ?>
</section>
<?php endif; ?>

<section class="grid-section two-up">
    <!-- Orders table -->
    <article class="info-card">
        <div class="section-head">
            <h2>Your Orders</h2>
            <a href="<?= e(route_url('order-create')) ?>" style="font-size:0.88rem;">+ New Order</a>
        </div>

        <?php if (!$orders): ?>
            <p class="muted">No orders yet. Use the button above to place your first order.</p>
        <?php else: ?>
            <div class="responsive-table">
                <table>
                    <thead>
                    <tr>
                        <th>Order</th>
                        <th>Item</th>
                        <th>Status</th>
                        <th>ETA</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td><?= e($order['order_number']) ?></td>
                            <td><?= e($order['item_name']) ?></td>
                            <td><span class="badge <?= e(status_class($order['status'])) ?>"><?= e($order['status']) ?></span></td>
                            <td><?= e(format_datetime($order['estimated_delivery_at'])) ?></td>
                            <td style="white-space:nowrap;">
                                <a href="<?= e(route_url('order-show', ['id' => $order['id']])) ?>">Details</a>
                                <?php if ($order['status'] !== 'Delivered' && $order['driver_id']): ?>
                                    &nbsp;·&nbsp;
                                    <a href="<?= e(route_url('live-track', ['order_id' => $order['id']])) ?>"
                                       style="color:var(--accent);font-weight:600;">🔴 Live</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </article>

    <!-- Notifications -->
    <article class="info-card">
        <div class="section-head">
            <h2>Notifications</h2>
            <a href="<?= e(route_url('notifications-read')) ?>" style="font-size:0.88rem;">Mark all read</a>
        </div>

        <?php if (!$notifications): ?>
            <p class="muted">No notifications yet.</p>
        <?php else: ?>
            <div class="stack-list">
                <?php foreach ($notifications as $notification): ?>
                    <div class="stack-item <?= (int) $notification['is_read'] === 0 ? 'stack-item-unread' : '' ?>">
                        <strong><?= e($notification['title']) ?></strong>
                        <p><?= e($notification['message']) ?></p>
                        <small><?= e(format_datetime($notification['created_at'])) ?></small>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </article>
</section>
