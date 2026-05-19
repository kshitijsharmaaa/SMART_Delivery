<?php
/**
 * Admin — Live Driver Map
 * Shows all active driver positions on a single map.
 * Polls /api/admin_locations.php every 6 s.
 */
?>

<style>
.admin-map-shell {
    display: grid;
    grid-template-columns: 1fr 320px;
    gap: 1.4rem;
    align-items: start;
}

#admin-live-map {
    width: 100%;
    height: 560px;
    border-radius: var(--radius, 12px);
    overflow: hidden;
}

.driver-list-card {
    background: var(--bg-card);
    border: 1px solid var(--line-strong);
    border-radius: var(--radius, 12px);
    padding: 1.4rem;
    box-shadow: var(--shadow, 0 2px 8px rgba(0,0,0,0.06));
}

.driver-list-card h3 {
    font-size: 0.85rem;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    color: var(--muted, #888);
    margin: 0 0 1rem;
}

.driver-row {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.65rem 0;
    border-bottom: 1px solid var(--line-strong);
    cursor: pointer;
    transition: background 0.15s;
    border-radius: 6px;
    padding-left: 0.4rem;
}
.driver-row:last-child { border-bottom: none; }
.driver-row:hover { background: rgba(217,114,46,0.05); }

.driver-avatar {
    width: 36px; height: 36px;
    border-radius: 50%;
    background: linear-gradient(135deg,#f6d7b5,#fbe8cc);
    display: grid;
    place-items: center;
    font-size: 1rem;
    flex-shrink: 0;
}

.driver-info { flex: 1; min-width: 0; }
.driver-name { font-weight: 600; font-size: 0.9rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.driver-meta { font-size: 0.75rem; color: var(--muted, #888); }

.driver-status-dot {
    width: 9px; height: 9px;
    border-radius: 50%;
    background: #22c55e;
    flex-shrink: 0;
    animation: pulse-dot 1.4s ease-in-out infinite;
}

@keyframes pulse-dot {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.4; }
}

.no-drivers-msg {
    text-align: center;
    color: var(--muted, #888);
    font-size: 0.88rem;
    padding: 1.5rem 0;
}

.map-stats {
    display: flex;
    gap: 1rem;
    margin-bottom: 1rem;
}
.map-stat {
    flex: 1;
    background: var(--bg-card);
    border: 1px solid var(--line-strong);
    border-radius: 10px;
    padding: 0.8rem 1rem;
    text-align: center;
}
.map-stat strong { display: block; font-size: 1.5rem; font-weight: 800; }
.map-stat span { font-size: 0.78rem; color: var(--muted); }

@media (max-width: 860px) {
    .admin-map-shell { grid-template-columns: 1fr; }
    #admin-live-map  { height: 360px; }
}
</style>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

<section class="page-header">
    <div>
        <p class="eyebrow">Operations</p>
        <h1>Live Driver Map</h1>
        <p class="muted">Real-time positions of all active drivers. Updates every 6 seconds.</p>
    </div>
    <div class="hero-actions">
        <a class="button button-secondary" href="<?= e(route_url('admin-dashboard')) ?>">← Dashboard</a>
    </div>
</section>

<div class="map-stats">
    <div class="map-stat">
        <strong id="stat-active">—</strong>
        <span>Active Drivers</span>
    </div>
    <div class="map-stat">
        <strong id="stat-total"><?= count($drivers) ?></strong>
        <span>Total Drivers</span>
    </div>
    <div class="map-stat">
        <strong id="stat-last">—</strong>
        <span>Last Refresh</span>
    </div>
</div>

<div class="admin-map-shell">
    <article class="info-card" style="padding:0;overflow:hidden;">
        <div id="admin-live-map"></div>
    </article>

    <div class="driver-list-card">
        <h3>Active Drivers</h3>
        <div id="driver-list">
            <?php if (!$drivers): ?>
                <div class="no-drivers-msg" id="no-drivers">No drivers online right now.</div>
            <?php else: ?>
                <?php foreach ($drivers as $d): ?>
                    <div class="driver-row"
                         data-lat="<?= (float)$d['latitude'] ?>"
                         data-lng="<?= (float)$d['longitude'] ?>"
                         data-id="<?= (int)$d['driver_id'] ?>">
                        <div class="driver-avatar">🚴</div>
                        <div class="driver-info">
                            <div class="driver-name"><?= e($d['driver_name']) ?></div>
                            <div class="driver-meta">Updated <?= e($d['updated_at']) ?></div>
                        </div>
                        <div class="driver-status-dot"></div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(function () {
    'use strict';

    const API_URL  = '<?= e(config('base_url')) ?>/api/admin_locations.php';
    const POLL_MS  = 6000;
    const INDORE   = [22.7196, 75.8577]; // default centre

    const map = L.map('admin-live-map', {
        center: INDORE,
        zoom: 13,
    });

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
        maxZoom: 19,
    }).addTo(map);

    const markers = {};  // driver_id → L.marker

    function makeIcon(name) {
        return L.divIcon({
            className: '',
            html: `<div style="
                width:38px;height:38px;
                background:linear-gradient(135deg,#d9722e,#e9a84c);
                border-radius:50% 50% 50% 0;
                transform:rotate(-45deg);
                border:3px solid white;
                box-shadow:0 4px 12px rgba(217,114,46,0.4);
                display:grid;place-items:center;
            "><span style="transform:rotate(45deg);font-size:15px;">🚴</span></div>`,
            iconSize: [38, 38],
            iconAnchor: [19, 38],
            popupAnchor: [0, -40],
        });
    }

    function fmtTime(ts) {
        return new Date(ts * 1000).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' });
    }

    function updateMap(drivers) {
        const activeIds = new Set();

        drivers.forEach(d => {
            const id  = d.driver_id;
            const lat = parseFloat(d.latitude);
            const lng = parseFloat(d.longitude);
            activeIds.add(id);

            if (markers[id]) {
                markers[id].setLatLng([lat, lng]);
                markers[id].getPopup().setContent(`<strong>${d.driver_name}</strong><br>Updated: ${d.updated_at}`);
            } else {
                markers[id] = L.marker([lat, lng], { icon: makeIcon(d.driver_name) })
                    .addTo(map)
                    .bindPopup(`<strong>${d.driver_name}</strong><br>Updated: ${d.updated_at}`);
            }
        });

        // Remove stale markers
        Object.keys(markers).forEach(id => {
            if (!activeIds.has(parseInt(id))) {
                map.removeLayer(markers[id]);
                delete markers[id];
            }
        });

        // Fit all markers
        const allLatLngs = drivers.map(d => [parseFloat(d.latitude), parseFloat(d.longitude)]);
        if (allLatLngs.length > 0) {
            map.fitBounds(allLatLngs, { padding: [40, 40] });
        }
    }

    function updateDriverList(drivers) {
        const list = document.getElementById('driver-list');
        const stat = document.getElementById('stat-active');
        stat.textContent = drivers.length;

        if (drivers.length === 0) {
            list.innerHTML = '<div class="no-drivers-msg">No drivers online right now.</div>';
            return;
        }

        list.innerHTML = drivers.map(d => `
            <div class="driver-row"
                 onclick="window._zoomDriver(${d.driver_id})"
                 style="cursor:pointer;">
                <div class="driver-avatar">🚴</div>
                <div class="driver-info">
                    <div class="driver-name">${d.driver_name}</div>
                    <div class="driver-meta">Updated ${d.updated_at}</div>
                </div>
                <div class="driver-status-dot"></div>
            </div>
        `).join('');
    }

    window._zoomDriver = function (driverId) {
        const m = markers[driverId];
        if (m) {
            map.setView(m.getLatLng(), 16);
            m.openPopup();
        }
    };

    async function poll() {
        try {
            const res  = await fetch(API_URL, { credentials: 'same-origin' });
            const data = await res.json();
            if (!data.ok) return;

            updateMap(data.drivers);
            updateDriverList(data.drivers);

            const lastEl = document.getElementById('stat-last');
            if (lastEl) lastEl.textContent = fmtTime(data.ts);
        } catch (_) { /* network blip */ }
    }

    // Initial data from PHP
    const initialDrivers = <?= json_encode($drivers) ?>;
    if (initialDrivers.length > 0) {
        updateMap(initialDrivers);
        updateDriverList(initialDrivers);
    }

    poll();
    setInterval(poll, POLL_MS);

    // Sidebar click-to-zoom (for PHP-rendered rows on first load)
    document.querySelectorAll('.driver-row[data-lat]').forEach(row => {
        row.addEventListener('click', () => {
            const lat = parseFloat(row.dataset.lat);
            const lng = parseFloat(row.dataset.lng);
            const id  = parseInt(row.dataset.id);
            map.setView([lat, lng], 16);
            if (markers[id]) markers[id].openPopup();
        });
    });

})();
</script>
