@php
    $dbLocations = \App\Models\Location::query()
        ->select('id', 'unlocode', 'name', 'facility_type', 'address', 'city', 'country_code', 'latitude', 'longitude')
        ->whereNotNull('latitude')
        ->whereNotNull('longitude')
        ->get();

    $registeredStores = [
        [
            'name' => 'Pabrik Utama PT Mayora Indah Tbk (Jatake)',
            'category' => 'factory',
            'city' => 'Tangerang, Banten',
            'country' => 'ID',
            'address' => 'Jl. Telesonik No.1, Jatake, Jatiuwung, Tangerang',
            'lat' => -6.1912,
            'lng' => 106.5772,
        ],
        [
            'name' => 'Pabrik PT Mayora Indah Tbk (Cikupa)',
            'category' => 'factory',
            'city' => 'Kab. Tangerang, Banten',
            'country' => 'ID',
            'address' => 'Jl. Raya Serang Km. 31, Cikupa, Tangerang',
            'lat' => -6.2248,
            'lng' => 106.5194,
        ],
        [
            'name' => 'Depo & Toko Mitra Mayora Jakarta Barat',
            'category' => 'store',
            'city' => 'Jakarta Barat, DKI Jakarta',
            'country' => 'ID',
            'address' => 'Jl. Tomang Raya No. 21-23, Palmerah, Jakarta Barat',
            'lat' => -6.1754,
            'lng' => 106.7985,
        ],
        [
            'name' => 'Toko & Distributor Resmi Mayora Surabaya',
            'category' => 'store',
            'city' => 'Surabaya, Jawa Timur',
            'country' => 'ID',
            'address' => 'Kawasan Pergudangan Margomulyo, Surabaya',
            'lat' => -7.2345,
            'lng' => 112.6778,
        ],
        [
            'name' => 'Puregold Price Club Store (Mitra Resmi)',
            'category' => 'store',
            'city' => 'Manila',
            'country' => 'PH',
            'address' => '900 Romualdez St, Paco, Manila, Philippines',
            'lat' => 14.5826,
            'lng' => 120.9904,
        ],
        [
            'name' => 'FairPrice Hub & Toko Mitra Singapore',
            'category' => 'store',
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

    window.renderCargoTracePlaces2D = function(leafletMap, targetGroup) {
        if (!leafletMap || typeof L === 'undefined') return null;
        const group = targetGroup || L.layerGroup().addTo(leafletMap);

        const esc = (v) => String(v ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));

        (window.CARGOTRACE_REGISTERED_PLACES || []).forEach(place => {
            if (!Number.isFinite(place.lat) || !Number.isFinite(place.lng)) return;
            const isStore = place.category === 'store';
            const isFactory = place.category === 'factory';
            const iconChar = isStore ? '🏪' : (isFactory ? '🏭' : '⚓');
            const bg = isStore ? '#ea580c' : (isFactory ? '#059669' : '#0f172a');
            const border = isStore ? '#fdba74' : (isFactory ? '#6ee7b7' : '#38bdf8');
            const catLabel = isStore ? 'Toko / Mitra Terdaftar' : (isFactory ? 'Pabrik / Gudang Mayora' : 'Hub / Pelabuhan');

            const marker = L.marker([place.lat, place.lng], {
                icon: L.divIcon({
                    html: `<div title="${esc(place.name)}" style="display:flex;align-items:center;gap:3px;transform:translate(-50%,-100%);white-space:nowrap;pointer-events:auto;cursor:pointer;">
                        <span style="display:inline-flex;align-items:center;justify-content:center;width:22px;height:22px;border-radius:999px;background:${bg};border:1.5px solid ${border};font-size:11px;box-shadow:0 2px 8px rgba(0,0,0,0.55);">${iconChar}</span>
                        <span style="background:rgba(15,23,42,0.88);color:#f8fafc;border:1px solid ${border};border-radius:6px;padding:1px 5px;font-size:10px;font-weight:700;box-shadow:0 2px 6px rgba(0,0,0,0.45);max-width:140px;overflow:hidden;text-overflow:ellipsis;">${esc(place.name)}</span>
                    </div>`,
                    className: 'ct-registered-place-pin',
                    iconSize: [0, 0],
                    iconAnchor: [0, 0]
                }),
                zIndexOffset: 150
            });

            marker.bindPopup(`
                <div style="min-width:190px;font-family:sans-serif;">
                    <div style="font-size:10px;font-weight:800;text-transform:uppercase;color:${bg};">${iconChar} ${esc(catLabel)}</div>
                    <div style="font-size:13px;font-weight:800;color:#0f172a;margin-top:2px;">${esc(place.name)}</div>
                    <div style="font-size:11px;color:#475569;margin-top:2px;">📍 ${esc(place.city)}${place.country ? ', ' + esc(place.country) : ''}</div>
                    <div style="font-size:11px;color:#64748b;margin-top:2px;">${esc(place.address)}</div>
                </div>
            `);
            marker.addTo(group);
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
                text: (p.category === 'store' ? '🏪 ' : '🏭 ') + p.name,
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
</script>
