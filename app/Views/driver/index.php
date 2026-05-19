<?php
/**
 * Driver Dashboard
 * - GPS broadcaster: pushes location to /api/location.php every 5 s
 * - Order management: accept, pick up, deliver
 * - Tracking update form per order
 */
?>
<style>
.gps-bar {
    display: flex;
    align-items: center;
    gap: 0.9rem;
    padding: 0.75rem 1.2rem;
    background: var(--bg-card);
    border: 1px solid var(--line-strong);
    border-radius: var(--radius, 12px);
    margin-bottom: 1.2rem;
    box-shadow: var(--shadow, 0 2px 8px rgba(0,0,0,0.05));
}

.gps-dot {
    width: 10px; height: 10px;
    border-radius: 50%;
    background: #aaa;
    flex-shrink: 0;
    transition: background 0.3s;
}
.gps-dot.on  { background: #22c55e; animation: gps-pulse 1.4s ease-in-out infinite; }
.gps-dot.off { background: #f59e0b; }
.gps-dot.err { background: #ef4444; }

@keyframes gps-pulse {
    0%,100%{box-shadow:0 0 0 0 rgba(34,197,94,0.4)}
    50%{box-shadow:0 0 0 6px rgba(34,197,94,0)}
}

.gps-label { font-size: 0.88rem; font-weight: 600; flex: 1; }
.gps-coords { font-size: 0.78rem; color: var(--muted, #888); font-family: monospace; }
.gps-toggle { font-size: 0.82rem; }
</style>

<section class="page-header">
    <div>
        <p class="eyebrow">Delivery Operations</p>
        <h1>Driver Dashboard</h1>
        <p class="muted">Your assigned orders. Accept, pick up, update tracking, and mark deliveries complete.</p>
    </div>
</section>

<!-- GPS Status Bar -->
<div class="gps-bar" id="gps-bar">
    <div class="gps-dot" id="gps-dot"></div>
    <span class="gps-label" id="gps-label">Location sharing: starting…</span>
    <span class="gps-coords" id="gps-coords"></span>
    <button class="button button-secondary button-small gps-toggle" id="gps-toggle" type="button">Pause</button>
</div>

<?php if (!$orders): ?>
    <section class="info-card">
        <p class="muted">No orders are assigned to you yet. Check back soon.</p>
    </section>
<?php endif; ?>

<?php foreach ($orders as $order): ?>
<?php
    $driverBadges = array_filter(array_map('trim', explode(',', (string) $order['handling_badges'])));
    $accepted     = !empty($order['driver_accepted']);
    $isDelivered  = $order['status'] === 'Delivered';
    $isPickedUp   = !empty($order['picked_up_at']) || $order['status'] === 'Out for Delivery';
?>
<section class="info-card admin-order-card">
    <div class="section-head">
        <div>
            <h2><?= e($order['order_number']) ?> — <?= e($order['item_name']) ?></h2>
            <p class="muted">
                Qty: <strong><?= (int)$order['quantity'] ?></strong>
                &nbsp;|&nbsp; ETA: <strong><?= e(format_datetime($order['estimated_delivery_at'])) ?></strong>
            </p>
        </div>
        <span class="badge <?= e(status_class($order['status'])) ?>"><?= e($order['status']) ?></span>
    </div>

    <!-- Customer & delivery info -->
    <div class="grid-section two-up" style="margin-bottom:1rem;">
        <div class="info-card" style="background:var(--bg-soft);box-shadow:none;padding:1rem;">
            <p style="margin:0 0 0.4rem;"><strong>👤 Customer</strong></p>
            <p style="margin:0 0 0.2rem;"><?= e($order['customer_name']) ?></p>
            <?php if (!empty($order['customer_phone'])): ?>
                <p style="margin:0 0 0.2rem;">📞 <a href="tel:<?= e($order['customer_phone']) ?>"><?= e($order['customer_phone']) ?></a></p>
            <?php elseif (!empty($order['receiver_phone'])): ?>
                <p style="margin:0 0 0.2rem;">📞 <a href="tel:<?= e($order['receiver_phone']) ?>"><?= e($order['receiver_phone']) ?></a></p>
            <?php endif; ?>
            <p style="margin:0.4rem 0 0;"><strong>📦 Items:</strong> <?= e($order['item_name']) ?> × <?= (int)$order['quantity'] ?></p>
            <?php if ($order['special_instructions']): ?>
                <p style="margin:0.4rem 0 0;font-size:0.88rem;" class="muted"><em><?= e($order['special_instructions']) ?></em></p>
            <?php endif; ?>
        </div>
        <div class="info-card" style="background:var(--bg-soft);box-shadow:none;padding:1rem;">
            <p style="margin:0 0 0.4rem;"><strong>📍 Delivery Info</strong></p>
            <p style="margin:0 0 0.25rem;font-size:0.9rem;"><strong>Customer:</strong> <?= e($order['receiver_name']) ?></p>
            <p style="margin:0 0 0.25rem;font-size:0.9rem;"><strong>Phone:</strong>
                <a href="tel:<?= e($order['receiver_phone']) ?>" style="color:var(--accent);"><?= e($order['receiver_phone']) ?></a>
            </p>
            <p style="margin:0 0 0.25rem;font-size:0.9rem;"><strong>Deliver to:</strong><br><?= e($order['delivery_address']) ?></p>
            <?php if ($driverBadges): ?>
                <div class="tag-row" style="margin-top:0.6rem;">
                    <?php foreach ($driverBadges as $badge): ?>
                        <span class="tag"><?= e($badge) ?></span>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!$isDelivered): ?>

    <!-- Quick-action buttons -->
    <div class="button-row" style="margin-bottom:1rem;flex-wrap:wrap;">
        <?php if (!$accepted): ?>
            <form method="POST" action="<?= e(route_url('driver-accept-order')) ?>">
                <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                <button class="button" type="submit" style="background:var(--teal);border-color:var(--teal);">✅ Accept Order</button>
            </form>
        <?php else: ?>
            <span class="badge badge-green" style="padding:0.5rem 1rem;">✅ Accepted</span>
        <?php endif; ?>

        <?php if ($accepted && !$isPickedUp): ?>
            <form method="POST" action="<?= e(route_url('driver-pickup-order')) ?>">
                <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                <button class="button" type="submit" style="background:var(--purple,#6c54a3);border-color:var(--purple,#6c54a3);">📦 Mark Picked Up</button>
            </form>
        <?php elseif ($isPickedUp): ?>
            <span class="badge badge-purple" style="padding:0.5rem 1rem;">📦 Picked Up</span>
        <?php endif; ?>

        <?php if ($isPickedUp): ?>
            <form method="POST" action="<?= e(route_url('driver-deliver-order')) ?>">
                <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                <input type="hidden" name="note" value="Order delivered to customer.">
                <button class="button" type="submit"
                        style="background:#22c55e;border-color:#22c55e;"
                        onclick="return confirm('Mark this order as Delivered?');">🏁 Mark Delivered</button>
            </form>
        <?php endif; ?>
    </div>

    <!-- Tracking update form -->
    <details>
        <summary style="cursor:pointer;color:var(--muted);font-size:0.9rem;padding:0.4rem 0;">▸ Update Tracking Details</summary>
        <form method="POST" action="<?= e(route_url('driver-update-order')) ?>" class="form-grid two-columns" style="margin-top:0.8rem;">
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
                <span>Location Label</span>
                <input type="text" name="location_label" value="<?= e($order['current_location_label']) ?>">
            </label>

            <label>
                <span>Latitude <small style="color:var(--muted)">(auto-filled by GPS)</small></span>
                <input type="text" name="latitude" id="track-lat-<?= (int)$order['id'] ?>"
                       value="<?= e((string) $order['current_lat']) ?>">
            </label>

            <label>
                <span>Longitude <small style="color:var(--muted)">(auto-filled by GPS)</small></span>
                <input type="text" name="longitude" id="track-lng-<?= (int)$order['id'] ?>"
                       value="<?= e((string) $order['current_lng']) ?>">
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
                <span>Delivery Note</span>
                <textarea name="note" rows="2" placeholder="e.g. Reached the delivery area, calling receiver."></textarea>
            </label>

            <fieldset class="full-width check-grid">
                <legend>Handling Indicators</legend>
                <?php foreach (config('handling_badges') as $badge): ?>
                    <label class="check-pill">
                        <input type="checkbox" name="handling_badges[]" value="<?= e($badge) ?>" <?= checked_value($badge, $driverBadges) ?>>
                        <span><?= e($badge) ?></span>
                    </label>
                <?php endforeach; ?>
            </fieldset>

            <div class="full-width">
                <button class="button button-secondary" type="submit">Submit Tracking Update</button>
            </div>
        </form>
    </details>

    <?php else: ?>
        <p style="margin:0;" class="muted">✅ This order was delivered on <?= e(format_datetime($order['delivered_at'] ?? '')) ?>.</p>
    <?php endif; ?>
</section>
<?php endforeach; ?>

<!-- GPS Location Broadcaster -->
<script>
(function () {
    'use strict';

    const API  = '<?= e(config('base_url')) ?>/api/location.php';
    const INTERVAL_MS = 5000;

    let watchId   = null;
    let timer     = null;
    let paused    = false;
    let lastLat   = null;
    let lastLng   = null;

    const dot    = document.getElementById('gps-dot');
    const label  = document.getElementById('gps-label');
    const coords = document.getElementById('gps-coords');
    const toggle = document.getElementById('gps-toggle');

    // IDs of lat/lng fields for auto-fill
    const latFields = document.querySelectorAll('[id^="track-lat-"]');
    const lngFields = document.querySelectorAll('[id^="track-lng-"]');

    function setStatus(state, msg) {
        dot.className = 'gps-dot ' + state;
        label.textContent = msg;
    }

    function fillTrackingFields(lat, lng) {
        latFields.forEach(f => f.value = lat.toFixed(6));
        lngFields.forEach(f => f.value = lng.toFixed(6));
    }

    async function pushLocation(lat, lng, extras) {
        try {
            const res = await fetch(API, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ latitude: lat, longitude: lng, ...extras }),
            });
            const data = await res.json();
            if (data.ok) {
                setStatus('on', 'Location sharing: active');
                coords.textContent = lat.toFixed(5) + ', ' + lng.toFixed(5);
                fillTrackingFields(lat, lng);
            } else {
                setStatus('err', 'Location sharing: server error');
            }
        } catch (_) {
            setStatus('off', 'Location sharing: connection issue');
        }
    }

    function onPosition(pos) {
        if (paused) return;
        lastLat = pos.coords.latitude;
        lastLng = pos.coords.longitude;
        pushLocation(lastLat, lastLng, {
            accuracy: pos.coords.accuracy,
            heading:  pos.coords.heading,
            speed:    pos.coords.speed,
        });
    }

    function onError(err) {
        const msgs = {
            1: 'Location permission denied. Please allow location access.',
            2: 'Position unavailable.',
            3: 'Location request timed out.',
        };
        setStatus('err', msgs[err.code] || 'Location error');
    }

    function start() {
        if (!navigator.geolocation) {
            setStatus('err', 'Geolocation not supported by this browser');
            return;
        }

        setStatus('off', 'Location sharing: acquiring GPS…');

        // Watch position continuously
        watchId = navigator.geolocation.watchPosition(onPosition, onError, {
            enableHighAccuracy: true,
            timeout: 10000,
            maximumAge: 3000,
        });

        // Fallback: also poll on interval in case watchPosition fires infrequently
        timer = setInterval(() => {
            if (!paused && lastLat !== null) {
                pushLocation(lastLat, lastLng, {});
            }
        }, INTERVAL_MS);
    }

    function stop() {
        if (watchId !== null) navigator.geolocation.clearWatch(watchId);
        if (timer !== null) clearInterval(timer);
        watchId = null;
        timer   = null;
    }

    toggle.addEventListener('click', () => {
        paused = !paused;
        if (paused) {
            setStatus('off', 'Location sharing: paused');
            toggle.textContent = 'Resume';
        } else {
            setStatus('on', 'Location sharing: active');
            toggle.textContent = 'Pause';
        }
    });

    // FIX: Push warehouse as the initial position every time the driver
    // opens their dashboard. The customer tracking map will show the driver
    // at the warehouse until the order is marked "Out for Delivery".
    (function seedWarehouse() {
        pushLocation(22.76681673284267, 75.90734989806201, { accuracy: null, heading: null, speed: null });
    })();

    // Start real GPS broadcast. The customer tracking page will only
    // MOVE the driver marker toward the customer when:
    //   (a) the order status is "Out for Delivery", AND
    //   (b) real GPS coordinates arrive here.
    // Before that, the tracking page keeps the driver pinned at the warehouse.
    start();

    // Clean up on page unload
    window.addEventListener('beforeunload', stop);
})();
</script>
