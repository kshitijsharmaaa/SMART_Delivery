<?php
$fs = new \App\Services\FreshnessService();

// Resolve expiry from the product linked to this order (if cart stored product_id)
// Fallback: look up product by item_name
$linkedProduct = null;
try {
    $stmt = \App\Core\Database::connection()->prepare(
        "SELECT * FROM products WHERE name = :name LIMIT 1"
    );
    $stmt->execute(['name' => $order['item_name']]);
    $linkedProduct = $stmt->fetch() ?: null;
} catch (\Throwable) {}

$expiryDate   = $linkedProduct['expiry_date'] ?? null;
$fScore       = $expiryDate ? $fs->scoreFromExpiry($expiryDate) : (int) $order['freshness_score'];
$fLabel       = $fs->label($fScore);
$fColor       = $fs->statusColor($fScore);
$isExpired    = $fs->isExpired($expiryDate);
$daysLeft     = $fs->daysUntilExpiry($expiryDate);

$freshnessLabel = $fLabel; // keep for legacy template usage
$currentBadges  = array_filter(array_map('trim', explode(',', (string) $order['handling_badges'])));
?>

<?php if ($isExpired): ?>
<div style="background:rgba(248,113,113,0.08);border:2px solid #ef4444;border-radius:12px;padding:1rem 1.4rem;margin-bottom:1.2rem;display:flex;align-items:flex-start;gap:1rem;">
    <span style="font-size:1.8rem;line-height:1;">⚠️</span>
    <div>
        <strong style="color:var(--red);font-size:1rem;">This product has expired</strong>
        <p style="margin:0.3rem 0 0;font-size:0.88rem;color:var(--red);">
            The item <strong><?= e($order['item_name']) ?></strong> had a best-before date of
            <strong><?= e(date('d M Y', strtotime($expiryDate))) ?></strong>.
            Please contact support or the admin — this order may need to be reviewed.
        </p>
    </div>
</div>
<?php elseif ($expiryDate && $daysLeft !== null && $daysLeft <= 3): ?>
<div style="background:rgba(251,146,60,0.07);border:2px solid #f97316;border-radius:12px;padding:1rem 1.4rem;margin-bottom:1.2rem;display:flex;align-items:flex-start;gap:1rem;">
    <span style="font-size:1.8rem;line-height:1;">🕐</span>
    <div>
        <strong style="color:#fb923c;font-size:1rem;">Product expiring <?= $daysLeft === 0 ? 'today' : 'in ' . $daysLeft . ' day(s)' ?></strong>
        <p style="margin:0.3rem 0 0;font-size:0.88rem;color:#fb923c;">
            <strong><?= e($order['item_name']) ?></strong> best-before date is
            <strong><?= e(date('d M Y', strtotime($expiryDate))) ?></strong>. Please use it promptly.
        </p>
    </div>
</div>
<?php elseif ($expiryDate && $fScore >= 85): ?>
<div style="background:#f0fdf4;border:1.5px solid #86efac;border-radius:12px;padding:0.8rem 1.4rem;margin-bottom:1.2rem;display:flex;align-items:center;gap:0.8rem;">
    <span style="font-size:1.4rem;">✅</span>
    <span style="font-size:0.88rem;color:var(--green);">
        <strong><?= e($order['item_name']) ?></strong> is fresh — best before
        <strong><?= e(date('d M Y', strtotime($expiryDate))) ?></strong>
        (<?= $daysLeft ?> day(s) remaining).
    </span>
</div>
<?php endif; ?>

<section class="page-header">
    <div>
        <p class="eyebrow">Order Tracking</p>
        <h1><?= e($order['order_number']) ?></h1>
        <p class="muted">Track the delivery flow, package safety, and the full event history for this order.</p>
    </div>
    <div class="hero-actions">
        <?php if ($order['status'] !== 'Delivered' && !empty($order['driver_id'])): ?>
            <a class="button" href="<?= e(route_url('live-track', ['order_id' => $order['id']])) ?>"
               style="background:linear-gradient(135deg,#d9722e,#e9a84c);display:inline-flex;align-items:center;gap:0.5rem;">
                <span style="width:8px;height:8px;background:#fff;border-radius:50%;animation:pulse-btn 1.2s ease-in-out infinite;"></span>
                Live Track
            </a>
        <?php endif; ?>
        <a class="button button-secondary" href="<?= e(route_url('dashboard')) ?>">← Dashboard</a>
    </div>
</section>
<style>
@keyframes pulse-btn {
    0%,100%{opacity:1;transform:scale(1)}
    50%{opacity:0.5;transform:scale(1.5)}
}
</style>

<section class="stats-grid">
    <article class="metric-card">
        <span>Current Status</span>
        <strong><?= e($order['status']) ?></strong>
    </article>
    <article class="metric-card">
        <span>Freshness Score</span>
        <strong style="color:<?= $fColor ?>;"><?= $fScore ?>/100</strong>
        <small style="color:<?= $fColor ?>;"><?= e($fLabel) ?></small>
    </article>
    <article class="metric-card">
        <span>Estimated Delivery</span>
        <strong><?= e(format_datetime($order['estimated_delivery_at'])) ?></strong>
    </article>
    <article class="metric-card">
        <span>Driver</span>
        <strong><?= e($order['driver_name'] ?: 'Not assigned yet') ?></strong>
    </article>
</section>

<!-- Leaflet CSS for live map in tracking overview -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<style>
#overview-map {
    width: 100%;
    height: 320px;
    border-radius: 10px;
    overflow: hidden;
    background: #e8f0e8;
    margin-bottom: 1rem;
    position: relative;
    z-index: 0;
}
.overview-map-placeholder {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    height: 100%;
    color: #999;
    font-size: 0.88rem;
    gap: 0.5rem;
}
/* Compact order summary */
.order-summary-compact .detail-list p {
    margin: 0;
    padding: 0.35rem 0;
    font-size: 0.84rem;
    border-bottom: 1px solid var(--line-strong);
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
}
.order-summary-compact .detail-list p:last-child { border-bottom: none; }
.order-summary-compact .detail-list strong { min-width: 90px; flex-shrink: 0; }
</style>

<section class="grid-section two-up">
    <article class="info-card">
        <div class="section-head">
            <h2>Tracking Overview</h2>
            <span class="badge <?= e(status_class($order['status'])) ?>"><?= e($order['status']) ?></span>
        </div>

        <!-- Live Leaflet map -->
        <div id="overview-map">
            <div class="overview-map-placeholder" id="overview-map-msg">
                <span style="font-size:1.5rem;">📍</span>
                <span>Requesting your location…</span>
            </div>
        </div>

        <div class="tracking-meta" style="font-size:0.88rem;margin-bottom:1rem;">
            <p><strong>Location:</strong> <span data-track-location><?= e($order['current_location_label']) ?></span></p>
            <p><strong>ETA:</strong> <span data-track-eta><?= e(format_datetime($order['estimated_delivery_at'])) ?></span></p>
            <p><strong>Delay Reason:</strong> <span data-track-delay><?= e($order['delay_reason'] ?: 'No delay reported') ?></span></p>
        </div>

        <div class="timeline">
            <?php foreach ($trackingFeed as $point): ?>
                <div class="timeline-item">
                    <span class="timeline-dot"></span>
                    <div>
                        <strong><?= e($point['status']) ?></strong>
                        <p><?= e($point['location_label']) ?><?= $point['note'] ? ' - ' . e($point['note']) : '' ?></p>
                        <small><?= e(format_datetime($point['created_at'])) ?></small>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </article>

    <article class="info-card order-summary-compact">
        <div class="section-head">
            <h2>Order Summary</h2>
        </div>

        <div class="detail-list">
            <p><strong>Item:</strong> <?= e($order['item_name']) ?> (<?= (int) $order['quantity'] ?>)</p>
            <p><strong>Category:</strong> <?= e($order['category']) ?></p>
            <p><strong>Receiver:</strong> You (<?= e($order['receiver_name']) ?>)</p>
            <p><strong>Phone:</strong> <?= e($order['receiver_phone']) ?></p>
            <p><strong>Delivery Address:</strong> <?= e($order['delivery_address']) ?></p>
            <?php if (!empty($order['coupon_code'])): ?>
            <p>
                <strong>Coupon Applied:</strong>
                <span style="font-family:monospace;font-weight:700;color:#15803d;"><?= e($order['coupon_code']) ?></span>
                <?php if ((float)($order['coupon_discount'] ?? 0) > 0): ?>
                    <span style="color:#15803d;font-size:0.88rem;"> — −₹<?= number_format((float)$order['coupon_discount'], 2) ?> discount</span>
                <?php endif; ?>
            </p>
            <?php endif; ?>
            <?php if (!empty($order['grand_total'])): ?>
            <p><strong>Grand Total:</strong> <span style="font-weight:700;color:var(--accent-dark);">₹<?= number_format((float)$order['grand_total'], 2) ?></span></p>
            <?php endif; ?>
            <?php if ($expiryDate): ?>
            <p>
                <strong>Expiry:</strong>
                <span style="color:<?= $fColor ?>;font-weight:600;">
                    <?= e(date('d M Y', strtotime($expiryDate))) ?>
                    <?php if ($isExpired): ?>
                        — <span style="color:#ef4444;">⚠ EXPIRED</span>
                    <?php elseif ($daysLeft !== null && $daysLeft <= 3): ?>
                        — <?= $daysLeft === 0 ? '⚠ Today!' : '⏳ ' . $daysLeft . ' day(s) left' ?>
                    <?php else: ?>
                        — <?= $daysLeft ?> day(s) remaining
                    <?php endif; ?>
                </span>
            </p>
            <?php endif; ?>
            <p>
                <strong>Freshness:</strong>
                <span style="color:<?= $fColor ?>;font-weight:700;"><?= $fScore ?>/100 — <?= e($fLabel) ?></span>
            </p>
            <?php if (!empty($order['special_instructions'])): ?>
            <p><strong>Instructions:</strong> <?= e($order['special_instructions']) ?></p>
            <?php endif; ?>

            <?php
                $handledItems = [];
                if (!empty($order['unavailable_items_handled'])) {
                    $decoded = json_decode($order['unavailable_items_handled'], true);
                    if (is_array($decoded) && $decoded) {
                        $handledItems = $decoded;
                    }
                }
            ?>
            <?php if ($handledItems): ?>
            <div class="handled-items-log">
                <h4>🔄 Unavailable Items Handled at Checkout</h4>
                <?php foreach ($handledItems as $hi): ?>
                <div class="handled-item-row">
                    <span style="font-weight:600;"><?= e($hi['original_product_name'] ?? 'Unknown') ?></span>
                    <?php if (($hi['action'] ?? '') === 'replaced'): ?>
                        <span style="color:var(--muted);">→</span>
                        <span style="color:var(--green);font-weight:600;">Replaced with <?= e($hi['replacement_name'] ?? 'alternative') ?></span>
                    <?php elseif (($hi['action'] ?? '') === 'removed'): ?>
                        <span style="color:#b91c1c;font-weight:600;">Removed</span>
                        <?php if (!empty($hi['refund_requested'])): ?>
                            <span style="background:rgba(240,180,41,0.10);color:var(--accent);font-size:0.75rem;padding:0.1rem 0.5rem;border-radius:999px;">Refund requested</span>
                        <?php endif; ?>
                    <?php else: ?>
                        <span style="color:var(--muted);"><?= e($hi['action'] ?? '—') ?></span>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Freshness bar -->
        <div style="margin:0.6rem 0 0.8rem;padding:0 0.1rem;">
            <div style="height:6px;background:#f0f0f0;border-radius:6px;">
                <div style="width:<?= $fScore ?>%;height:100%;background:<?= $fColor ?>;border-radius:6px;transition:width 0.5s;"></div>
            </div>
        </div>

        <div class="tag-row">
            <?php if ($currentBadges): ?>
                <?php foreach ($currentBadges as $badge): ?>
                    <span class="tag"><?= e($badge) ?></span>
                <?php endforeach; ?>
            <?php else: ?>
                <span class="tag">Standard handling</span>
            <?php endif; ?>
        </div>

        <?php if (current_user()['role'] === 'customer' && (int) $order['customer_available'] === 0 && $order['status'] !== 'Delivered'): ?>
            <form method="POST" action="<?= e(route_url('availability-confirm')) ?>" class="inline-form">
                <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                <button class="button button-secondary" type="submit">Confirm I am available for delivery</button>
            </form>
        <?php endif; ?>

        <?php include dirname(__DIR__) . '/partials/substitution_response_panel.php'; ?>
    </article>
</section>

<section class="info-card">
    <div class="section-head">
        <h2>Delivery History</h2>
    </div>
    <div class="stack-list">
        <?php foreach ($history as $event): ?>
            <div class="stack-item">
                <strong><?= e(ucwords(str_replace('_', ' ', $event['event_type']))) ?></strong>
                <?php
                    // Strip any lat/lng coordinates from description before display
                    $cleanDesc = preg_replace('/\s*[\(\[]?\s*-?\d+\.\d+\s*,\s*-?\d+\.\d+\s*[\)\]]?/', '', (string) $event['description']);
                    $cleanDesc = preg_replace('/(lat(itude)?|lng|lon(gitude)?)[\s:=]+[-\d.]+[,\s]*/i', '', $cleanDesc);
                    $cleanDesc = trim($cleanDesc, " ,;-\t\n");
                ?>
                <p><?= e($cleanDesc) ?></p>
                <small><?= e(format_datetime($event['created_at'])) ?><?= $event['actor_name'] ? ' by ' . e($event['actor_name']) : '' ?></small>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- Leaflet for Tracking Overview live map -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(function () {
    'use strict';

    var mapEl = document.getElementById('overview-map');
    var msgEl = document.getElementById('overview-map-msg');
    if (!mapEl) return;

    var map = null;
    var userMarker = null;
    var driverMarker = null;
    var routeLine = null;

    // Driver location from API (if available)
    var ORDER_ID = <?= (int) $order['id'] ?>;
    var DRIVER_API = '<?= e(config('base_url')) ?>/api/driver_location.php?order_id=' + ORDER_ID;

    var driverIcon = L.divIcon({
        className: '',
        html: '<div style="width:36px;height:36px;background:linear-gradient(135deg,#d9722e,#e9a84c);border-radius:50% 50% 50% 0;transform:rotate(-45deg);border:3px solid white;box-shadow:0 4px 12px rgba(217,114,46,0.4);display:grid;place-items:center;"><span style="transform:rotate(45deg);font-size:14px;">🚴</span></div>',
        iconSize: [36, 36],
        iconAnchor: [18, 36],
    });

    var userIcon = L.divIcon({
        className: '',
        html: '<div style="width:32px;height:32px;background:#3b82f6;border-radius:50%;border:3px solid white;box-shadow:0 4px 12px rgba(59,130,246,0.4);display:grid;place-items:center;font-size:14px;">📍</div>',
        iconSize: [32, 32],
        iconAnchor: [16, 32],
    });

    function initMap(lat, lng) {
        if (map) return;
        if (msgEl) msgEl.style.display = 'none';
        map = L.map('overview-map', {
            center: [lat, lng],
            zoom: 14,
            zoomControl: true,
        });
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
            maxZoom: 19,
        }).addTo(map);

        // Place user marker
        userMarker = L.marker([lat, lng], { icon: userIcon })
            .addTo(map)
            .bindPopup('<strong>Your Location</strong>');
    }

    function updateDriverOnMap(dLat, dLng) {
        if (!map) return;
        if (!driverMarker) {
            driverMarker = L.marker([dLat, dLng], { icon: driverIcon })
                .addTo(map)
                .bindPopup('<strong>Driver</strong><br>Live position');
        } else {
            driverMarker.setLatLng([dLat, dLng]);
        }
        // Draw route line
        if (userMarker) {
            var uPos = userMarker.getLatLng();
            if (routeLine) map.removeLayer(routeLine);
            routeLine = L.polyline([[dLat, dLng], [uPos.lat, uPos.lng]], {
                color: '#d9722e',
                weight: 3,
                opacity: 0.7,
                dashArray: '8 6',
            }).addTo(map);
            map.fitBounds([[dLat, dLng], [uPos.lat, uPos.lng]], { padding: [40, 40] });
        }
    }

    async function pollDriver() {
        try {
            var res = await fetch(DRIVER_API, { credentials: 'same-origin' });
            var data = await res.json();
            if (data.ok && data.location) {
                var loc = data.location;
                updateDriverOnMap(parseFloat(loc.latitude), parseFloat(loc.longitude));
            }
        } catch (_) {}
    }

    // Request browser geolocation
    if ('geolocation' in navigator) {
        if (msgEl) msgEl.querySelector('span:last-child').textContent = 'Requesting your location…';
        navigator.geolocation.getCurrentPosition(
            function (pos) {
                var lat = pos.coords.latitude;
                var lng = pos.coords.longitude;
                initMap(lat, lng);
                pollDriver();
                setInterval(pollDriver, 10000);
            },
            function (err) {
                // Fallback: show map at default city coords, still show driver
                if (msgEl) msgEl.querySelector('span:last-child').textContent = 'Location access denied — showing driver position only';
                var fallbackLat = <?= (float) ($order['current_lat'] ?? 22.7196) ?>;
                var fallbackLng = <?= (float) ($order['current_lng'] ?? 75.8577) ?>;
                initMap(fallbackLat, fallbackLng);
                pollDriver();
                setInterval(pollDriver, 10000);
            },
            { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
        );
    } else {
        if (msgEl) msgEl.querySelector('span:last-child').textContent = 'Geolocation not supported by your browser.';
    }

    // Also keep the tracking-meta updated
    var trackWidget = document.querySelector('[data-track-location]') ? { dataset: { endpoint: 'api/tracking.php?order_id=<?= (int) $order['id'] ?>' } } : null;
    if (trackWidget) {
        async function refreshMeta() {
            try {
                var res = await fetch(trackWidget.dataset.endpoint, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                var payload = await res.json();
                if (!payload.ok) return;
                var o = payload.order || {};
                var locEl = document.querySelector('[data-track-location]');
                var etaEl = document.querySelector('[data-track-eta]');
                var delEl = document.querySelector('[data-track-delay]');
                if (locEl) locEl.textContent = o.location_label || 'Unknown';
                if (etaEl) etaEl.textContent = o.estimated_delivery_at || 'Not available';
                if (delEl) delEl.textContent = o.delay_reason || 'No delay reported';
            } catch (_) {}
        }
        refreshMeta();
        setInterval(refreshMeta, 15000);
    }
})();
</script>
