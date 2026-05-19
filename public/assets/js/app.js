document.addEventListener('DOMContentLoaded', () => {
    const trackingWidgets = document.querySelectorAll('.tracking-widget');

    trackingWidgets.forEach((widget) => {
        const endpoint = widget.dataset.endpoint;
        if (!endpoint) {
            return;
        }

        const loadTracking = async () => {
            try {
                const response = await fetch(endpoint, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });

                if (!response.ok) {
                    return;
                }

                const payload = await response.json();
                if (!payload.ok) {
                    return;
                }

                renderRoute(widget, payload.points || []);
                updateMeta(widget, payload.order || {});
            } catch (error) {
                console.error('Tracking refresh failed', error);
            }
        };

        loadTracking();
        window.setInterval(loadTracking, 15000);
    });
});

function updateMeta(widget, order) {
    const locationNode = widget.querySelector('[data-track-location]');
    const etaNode = widget.querySelector('[data-track-eta]');
    const delayNode = widget.querySelector('[data-track-delay]');

    if (locationNode) {
        locationNode.textContent = order.location_label || 'Unknown';
    }

    if (etaNode) {
        etaNode.textContent = order.estimated_delivery_at || 'Not available';
    }

    if (delayNode) {
        delayNode.textContent = order.delay_reason || 'No delay reported';
    }
}

function renderRoute(widget, points) {
    const svg = widget.querySelector('.route-map');
    if (!svg || !Array.isArray(points) || points.length === 0) {
        return;
    }

    const width = 320;
    const height = 200;
    const padding = 22;
    const lats = points.map((point) => Number(point.latitude));
    const lngs = points.map((point) => Number(point.longitude));
    const minLat = Math.min(...lats);
    const maxLat = Math.max(...lats);
    const minLng = Math.min(...lngs);
    const maxLng = Math.max(...lngs);

    const scaleX = (value) => {
        if (maxLng === minLng) {
            return width / 2;
        }
        return padding + ((value - minLng) / (maxLng - minLng)) * (width - padding * 2);
    };

    const scaleY = (value) => {
        if (maxLat === minLat) {
            return height / 2;
        }
        return height - padding - ((value - minLat) / (maxLat - minLat)) * (height - padding * 2);
    };

    svg.innerHTML = '';

    const routePoints = points.map((point) => {
        return {
            x: scaleX(Number(point.longitude)),
            y: scaleY(Number(point.latitude)),
            status: point.status,
            label: point.location_label,
        };
    });

    const polyline = document.createElementNS('http://www.w3.org/2000/svg', 'polyline');
    polyline.setAttribute('points', routePoints.map((point) => `${point.x},${point.y}`).join(' '));
    polyline.setAttribute('class', 'route-line');
    svg.appendChild(polyline);

    routePoints.forEach((point, index) => {
        const circle = document.createElementNS('http://www.w3.org/2000/svg', 'circle');
        circle.setAttribute('cx', String(point.x));
        circle.setAttribute('cy', String(point.y));
        circle.setAttribute('r', index === routePoints.length - 1 ? '7' : '5');
        circle.setAttribute('class', index === routePoints.length - 1 ? 'route-point route-point-current' : 'route-point');
        svg.appendChild(circle);
    });
}
