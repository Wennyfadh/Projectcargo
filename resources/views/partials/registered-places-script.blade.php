@php
    $dbLocations = \App\Models\Location::query()
        ->select('id', 'unlocode', 'name', 'facility_type', 'address', 'city', 'country_code', 'latitude', 'longitude')
        ->where('facility_type', '!=', 'AIRPORT')
        ->whereNotNull('latitude')
        ->whereNotNull('longitude')
        ->get();

    $registeredStores = [
        [
            'name' => 'Pabrik Utama PT Mayora Indah Tbk (Jatake)',
            'category' => 'factory',
            'category_label' => 'Pabrik Manufaktur Mayora',
            'rating' => 4.9,
            'snippet' => '"Pusat produksi utama Kopiko, Astor & Beng-Beng"',
            'city' => 'Tangerang, Banten',
            'country' => 'ID',
            'address' => 'Jl. Telesonik No.1, Jatake, Jatiuwung, Tangerang',
            'lat' => -6.1912,
            'lng' => 106.5772,
        ],
        [
            'name' => 'Pabrik PT Mayora Indah Tbk (Cikupa)',
            'category' => 'factory',
            'category_label' => 'Pabrik Manufaktur Mayora',
            'rating' => 4.8,
            'snippet' => '"Fasilitas ekspor biskuit & wafer Cikupa"',
            'city' => 'Kab. Tangerang, Banten',
            'country' => 'ID',
            'address' => 'Jl. Raya Serang Km. 31, Cikupa, Tangerang',
            'lat' => -6.2248,
            'lng' => 106.5194,
        ],
        [
            'name' => 'Depo & Toko Mitra Mayora Jakarta Barat',
            'category' => 'store',
            'category_label' => 'Toko & Distributor Resmi',
            'rating' => 4.7,
            'snippet' => '"Stok lengkap produk Mayora, pengiriman cepat"',
            'city' => 'Jakarta Barat, DKI Jakarta',
            'country' => 'ID',
            'address' => 'Jl. Tomang Raya No. 21-23, Palmerah, Jakarta Barat',
            'lat' => -6.1754,
            'lng' => 106.7985,
        ],
        [
            'name' => 'Toko & Distributor Resmi Mayora Surabaya',
            'category' => 'store',
            'category_label' => 'Toko & Distributor Resmi',
            'rating' => 4.8,
            'snippet' => '"Pusat distribusi resmi area Jawa Timur"',
            'city' => 'Surabaya, Jawa Timur',
            'country' => 'ID',
            'address' => 'Kawasan Pergudangan Margomulyo, Surabaya',
            'lat' => -7.2345,
            'lng' => 112.6778,
        ],
        [
            'name' => 'Puregold Price Club Store (Mitra Resmi)',
            'category' => 'store',
            'category_label' => 'Mitra Ritel Internasional',
            'rating' => 4.6,
            'snippet' => '"Mitra ritel resmi Kopiko & Torabika Filipina"',
            'city' => 'Manila',
            'country' => 'PH',
            'address' => '900 Romualdez St, Paco, Manila, Philippines',
            'lat' => 14.5826,
            'lng' => 120.9904,
        ],
        [
            'name' => 'FairPrice Hub & Toko Mitra Singapore',
            'category' => 'store',
            'category_label' => 'Mitra Ritel Internasional',
            'rating' => 4.7,
            'snippet' => '"Hub distribusi & ritel produk ekspor Singapura"',
            'city' => 'Jurong, Singapore',
            'country' => 'SG',
            'address' => '1 Joo Koon Circle, Singapore',
            'lat' => 1.3275,
            'lng' => 103.6789,
        ],
    ];

    $placesPayload = [];
    foreach ($dbLocations as $loc) {
        $placesPayload[] = [
            'name' => $loc->name,
            'category' => $loc->facility_type === 'WAREHOUSE' ? 'factory' : 'hub',
            'category_label' => $loc->facility_type === 'WAREHOUSE' ? 'Gudang Logistik Mayora' : 'Hub Pelabuhan / Bandara',
            'rating' => null,
            'snippet' => $loc->unlocode ? ($loc->unlocode . ' · ' . ($loc->city ?? '')) : ($loc->city ?? ''),
            'city' => $loc->city ?: $loc->name,
            'country' => $loc->country_code ?: '',
            'address' => $loc->address ?: ($loc->unlocode . ' · ' . ($loc->city ?? '')),
            'lat' => (float) $loc->latitude,
            'lng' => (float) $loc->longitude,
        ];
    }
    foreach ($registeredStores as $st) {
        $placesPayload[] = $st;
    }

    $regionLabelsPayload = [
        ['name' => 'Jakarta & Tangerang (ID)', 'lat' => -6.18, 'lng' => 106.75, 'color' => '#34d399', 'size' => 0.72],
        ['name' => 'Surabaya (ID)', 'lat' => -7.25, 'lng' => 112.75, 'color' => '#6ee7b7', 'size' => 0.58],
        ['name' => 'Singapore (SG)', 'lat' => 1.35, 'lng' => 103.82, 'color' => '#38bdf8', 'size' => 0.65],
        ['name' => 'Manila (PH)', 'lat' => 14.59, 'lng' => 120.98, 'color' => '#a5b4fc', 'size' => 0.62],
        ['name' => 'Bangkok (TH)', 'lat' => 13.75, 'lng' => 100.50, 'color' => '#7dd3fc', 'size' => 0.56],
        ['name' => 'Ho Chi Minh (VN)', 'lat' => 10.82, 'lng' => 106.63, 'color' => '#7dd3fc', 'size' => 0.56],
        ['name' => 'Shanghai (CN)', 'lat' => 31.23, 'lng' => 121.47, 'color' => '#93c5fd', 'size' => 0.62],
        ['name' => 'Tokyo (JP)', 'lat' => 35.67, 'lng' => 139.65, 'color' => '#93c5fd', 'size' => 0.62],
        ['name' => 'Dubai (AE)', 'lat' => 25.20, 'lng' => 55.27, 'color' => '#fcd34d', 'size' => 0.60],
        ['name' => 'Rotterdam (NL)', 'lat' => 51.92, 'lng' => 4.47, 'color' => '#6ee7b7', 'size' => 0.60],
        ['name' => 'Los Angeles (US)', 'lat' => 34.05, 'lng' => -118.24, 'color' => '#38bdf8', 'size' => 0.60],
        ['name' => 'Sydney (AU)', 'lat' => -33.86, 'lng' => 151.20, 'color' => '#7dd3fc', 'size' => 0.56],
    ];
@endphp
<script>
    window.CARGOTRACE_REGISTERED_PLACES = @json($placesPayload);
    window.CARGOTRACE_REGION_LABELS = @json($regionLabelsPayload);
    window.CARGOTRACE_NEARBY_PLACES_URL = @json(route('places.nearby'));

    window.ensureCargoTraceRoutePane = function(leafletMap) {
        if (!leafletMap || typeof leafletMap.getPane !== 'function') return undefined;
        let pane = leafletMap.getPane('ctRoutePane');
        if (!pane) {
            pane = leafletMap.createPane('ctRoutePane');
            pane.style.zIndex = 435;
            pane.style.pointerEvents = 'auto';
        }
        return 'ctRoutePane';
    };

    window.renderCargoTracePlaces2D = function(leafletMap, targetGroup) {
        if (!leafletMap || typeof L === 'undefined') return null;
        const group = targetGroup || L.layerGroup().addTo(leafletMap);
        let dynamicPlaces = [];
        let fetchTimer = null;
        let lastFetchKey = '';

        const esc = (v) => String(v ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));

        function getCategoryMeta(cat) {
            const ico = (n) => (typeof window.ctSvgIcon === 'function' ? window.ctSvgIcon(n, 'h-3 w-3 text-white') : '');
            switch (cat) {
                case 'cafe':     return { icon: ico('store'), bg: '#dc2626', border: '#fca5a5', label: 'Kafe & Kuliner' };
                case 'food':     return { icon: ico('store'), bg: '#d97706', border: '#fcd34d', label: 'Restoran & Kuliner' };
                case 'store':    return { icon: ico('store'), bg: '#ea580c', border: '#fdba74', label: 'Toko / Mitra Terdaftar' };
                case 'factory':  return { icon: ico('factory'), bg: '#059669', border: '#6ee7b7', label: 'Pabrik / Gudang Mayora' };
                case 'business': return { icon: ico('building'), bg: '#2563eb', border: '#93c5fd', label: 'Usaha / Tempat Terdaftar' };
                default:         return { icon: ico('anchor'), bg: '#0f172a', border: '#38bdf8', label: 'Hub / Pelabuhan' };
            }
        }

        function redrawPlaces() {
            const zoom = leafletMap.getZoom ? leafletMap.getZoom() : 4;
            const showFullLabel = zoom >= 12;
            const showSnippet = zoom >= 15;
            group.clearLayers();

            const combined = [...(window.CARGOTRACE_REGISTERED_PLACES || []), ...dynamicPlaces];
            const seen = new Set();

            combined.forEach(place => {
                if (!Number.isFinite(place.lat) || !Number.isFinite(place.lng)) return;
                const dedupKey = `${place.name}|${place.lat.toFixed(4)}|${place.lng.toFixed(4)}`;
                if (seen.has(dedupKey)) return;
                seen.add(dedupKey);

                const meta = getCategoryMeta(place.category);
                const ratingStr = (place.rating !== null && place.rating !== undefined)
                    ? String(Number(place.rating).toFixed(1)).replace('.', ',')
                    : '';

                let html = '';
                if (!showFullLabel) {
                    // Clean compact pin at low zoom (no truncated letters or text overlap)
                    html = `<div title="${esc(place.name)}" style="transform:translate(-50%,-50%);width:22px;height:22px;border-radius:999px;background:${meta.bg};border:1.5px solid ${meta.border};display:flex;align-items:center;justify-content:center;font-size:11px;box-shadow:0 2px 8px rgba(0,0,0,0.6);cursor:pointer;">${meta.icon}</div>`;
                } else {
                    const ratingPill = ratingStr
                        ? `<span style="background:#ffffff;color:#0f172a;font-weight:800;font-size:10px;padding:1px 6px;border-radius:999px;box-shadow:0 2px 6px rgba(0,0,0,0.45);display:inline-flex;align-items:center;gap:3px;"><span style="display:inline-flex;align-items:center;justify-content:center;width:15px;height:15px;border-radius:999px;background:${meta.bg};color:#fff;font-size:9px;">${meta.icon}</span>${esc(ratingStr)}</span>`
                        : `<span style="display:inline-flex;align-items:center;justify-content:center;width:22px;height:22px;border-radius:999px;background:${meta.bg};border:1.5px solid ${meta.border};font-size:11px;box-shadow:0 2px 8px rgba(0,0,0,0.6);">${meta.icon}</span>`;

                    const snippetHtml = (showSnippet && place.snippet)
                        ? `<div style="font-size:10px;font-weight:600;color:#f1f5f9;text-shadow:0 1px 3px #000,0 0 6px #000;max-width:210px;white-space:normal;line-height:1.2;margin-top:1px;">${esc(place.snippet)}</div>`
                        : '';

                    html = `<div title="${esc(place.name)}" style="display:inline-flex;align-items:center;gap:6px;transform:translate(-12px,-50%);width:max-content;pointer-events:auto;cursor:pointer;">
                        ${ratingPill}
                        <div style="text-align:left;">
                            <div style="font-size:12px;font-weight:800;color:#ffffff;text-shadow:-1px -1px 0 #020617,1px -1px 0 #020617,-1px 1px 0 #020617,1px 1px 0 #020617,0 2px 6px rgba(0,0,0,0.95);white-space:nowrap;line-height:1.15;">${esc(place.name)}</div>
                            ${snippetHtml}
                        </div>
                    </div>`;
                }

                const marker = L.marker([place.lat, place.lng], {
                    icon: L.divIcon({
                        html: html,
                        className: 'ct-registered-place-pin',
                        iconSize: [0, 0],
                        iconAnchor: [0, 0]
                    }),
                    zIndexOffset: 120
                });

                const popupRating = ratingStr
                    ? `<span style="margin-left:6px;background:#fef3c7;color:#92400e;border-radius:999px;padding:1px 6px;font-size:10px;font-weight:800;">★ ${esc(ratingStr)}${place.reviews_count ? ' (' + esc(place.reviews_count) + ')' : ''}</span>`
                    : '';

                marker.bindPopup(`
                    <div style="min-width:200px;font-family:sans-serif;">
                        <div style="font-size:10px;font-weight:800;text-transform:uppercase;color:${meta.bg};display:flex;align-items:center;gap:4px;"><span style="display:inline-flex;align-items:center;justify-content:center;width:16px;height:16px;border-radius:999px;background:${meta.bg};">${meta.icon}</span><span>${esc(place.category_label || meta.label)}</span>${popupRating}</div>
                        <div style="font-size:13px;font-weight:800;color:#0f172a;margin-top:3px;">${esc(place.name)}</div>
                        ${place.city ? `<div style="font-size:11px;color:#475569;margin-top:2px;display:flex;align-items:center;gap:4px;">${typeof window.ctSvgIcon === 'function' ? window.ctSvgIcon('map-pin', 'h-3 w-3 text-[#7D1530]') : ''}<span>${esc(place.city)}${place.country ? ', ' + esc(place.country) : ''}</span></div>` : ''}
                        ${place.address ? `<div style="font-size:11px;color:#64748b;margin-top:2px;">${esc(place.address)}</div>` : ''}
                        ${place.snippet ? `<div style="font-size:11px;color:#334155;font-style:italic;margin-top:4px;">${esc(place.snippet)}</div>` : ''}
                    </div>
                `);
                marker.addTo(group);
            });
        }

        async function fetchNearbyPlaces() {
            const zoom = leafletMap.getZoom ? leafletMap.getZoom() : 4;
            if (zoom < 14) {
                if (dynamicPlaces.length > 0) {
                    dynamicPlaces = [];
                    redrawPlaces();
                }
                return;
            }
            const center = leafletMap.getCenter();
            const bounds = leafletMap.getBounds();
            const key = `${zoom}:${center.lat.toFixed(3)}:${center.lng.toFixed(3)}`;
            if (key === lastFetchKey) return;
            lastFetchKey = key;

            try {
                const params = new URLSearchParams({
                    lat: center.lat.toFixed(5),
                    lng: center.lng.toFixed(5),
                    zoom: String(zoom),
                    south: bounds.getSouth().toFixed(5),
                    west: bounds.getWest().toFixed(5),
                    north: bounds.getNorth().toFixed(5),
                    east: bounds.getEast().toFixed(5),
                });
                const res = await fetch(`${window.CARGOTRACE_NEARBY_PLACES_URL}?${params.toString()}`, {
                    headers: { 'Accept': 'application/json' }
                });
                if (!res.ok) return;
                const data = await res.json();
                if (Array.isArray(data.places)) {
                    dynamicPlaces = data.places;
                    redrawPlaces();
                }
            } catch (e) {
                // Silent graceful fallback: keep registered local places without breaking the map
            }
        }

        redrawPlaces();
        leafletMap.on('zoomend', () => {
            redrawPlaces();
            clearTimeout(fetchTimer);
            fetchTimer = setTimeout(fetchNearbyPlaces, 450);
        });
        leafletMap.on('moveend', () => {
            clearTimeout(fetchTimer);
            fetchTimer = setTimeout(fetchNearbyPlaces, 550);
        });

        return group;
    };

    window.applyCargoTraceGlobeLabels = function(globe) {
        if (!globe || typeof globe.labelsData !== 'function') return;

        const regions = (window.CARGOTRACE_REGION_LABELS || []).map(r => ({
            lat: r.lat,
            lng: r.lng,
            text: r.name,
            color: r.color || '#e0f2fe',
            size: r.size || 0.6,
            dotRadius: 0.25,
        }));

        const stores = (window.CARGOTRACE_REGISTERED_PLACES || [])
            .filter(p => p.category === 'store' || p.category === 'factory')
            .map(p => ({
                lat: p.lat,
                lng: p.lng,
                text: (p.category === 'store' ? '[Mitra] ' : '[Hub] ') + p.name,
                color: p.category === 'store' ? '#fdba74' : '#6ee7b7',
                size: 0.48,
                dotRadius: 0.3,
            }));

        globe
            .labelsData([...regions, ...stores])
            .labelLat(d => d.lat)
            .labelLng(d => d.lng)
            .labelText(d => d.text)
            .labelColor(d => d.color)
            .labelSize(d => d.size)
            .labelDotRadius(d => d.dotRadius)
            .labelAltitude(0.01)
            .labelResolution(2);
    };

    // Smooth 2D <-> 3D Cross-Fade & Bidirectional Camera Sync Helpers
    (function injectMapTransitionStyles() {
        if (document.getElementById('ct-map-transition-css')) return;
        const style = document.createElement('style');
        style.id = 'ct-map-transition-css';
        style.textContent = `
            .ct-map-stage {
                position: relative;
                overflow: hidden;
                border-radius: 0.75rem;
            }
            .ct-map-layer {
                transition: opacity 480ms cubic-bezier(0.22, 1, 0.36, 1);
                will-change: opacity;
            }
            .ct-map-layer-inactive {
                position: absolute !important;
                inset: 0 !important;
                opacity: 0 !important;
                pointer-events: none !important;
                z-index: 1 !important;
            }
            .ct-map-layer-active {
                position: relative !important;
                opacity: 1 !important;
                pointer-events: auto !important;
                z-index: 2 !important;
            }
            .ct-globe-mount {
                position: absolute !important;
                inset: 0 !important;
                width: 100% !important;
                height: 100% !important;
                display: flex !important;
                align-items: center !important;
                justify-content: center !important;
            }
            .ct-globe-mount > div {
                width: 100% !important;
                height: 100% !important;
                position: relative !important;
            }
            .ct-globe-mount canvas {
                display: block !important;
                margin: 0 auto !important;
            }
        `;
        document.head.appendChild(style);
    })();

    window.ctCenterAndResizeGlobe = function(mountEl, globe) {
        if (!mountEl || !globe) return;
        const w = mountEl.clientWidth;
        const h = mountEl.clientHeight;
        if (w > 0 && h > 0) {
            globe.width(w).height(h);
            const ctrl = typeof globe.controls === 'function' ? globe.controls() : null;
            if (ctrl && ctrl.target && typeof ctrl.target.set === 'function') {
                ctrl.target.set(0, 0, 0);
                ctrl.update();
            }
            const cam = typeof globe.camera === 'function' ? globe.camera() : null;
            if (cam && typeof cam.updateProjectionMatrix === 'function') {
                cam.aspect = w / h;
                cam.updateProjectionMatrix();
            }
        }
    };

    window.ctBindGlobeResize = function(mountEl, getGlobe) {
        if (!mountEl || mountEl.dataset.ctResizeBound === '1') return;
        mountEl.dataset.ctResizeBound = '1';
        const sync = () => {
            const g = typeof getGlobe === 'function' ? getGlobe() : null;
            if (g) window.ctCenterAndResizeGlobe(mountEl, g);
        };
        if (typeof ResizeObserver !== 'undefined') {
            const ro = new ResizeObserver(() => requestAnimationFrame(sync));
            ro.observe(mountEl);
        }
        window.addEventListener('resize', sync);
    };

    window.__ctViewLocks = window.__ctViewLocks || {};

    window.ctAcquireViewLock = function(key, durationMs = 520) {
        const now = Date.now();
        if (window.__ctViewLocks[key] && now < window.__ctViewLocks[key]) {
            return false;
        }
        window.__ctViewLocks[key] = now + durationMs;
        return true;
    };

    window.ctCrossFadeMapLayers = function(showEl, hideEl, onSettled) {
        if (showEl) {
            showEl.classList.remove('hidden', 'ct-map-layer-inactive');
            showEl.classList.add('ct-map-layer', 'ct-map-layer-active');
        }
        if (hideEl) {
            hideEl.classList.remove('hidden', 'ct-map-layer-active');
            hideEl.classList.add('ct-map-layer', 'ct-map-layer-inactive');
        }
        if (typeof onSettled === 'function') {
            requestAnimationFrame(() => onSettled());
            setTimeout(onSettled, 540);
        }
    };

    window.ctNormalizeLng = function(lng) {
        let x = Number(lng) || 0;
        while (x > 180) x -= 360;
        while (x < -180) x += 360;
        return x;
    };

    window.ctZoomToAltitude = function(zoom) {
        const z = Number(zoom) || 3;
        return Math.max(1.15, Math.min(2.25, 5.2 / Math.pow(2, z - 1)));
    };

    window.ctAltitudeToZoom = function(alt) {
        const a = Math.max(0.18, Number(alt) || 2.1);
        return Math.max(2, Math.min(18, Math.round(1 + Math.log2(5.2 / a))));
    };

    window.ctSyncCamera2Dto3D = function(leafletMap, globe, animateMs = 550) {
        if (!leafletMap || !globe || typeof globe.pointOfView !== 'function') return;
        const c = leafletMap.getCenter();
        const z = leafletMap.getZoom();
        globe.pointOfView({
            lat: Math.max(-75, Math.min(75, c.lat)),
            lng: window.ctNormalizeLng(c.lng),
            altitude: window.ctZoomToAltitude(z)
        }, animateMs);
        const ctrl = typeof globe.controls === 'function' ? globe.controls() : null;
        if (ctrl && ctrl.target && typeof ctrl.target.set === 'function') {
            ctrl.target.set(0, 0, 0);
            ctrl.update();
        }
    };

    window.ctSyncCamera3Dto2D = function(globe, leafletMap) {
        if (!globe || !leafletMap || typeof globe.pointOfView !== 'function') return;
        const pov = globe.pointOfView();
        if (!pov || !Number.isFinite(pov.lat) || !Number.isFinite(pov.lng)) return;
        const z = window.ctAltitudeToZoom(pov.altitude);
        leafletMap.setView([Math.max(-75, Math.min(75, pov.lat)), window.ctNormalizeLng(pov.lng)], z, { animate: false });
    };
</script>
