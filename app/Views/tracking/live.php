<?php
/**
 * Live order tracking page — customer & admin view.
 * Uses Leaflet.js (open-source, no API key needed).
 * Polls /api/driver_location.php every 5 s.
 *
 * FIX SUMMARY:
 *  1. Warehouse (22.76681673284267, 75.90734989806201) is always the source marker.
 *  2. Customer delivery_lat/delivery_lng is the destination marker.
 *  3. Route polyline: warehouse → driver (dashed orange) + driver → destination (solid green).
 *  4. When no real GPS: simulates driver movement along the straight-line route.
 *  5. ETA and distance computed from driver position to customer destination.
 *  6. Refresh issues fixed: map.invalidateSize() called after container render.
 */

$isOutForDelivery = in_array($order['status'], ['Out for Delivery', 'Dispatched', 'Picked Up'], true);
$isDelivered      = $order['status'] === 'Delivered';

$statusSteps = [
    'Order Confirmed'  => 1,
    'Packed'           => 2,
    'Dispatched'       => 3,
    'Out for Delivery' => 4,
    'Delivered'        => 5,
    'Delayed'          => 3,
];
$currentStep = $statusSteps[$order['status']] ?? 1;

// Warehouse constants (PHP-side)
use App\Services\TrackingService;
$warehouseLat   = TrackingService::WAREHOUSE_LAT;
$warehouseLng   = TrackingService::WAREHOUSE_LNG;
$warehouseLabel = TrackingService::WAREHOUSE_LABEL;

// Customer destination — may be null if order was placed without geolocation
$destLat = !empty($order['delivery_lat']) ? (float) $order['delivery_lat'] : null;
$destLng = !empty($order['delivery_lng']) ? (float) $order['delivery_lng'] : null;
$hasDestCoords = ($destLat !== null && $destLng !== null);
?>

<style>
/* ── Live Tracking Styles ─────────────────────────────────── */
.track-shell {
    display: grid;
    grid-template-columns: 1fr 380px;
    gap: 1.4rem;
    align-items: start;
    padding: 0 0 2rem;
}

#live-map {
    width: 100%;
    height: 480px;
    border-radius: var(--radius, 12px);
    overflow: hidden;
    background: #e8f0e8;
    position: relative;
}

.map-loading {
    position: absolute;
    inset: 0;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    background: rgba(255,255,255,0.9);
    z-index: 1000;
    gap: 0.8rem;
    font-size: 0.9rem;
    color: var(--muted, #888);
}

.map-spinner {
    width: 36px; height: 36px;
    border: 3px solid #eee;
    border-top-color: var(--accent);
    border-radius: 50%;
    animation: spin 0.9s linear infinite;
}

@keyframes spin { to { transform: rotate(360deg); } }

.status-steps {
    display: flex;
    align-items: center;
    gap: 0;
    margin: 0 0 1.2rem;
    overflow-x: auto;
    padding-bottom: 0.2rem;
}

.step-item {
    display: flex;
    flex-direction: column;
    align-items: center;
    flex: 1;
    position: relative;
    min-width: 72px;
}

.step-item::before {
    content: '';
    position: absolute;
    top: 14px;
    left: 50%;
    width: 100%;
    height: 2px;
    background: #e0e0e0;
    z-index: 0;
}
.step-item:last-child::before { display: none; }

.step-dot {
    width: 28px; height: 28px;
    border-radius: 50%;
    border: 2.5px solid #e0e0e0;
    background: var(--bg-card);
    display: grid;
    place-items: center;
    font-size: 0.75rem;
    position: relative;
    z-index: 1;
    transition: all 0.3s;
}

.step-item.done .step-dot  { background: #22c55e; border-color: #22c55e; color: white; }
.step-item.active .step-dot {
    background: #d9722e;
    border-color: var(--accent);
    color: white;
    box-shadow: 0 0 0 4px rgba(217,114,46,0.18);
}
.step-item.done::before { background: #22c55e; }

.step-label {
    font-size: 0.68rem;
    color: var(--muted, #888);
    margin-top: 0.4rem;
    text-align: center;
    white-space: nowrap;
}
.step-item.active .step-label { color: var(--accent); font-weight: 700; }
.step-item.done  .step-label  { color: #22c55e; }

.track-panel { display: flex; flex-direction: column; gap: 1rem; }

.track-card {
    background: var(--bg-card);
    border: 1px solid var(--line-strong);
    border-radius: var(--radius, 12px);
    padding: 1.4rem;
    box-shadow: var(--shadow, 0 2px 8px rgba(0,0,0,0.06));
}

.track-card h3 {
    font-size: 0.9rem;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    color: var(--muted, #888);
    margin: 0 0 0.9rem;
}

.eta-display {
    font-size: 2.4rem;
    font-weight: 800;
    color: var(--accent);
    line-height: 1;
    margin: 0 0 0.3rem;
}

.eta-label { font-size: 0.85rem; color: var(--muted, #888); }

.live-dot {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    font-size: 0.78rem;
    font-weight: 700;
    color: #22c55e;
    text-transform: uppercase;
    letter-spacing: 0.08em;
}

.live-dot::before {
    content: '';
    width: 8px; height: 8px;
    border-radius: 50%;
    background: #22c55e;
    animation: pulse-dot 1.4s ease-in-out infinite;
}

@keyframes pulse-dot {
    0%, 100% { opacity: 1; transform: scale(1); }
    50% { opacity: 0.5; transform: scale(1.4); }
}

.sim-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    font-size: 0.72rem;
    font-weight: 600;
    color: #f59e0b;
    background: rgba(245,158,11,0.1);
    border-radius: 999px;
    padding: 0.2rem 0.6rem;
}

.info-row {
    display: flex;
    justify-content: space-between;
    font-size: 0.88rem;
    padding: 0.5rem 0;
    border-bottom: 1px solid var(--line-strong);
}
.info-row:last-child { border-bottom: none; }
.info-row strong { font-weight: 600; }

.no-dest-msg {
    background: rgba(245,158,11,0.08);
    border: 1px solid rgba(245,158,11,0.3);
    border-radius: 8px;
    padding: 0.8rem 1rem;
    font-size: 0.82rem;
    color: #92400e;
    margin-bottom: 0.5rem;
}

@media (max-width: 860px) {
    .track-shell { grid-template-columns: 1fr; }
    #live-map { height: 320px; }
}
</style>

<!-- Leaflet CSS -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

<!-- Page header -->
<section class="page-header">
    <div>
        <p class="eyebrow">Live Tracking</p>
        <h1><?= e($order['order_number']) ?></h1>
        <p class="muted">Real-time driver location and estimated delivery time.</p>
    </div>
    <div class="hero-actions">
        <a class="button button-secondary" href="<?= e(route_url('order-show', ['id' => $order['id']])) ?>">
            Order Details
        </a>
        <?php if (current_user()['role'] === 'admin'): ?>
            <a class="button button-secondary" href="<?= e(route_url('admin-driver-map')) ?>">All Drivers Map</a>
        <?php endif; ?>
    </div>
</section>

<!-- Status progress steps -->
<section class="info-card" style="margin-bottom:1rem;">
    <div class="status-steps">
        <?php
        $steps = [
            1 => ['label' => 'Confirmed', 'icon' => '✓'],
            2 => ['label' => 'Packed',    'icon' => '📦'],
            3 => ['label' => 'Dispatched','icon' => '🏭'],
            4 => ['label' => 'En Route',  'icon' => '🚴'],
            5 => ['label' => 'Delivered', 'icon' => '✅'],
        ];
        foreach ($steps as $n => $step):
            $cls = $n < $currentStep ? 'done' : ($n === $currentStep ? 'active' : '');
        ?>
            <div class="step-item <?= $cls ?>">
                <div class="step-dot"><?= $n < $currentStep ? '✓' : $step['icon'] ?></div>
                <div class="step-label"><?= e($step['label']) ?></div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- Main tracking layout -->
<div class="track-shell">

    <!-- Map -->
    <article class="info-card" style="padding:0;overflow:hidden;position:relative;">
        <div id="live-map">
            <div class="map-loading" id="map-loading">
                <div class="map-spinner"></div>
                <span>Loading map…</span>
            </div>
        </div>
    </article>

    <!-- Side panel -->
    <div class="track-panel">

        <!-- ETA card -->
        <div class="track-card">
            <h3>Estimated Arrival</h3>
            <?php if ($isDelivered): ?>
                <div class="eta-display" style="color:#22c55e;font-size:1.8rem;">Delivered ✅</div>
                <div class="eta-label">Order completed</div>
            <?php else: ?>
                <div class="eta-display" id="eta-display">
                    <?= $etaMinutes !== null ? $etaMinutes : '—' ?>
                </div>
                <div class="eta-label" id="eta-label">
                    <?= $etaMinutes !== null ? 'minutes away' : 'Calculating…' ?>
                </div>
                <div id="dist-display" style="font-size:0.82rem;color:var(--muted);margin-top:0.4rem;"></div>
            <?php endif; ?>
        </div>

        <!-- Live status card -->
        <div class="track-card">
            <h3>Current Status</h3>
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:0.8rem;gap:0.5rem;flex-wrap:wrap;">
                <span class="badge <?= e(status_class($order['status'])) ?>"><?= e($order['status']) ?></span>
                <?php if (!$isDelivered): ?>
                    <span class="live-dot" id="live-indicator">LIVE</span>
                    <span class="sim-badge" id="sim-badge" style="display:none;">⚡ Simulated</span>
                <?php endif; ?>
            </div>
            <div class="info-row">
                <span>Driver</span>
                <strong><?= e($order['driver_name'] ?: 'Not assigned') ?></strong>
            </div>
            <div class="info-row">
                <span>Location</span>
                <strong id="location-label"><?= e($order['current_location_label'] ?: 'Updating…') ?></strong>
            </div>
            <div class="info-row">
                <span>Last Update</span>
                <strong id="last-update">—</strong>
            </div>
        </div>

        <!-- Order summary card -->
        <div class="track-card">
            <h3>Delivery Info</h3>
            <?php if (!$hasDestCoords): ?>
            <div class="no-dest-msg">
                📍 Destination coordinates not captured at checkout. Map shows warehouse origin only.
            </div>
            <?php endif; ?>
            <div class="info-row">
                <span>Item</span>
                <strong><?= e($order['item_name']) ?></strong>
            </div>
            <div class="info-row">
                <span>Deliver to</span>
                <strong><?= e(mb_strimwidth($order['delivery_address'], 0, 35, '…')) ?></strong>
            </div>
            <div class="info-row">
                <span>Scheduled ETA</span>
                <strong><?= e(format_datetime($order['estimated_delivery_at'])) ?></strong>
            </div>
        </div>

    </div>
</div>

<!-- Leaflet JS -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(function () {
    'use strict';

    /* ── Constants (PHP → JS) ──────────────────────────────────────────── */
    const ORDER_ID        = <?= (int) $order['id'] ?>;
    const IS_DELIVERED    = <?= $isDelivered ? 'true' : 'false' ?>;
    // Driver moves toward customer ONLY when out for delivery.
    // For all earlier statuses the driver marker is pinned at the warehouse.
    const IS_OUT_FOR_DELIVERY = <?= $isOutForDelivery ? 'true' : 'false' ?>;
    const ORDER_STATUS    = '<?= addslashes($order['status']) ?>';
    const POLL_MS         = 5000;
    const API_URL         = '<?= e(config('base_url')) ?>/api/driver_location.php?order_id=' + ORDER_ID;

    // Warehouse = fixed source marker (always shown)
    const WAREHOUSE = {
        lat   : <?= (float) $warehouseLat ?>,
        lng   : <?= (float) $warehouseLng ?>,
        label : '<?= addslashes($warehouseLabel) ?>',
    };

    // Customer destination (null when no coords were saved at checkout)
    const DEST_LAT = <?= $hasDestCoords ? (float) $destLat : 'null' ?>;
    const DEST_LNG = <?= $hasDestCoords ? (float) $destLng : 'null' ?>;
    const DEST_ADDR = '<?= addslashes($order['delivery_address']) ?>';
    const HAS_DEST  = <?= $hasDestCoords ? 'true' : 'false' ?>;

    /* ── Map init ──────────────────────────────────────────────────────── */
    // Centre on warehouse first; fitBounds will adjust once we have both markers
    const map = L.map('live-map', {
        center     : [WAREHOUSE.lat, WAREHOUSE.lng],
        zoom       : 14,
        zoomControl: true,
    });

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
        maxZoom    : 19,
    }).addTo(map);

    // Fix grey tiles when container was hidden during load
    setTimeout(() => map.invalidateSize(), 400);

    document.getElementById('map-loading').style.display = 'none';

    /* ── Custom icons ──────────────────────────────────────────────────── */
    function makeIcon(emoji, bg, size) {
        return L.divIcon({
            className: '',
            html: `<div style="
                width:${size}px;height:${size}px;
                background:${bg};
                border-radius:50%;
                border:3px solid white;
                box-shadow:0 4px 12px rgba(0,0,0,0.25);
                display:grid;place-items:center;
                font-size:${Math.round(size*0.45)}px;
            ">${emoji}</div>`,
            iconSize  : [size, size],
            iconAnchor: [size/2, size/2],
        });
    }

    const warehouseIcon = makeIcon('🏭', '#3b82f6', 40);
    const driverIcon    = L.divIcon({
        className: '',
        html: `<div style="
            width:40px;height:40px;
            background:linear-gradient(135deg,#d9722e,#e9a84c);
            border-radius:50% 50% 50% 0;
            transform:rotate(-45deg);
            border:3px solid white;
            box-shadow:0 4px 12px rgba(217,114,46,0.45);
            display:grid;place-items:center;
        "><span style="transform:rotate(45deg);font-size:16px;">🚴</span></div>`,
        iconSize  : [40, 40],
        iconAnchor: [20, 40],
    });
    const destIcon = makeIcon('📍', '#22c55e', 38);

    /* ── Fixed markers ─────────────────────────────────────────────────── */
    // 1. Warehouse marker (always visible)
    const warehouseMarker = L.marker([WAREHOUSE.lat, WAREHOUSE.lng], { icon: warehouseIcon })
        .addTo(map)
        .bindPopup(`<strong>${WAREHOUSE.label}</strong><br>Driver start / Pickup point`);

    // 2. Customer destination marker (only when coords exist)
    let destMarker = null;
    if (HAS_DEST) {
        destMarker = L.marker([DEST_LAT, DEST_LNG], { icon: destIcon })
            .addTo(map)
            .bindPopup(`<strong>Delivery Address</strong><br>${DEST_ADDR}`);
        map.fitBounds([[WAREHOUSE.lat, WAREHOUSE.lng], [DEST_LAT, DEST_LNG]], { padding: [50, 50] });
    }

    /* ── Route layers ──────────────────────────────────────────────────── */
    let driverMarker   = null;
    let warehouseRoute = null;  // warehouse → driver (dashed, shows path already covered)
    let driverRoute    = null;  // driver → destination (solid, shows remaining path)

    /* ── Haversine distance (km) ───────────────────────────────────────── */
    function distKm(lat1, lng1, lat2, lng2) {
        const R = 6371;
        const dLat = (lat2 - lat1) * Math.PI / 180;
        const dLng = (lng2 - lng1) * Math.PI / 180;
        const a = Math.sin(dLat/2)**2 +
                  Math.cos(lat1 * Math.PI/180) * Math.cos(lat2 * Math.PI/180) * Math.sin(dLng/2)**2;
        return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
    }

    /* ── Update driver position on map ────────────────────────────────── */
    function setDriverPosition(lat, lng) {
        // Place / move driver marker
        if (!driverMarker) {
            driverMarker = L.marker([lat, lng], { icon: driverIcon })
                .addTo(map)
                .bindPopup('<strong>Driver</strong><br>Live position');
        } else {
            driverMarker.setLatLng([lat, lng]);
        }

        // Warehouse → driver line (dashed grey — already travelled)
        if (warehouseRoute) map.removeLayer(warehouseRoute);
        warehouseRoute = L.polyline(
            [[WAREHOUSE.lat, WAREHOUSE.lng], [lat, lng]],
            { color: '#94a3b8', weight: 2, opacity: 0.6, dashArray: '6 5' }
        ).addTo(map);

        // Driver → destination line (solid orange — remaining)
        if (driverRoute) map.removeLayer(driverRoute);
        if (HAS_DEST) {
            driverRoute = L.polyline(
                [[lat, lng], [DEST_LAT, DEST_LNG]],
                { color: '#d9722e', weight: 3, opacity: 0.85, dashArray: '10 6' }
            ).addTo(map);

            // Distance badge
            const km  = distKm(lat, lng, DEST_LAT, DEST_LNG);
            const el  = document.getElementById('dist-display');
            if (el) el.textContent = km < 1
                ? Math.round(km * 1000) + ' m remaining'
                : km.toFixed(2) + ' km remaining';

            // Keep both source + destination in view
            const bounds = [
                [WAREHOUSE.lat, WAREHOUSE.lng],
                [lat, lng],
                [DEST_LAT, DEST_LNG],
            ];
            map.fitBounds(bounds, { padding: [50, 50] });
        } else {
            map.setView([lat, lng], 14);
        }
    }

    /* ── UI panel updater ─────────────────────────────────────────────── */
    // NOTE: map/driver positioning is handled entirely in poll() below.
    // updateUI only updates the side-panel text (ETA, last-update, badges).
    function fmtTime(ts) {
        return new Date(ts * 1000).toLocaleTimeString([], {
            hour: '2-digit', minute: '2-digit', second: '2-digit'
        });
    }

    function updateUI(data) {
        const simBadge = document.getElementById('sim-badge');

        // "Simulated" badge visibility
        if (simBadge) simBadge.style.display = data.is_simulated ? 'inline-flex' : 'none';

        // "Last Update" timestamp — only for real GPS pings
        if (data.location && !data.is_simulated) {
            const lastEl = document.getElementById('last-update');
            if (lastEl) lastEl.textContent = fmtTime(data.ts);
        }

        // ETA panel
        const etaEl    = document.getElementById('eta-display');
        const etaLabel = document.getElementById('eta-label');
        if (etaEl && data.eta_min !== null && data.eta_min !== undefined) {
            etaEl.textContent = data.eta_min > 0 ? data.eta_min : '<1';
            if (etaLabel) etaLabel.textContent = 'minutes away';
        }
    }

    /* ── Simulation (when Out for Delivery but no real GPS) ──────────── */
    // RULE: Driver marker stays at warehouse for ALL statuses except
    // "Out for Delivery". Movement toward customer only happens then.
    //
    // Simulation animates warehouse → customer when status IS out for
    // delivery but the driver hasn't shared GPS yet. Cycles every ~4 min
    // so it never falsely "delivers" the order on screen.
    let simStep     = 0;
    const SIM_STEPS = 120;   // steps per animation cycle
    const SIM_TICK  = 2000;  // ms per step (120 steps × 2 s = 4 min cycle)

    function simulateStep() {
        if (!HAS_DEST) return;
        const t   = simStep / SIM_STEPS;
        // Animate 0% → 90% of route only — never reach destination
        const progress = t * 0.90;
        const lat = WAREHOUSE.lat + (DEST_LAT - WAREHOUSE.lat) * progress;
        const lng = WAREHOUSE.lng + (DEST_LNG - WAREHOUSE.lng) * progress;
        setDriverPosition(lat, lng);
        simStep = (simStep + 1) % SIM_STEPS;
    }

    /* ── Polling ─────────────────────────────────────────────────────── */
    let simTimer = null;

    async function poll() {
        try {
            const res  = await fetch(API_URL, { credentials: 'same-origin' });
            const data = await res.json();
            if (!data.ok) return;

            // is_active_delivery = true only when status is Out for Delivery / Dispatched / Picked Up.
            // For all earlier stages the driver is pinned at the warehouse on the customer's map.
            const outForDelivery = !!data.is_active_delivery;

            if (data.location && !data.is_simulated) {
                // ── Real GPS from driver device ──────────────────────────
                if (outForDelivery) {
                    // Driver is en route → show their real position
                    const lat = parseFloat(data.location.latitude);
                    const lng = parseFloat(data.location.longitude);
                    setDriverPosition(lat, lng);
                } else {
                    // Driver still at warehouse (confirmed/packed/dispatched) →
                    // ignore real GPS coords, keep marker at warehouse
                    setDriverPosition(WAREHOUSE.lat, WAREHOUSE.lng);
                }
                // Real GPS → stop simulation
                if (simTimer) { clearInterval(simTimer); simTimer = null; }

            } else {
                // ── No real GPS yet ──────────────────────────────────────
                if (outForDelivery && HAS_DEST) {
                    // Out for delivery but no GPS → simulate movement to customer
                    if (!simTimer) {
                        simTimer = setInterval(simulateStep, SIM_TICK);
                    }
                } else {
                    // Pre-delivery stage → keep driver at warehouse, no animation
                    if (simTimer) { clearInterval(simTimer); simTimer = null; }
                    setDriverPosition(WAREHOUSE.lat, WAREHOUSE.lng);
                }
            }

            // Update side-panel text (ETA, timestamps, badges)
            updateUI(data);

            // Add destination marker if API now returns coords
            if (data.destination && !HAS_DEST && !destMarker) {
                const d = data.destination;
                destMarker = L.marker([d.latitude, d.longitude], { icon: destIcon })
                    .addTo(map)
                    .bindPopup(`<strong>Delivery Address</strong><br>${d.label}`);
            }

        } catch (_) {
            // network blip — silently retry
        }
    }

    if (!IS_DELIVERED) {
        poll();                       // immediate first call
        setInterval(poll, POLL_MS);  // then every 5 s
    }

    /* ── Initial driver marker (server-side bootstrap) ─────────────────
       Always start at warehouse. The poll() above will move the marker
       only if the order is actually Out for Delivery with real GPS.    */
    setDriverPosition(WAREHOUSE.lat, WAREHOUSE.lng);

})();
</script>
