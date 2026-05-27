/**
 * TEMS GPS Dashboard — 2D (Leaflet) + 3D (MapLibre GL)
 */
(function () {
    'use strict';

    const cfg = window.TEMS_MAP_CONFIG || {};
    const API_URL = cfg.apiUrl || '';
    const BASE_URL = cfg.baseUrl || '';
    const PH_BOUNDS = L.latLngBounds([[4.5, 116.5], [21.0, 126.5]]);
    const DEFAULT_CENTER = [14.5995, 120.9842];
    const DEFAULT_ZOOM = 13;
    const ACCURACY_MAX_M = 50;

    let map2d = null;
    let map3d = null;
    let streetLayer = null;
    let satelliteLayer = null;
    let activeMode = '2d';
    let activeBase = 'street';
    let officerMarkers2d = [];
    let violationMarkers2d = [];
    let officerMarkers3d = [];
    let violationMarkers3d = [];
    let myMarker2d = null;
    let myCircle2d = null;
    let refreshTimer = null;
    let lastData = null;

    function $(id) {
        return document.getElementById(id);
    }

    function init2DMap() {
        const el = $('map2d');
        if (!el || map2d) return;

        map2d = L.map(el, {
            center: DEFAULT_CENTER,
            zoom: DEFAULT_ZOOM,
            minZoom: 8,
            maxZoom: 19,
            maxBounds: PH_BOUNDS,
            maxBoundsViscosity: 1.0,
            worldCopyJump: false,
            zoomControl: true,
            attributionControl: true,
        });

        streetLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap',
        }).addTo(map2d);

        satelliteLayer = L.tileLayer(
            'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
            { maxZoom: 19, attribution: '&copy; Esri' }
        );

        setTimeout(() => map2d.invalidateSize(true), 100);
        window.addEventListener('resize', () => {
            if (activeMode === '2d' && map2d) map2d.invalidateSize(true);
        });
    }

    function init3DMap(center, zoom) {
        const el = $('map3d');
        if (!el || typeof maplibregl === 'undefined') {
            console.warn('MapLibre GL not loaded');
            return;
        }
        if (map3d) {
            map3d.setCenter([center[1], center[0]]);
            map3d.setZoom(zoom);
            map3d.resize();
            return;
        }

        map3d = new maplibregl.Map({
            container: el,
            style: 'https://tiles.openfreemap.org/styles/liberty',
            center: [center[1], center[0]],
            zoom: zoom,
            pitch: 58,
            bearing: -20,
            maxBounds: [[116.5, 4.5], [126.5, 21.0]],
            antialias: true,
        });

        map3d.addControl(new maplibregl.NavigationControl({ visualizePitch: true }), 'bottom-right');

        map3d.on('load', () => {
            add3DBuildings();
            if (lastData) render3DMarkers(lastData);
            map3d.resize();
        });
    }

    function add3DBuildings() {
        if (!map3d || !map3d.isStyleLoaded()) return;
        const layers = map3d.getStyle().layers || [];
        let labelLayerId;
        for (const layer of layers) {
            if (layer.type === 'symbol' && layer.layout && layer.layout['text-field']) {
                labelLayerId = layer.id;
                break;
            }
        }
        if (map3d.getSource('openmaptiles')) {
            if (!map3d.getLayer('3d-buildings')) {
                map3d.addLayer(
                    {
                        id: '3d-buildings',
                        source: 'openmaptiles',
                        'source-layer': 'building',
                        type: 'fill-extrusion',
                        minzoom: 14,
                        paint: {
                            'fill-extrusion-color': '#c8d0e0',
                            'fill-extrusion-height': ['coalesce', ['get', 'render_height'], ['get', 'height'], 12],
                            'fill-extrusion-base': ['coalesce', ['get', 'render_min_height'], 0],
                            'fill-extrusion-opacity': 0.75,
                        },
                    },
                    labelLayerId
                );
            }
        }
    }

    function statusColor(status) {
        if (status === 'online') return '#22c55e';
        if (status === 'break') return '#eab308';
        return '#94a3b8';
    }

    function clearMarkers2d() {
        officerMarkers2d.forEach((m) => map2d.removeLayer(m));
        violationMarkers2d.forEach((m) => map2d.removeLayer(m));
        officerMarkers2d = [];
        violationMarkers2d = [];
    }

    function clearMarkers3d() {
        officerMarkers3d.forEach((m) => m.remove());
        violationMarkers3d.forEach((m) => m.remove());
        officerMarkers3d = [];
        violationMarkers3d = [];
    }

    function render2DMarkers(data) {
        if (!map2d) return;
        clearMarkers2d();

        data.officers.forEach((o) => {
            if (o.lat == null || o.lng == null) return;
            const color = o.is_online ? statusColor(o.duty_status) : statusColor('offline');
            const m = L.circleMarker([o.lat, o.lng], {
                radius: 9,
                color: '#fff',
                weight: 2,
                fillColor: color,
                fillOpacity: 0.95,
            })
                .addTo(map2d)
                .bindPopup(
                    `<strong>${escapeHtml(o.full_name)}</strong><br>Badge: ${escapeHtml(o.badge_number)}<br>` +
                        `Status: ${escapeHtml(o.duty_status)}<br>` +
                        (o.accuracy != null ? `Accuracy: ${Math.round(o.accuracy)}m` : '')
                );
            officerMarkers2d.push(m);
        });

        data.violations.forEach((v) => {
            const m = L.circleMarker([v.lat, v.lng], {
                radius: 7,
                color: '#fff',
                weight: 2,
                fillColor: '#ef4444',
                fillOpacity: 0.9,
            })
                .addTo(map2d)
                .bindPopup(`<a href="${v.url}"><strong>${escapeHtml(v.title)}</strong></a><br>${escapeHtml(v.info)}`);
            violationMarkers2d.push(m);
        });

        const all = [...officerMarkers2d, ...violationMarkers2d];
        if (all.length && !myMarker2d) {
            const group = L.featureGroup(all);
            const b = group.getBounds();
            if (b.isValid()) {
                map2d.fitBounds(b, { padding: [48, 48], maxZoom: 15 });
            }
        }
    }

    function render3DMarkers(data) {
        if (!map3d) return;
        clearMarkers3d();

        data.officers.forEach((o) => {
            if (o.lat == null || o.lng == null) return;
            const color = o.is_online ? statusColor(o.duty_status) : statusColor('offline');
            const el = document.createElement('div');
            el.className = 'map-marker-officer';
            el.style.background = color;
            el.title = o.full_name;

            const m = new maplibregl.Marker({ element: el, anchor: 'bottom' })
                .setLngLat([o.lng, o.lat])
                .setPopup(
                    new maplibregl.Popup({ offset: 28 }).setHTML(
                        `<strong>${escapeHtml(o.full_name)}</strong><br>${escapeHtml(o.badge_number)}`
                    )
                )
                .addTo(map3d);
            officerMarkers3d.push(m);
        });

        data.violations.forEach((v) => {
            const el = document.createElement('div');
            el.className = 'map-marker-violation';
            const m = new maplibregl.Marker({ element: el, anchor: 'bottom' })
                .setLngLat([v.lng, v.lat])
                .setPopup(
                    new maplibregl.Popup({ offset: 24 }).setHTML(
                        `<a href="${v.url}"><strong>${escapeHtml(v.title)}</strong></a>`
                    )
                )
                .addTo(map3d);
            violationMarkers3d.push(m);
        });
    }

    function escapeHtml(s) {
        const d = document.createElement('div');
        d.textContent = s || '';
        return d.innerHTML;
    }

    function updateStats(data) {
        $('statActiveOfficers').textContent = data.stats.active_officers;
        $('statViolations').textContent = data.stats.violations;
        $('statLastUpdate').textContent = data.updated_at;
        $('officerCountBadge').textContent = data.stats.active_officers;
    }

    function renderOfficerList(data) {
        const list = $('officerList');
        const search = ($('officerSearch')?.value || '').toLowerCase();
        const statusFilter = $('statusFilter')?.value || 'all';

        const filtered = data.officers.filter((o) => {
            const matchSearch =
                !search ||
                (o.full_name && o.full_name.toLowerCase().includes(search)) ||
                (o.badge_number && o.badge_number.toLowerCase().includes(search));
            const matchStatus =
                statusFilter === 'all' ||
                (statusFilter === 'online' && o.is_online) ||
                o.duty_status === statusFilter;
            return matchSearch && matchStatus;
        });

        if (!filtered.length) {
            list.innerHTML = '<div class="officer-empty">No officers match your filters.</div>';
            return;
        }

        list.innerHTML = filtered
            .map((o) => {
                const dot = o.is_online ? o.duty_status : 'offline';
                return `<button type="button" class="officer-item" data-lat="${o.lat}" data-lng="${o.lng}" data-id="${o.id}">
                    <span class="officer-dot officer-dot-${dot}"></span>
                    <span class="officer-item-body">
                        <span class="officer-item-name">${escapeHtml(o.full_name)}</span>
                        <span class="officer-item-meta">${escapeHtml(o.badge_number)} · ${escapeHtml(o.station || '—')}</span>
                        ${o.accuracy != null ? `<span class="officer-item-acc">±${Math.round(o.accuracy)}m</span>` : ''}
                    </span>
                    <i class="bi bi-geo-alt text-primary"></i>
                </button>`;
            })
            .join('');

        list.querySelectorAll('.officer-item').forEach((btn) => {
            btn.addEventListener('click', () => {
                const lat = parseFloat(btn.dataset.lat);
                const lng = parseFloat(btn.dataset.lng);
                if (isNaN(lat) || isNaN(lng)) return;
                flyTo(lat, lng, 16);
            });
        });
    }

    function flyTo(lat, lng, zoom) {
        if (activeMode === '2d' && map2d) {
            map2d.flyTo([lat, lng], zoom, { duration: 0.8 });
        } else if (activeMode === '3d' && map3d) {
            map3d.flyTo({ center: [lng, lat], zoom, pitch: 58, bearing: -20, duration: 1200 });
        }
    }

    async function fetchData() {
        const res = await fetch(API_URL, { credentials: 'same-origin' });
        if (!res.ok) throw new Error('Failed to load map data');
        return res.json();
    }

    async function refresh() {
        try {
            const data = await fetchData();
            lastData = data;
            updateStats(data);
            renderOfficerList(data);
            if (activeMode === '2d') render2DMarkers(data);
            else render3DMarkers(data);
        } catch (e) {
            console.error(e);
        }
    }

    function show2D() {
        activeMode = '2d';
        $('map2d')?.classList.remove('d-none');
        $('map3d')?.classList.add('d-none');
        $('viewModeLabel').textContent = '2D Map';
        $('toggle3dBtn')?.classList.remove('active');
        setTimeout(() => {
            if (map2d) map2d.invalidateSize(true);
            if (lastData) render2DMarkers(lastData);
        }, 80);
    }

    function show3D() {
        activeMode = '3d';
        $('map2d')?.classList.add('d-none');
        $('map3d')?.classList.remove('d-none');
        $('viewModeLabel').textContent = '3D Map';
        $('toggle3dBtn')?.classList.add('active');

        const c = map2d ? map2d.getCenter() : { lat: DEFAULT_CENTER[0], lng: DEFAULT_CENTER[1] };
        const z = map2d ? map2d.getZoom() : 15;
        init3DMap([c.lat, c.lng], Math.max(z, 15));
        setTimeout(() => {
            if (map3d) map3d.resize();
            if (lastData) render3DMarkers(lastData);
        }, 150);
    }

    function updateMyLocation() {
        if (!navigator.geolocation) {
            alert('GPS not supported in this browser.');
            return;
        }
        navigator.geolocation.getCurrentPosition(
            (pos) => {
                const { latitude, longitude, accuracy } = pos.coords;
                $('myCoord').textContent = latitude.toFixed(6) + ', ' + longitude.toFixed(6);
                $('myAccuracy').textContent = Math.round(accuracy) + ' m';
                $('myAccuracy').className = accuracy <= ACCURACY_MAX_M ? 'text-success' : 'text-danger';

                if (accuracy > ACCURACY_MAX_M) {
                    alert(
                        'GPS accuracy is ' +
                            Math.round(accuracy) +
                            'm. Move to an open area until accuracy is 50m or better.'
                    );
                    return;
                }

                if (map2d) {
                    const latlng = [latitude, longitude];
                    if (!myMarker2d) {
                        myMarker2d = L.marker(latlng).addTo(map2d).bindPopup('Your location');
                    } else {
                        myMarker2d.setLatLng(latlng);
                    }
                    if (!myCircle2d) {
                        myCircle2d = L.circle(latlng, {
                            radius: accuracy,
                            color: '#4f46e5',
                            fillColor: '#818cf8',
                            fillOpacity: 0.12,
                        }).addTo(map2d);
                    } else {
                        myCircle2d.setLatLng(latlng).setRadius(accuracy);
                    }
                    map2d.flyTo(latlng, 17, { duration: 0.6 });
                }

                if (activeMode === '3d' && map3d) {
                    map3d.flyTo({
                        center: [longitude, latitude],
                        zoom: 17,
                        pitch: 58,
                        duration: 1000,
                    });
                }

                if (cfg.canUpdateLocation && cfg.updateUrl) {
                    fetch(cfg.updateUrl, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        credentials: 'same-origin',
                        body: JSON.stringify({
                            latitude,
                            longitude,
                            accuracy,
                            duty_status: 'online',
                        }),
                    }).then(() => refresh());
                }
            },
            (err) => alert('GPS error: ' + err.message),
            { enableHighAccuracy: true, maximumAge: 0, timeout: 20000 }
        );
    }

    function setupAutoRefresh() {
        if (refreshTimer) clearInterval(refreshTimer);
        if ($('autoRefresh')?.checked) {
            refreshTimer = setInterval(refresh, 5000);
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        init2DMap();

        $('refreshBtn')?.addEventListener('click', refresh);
        $('autoRefresh')?.addEventListener('change', setupAutoRefresh);
        $('officerSearch')?.addEventListener('input', () => lastData && renderOfficerList(lastData));
        $('statusFilter')?.addEventListener('change', () => lastData && renderOfficerList(lastData));
        $('myLocationBtn')?.addEventListener('click', updateMyLocation);
        $('toggle3dBtn')?.addEventListener('click', () => {
            if (activeMode === '2d') show3D();
            else show2D();
        });
        $('basemapToggle')?.addEventListener('click', () => {
            if (activeMode !== '2d' || !map2d) return;
            if (activeBase === 'street') {
                map2d.removeLayer(streetLayer);
                satelliteLayer.addTo(map2d);
                activeBase = 'satellite';
            } else {
                map2d.removeLayer(satelliteLayer);
                streetLayer.addTo(map2d);
                activeBase = 'street';
            }
        });

        refresh().then(setupAutoRefresh);
    });
})();
