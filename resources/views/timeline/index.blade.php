@extends('layouts.app')

@section('title', __('messages.page_titles.timeline'))
@section('page-title', __('messages.nav.timeline'))

@push('head')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
    <script src="{{ asset('vendor/globe/globe.gl.min.js') }}"></script>
    <script>
        if (typeof Globe === 'undefined') {
            document.write('<script src="https://unpkg.com/globe.gl@2.46.2/dist/globe.gl.min.js"><\/script>');
        }
    </script>
@endpush

@section('content')
<div class="mx-auto max-w-5xl space-y-5 sm:space-y-6 p-3.5 sm:p-5 md:p-8">
    <!-- Header Banner (Burgundy + Thin Muted Gold Accent) -->
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-[#430917] via-[#5B0E20] to-[#7D1530] border-b-2 border-[#C9A24B] p-4 sm:p-6 text-white shadow-lg">
        <div class="relative z-10 flex flex-wrap items-center justify-between gap-4">
            <div>
                <div class="inline-flex items-center gap-2 rounded-full bg-white/10 border border-[#C9A24B]/35 px-3 py-1 text-xs font-semibold text-[#DFC57B] backdrop-blur">
                    <span class="relative flex h-2 w-2">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-400"></span>
                    </span>
                    <span>{{ __('messages.timeline_page.live_badge') }}</span>
                </div>
                <h2 class="mt-2 text-2xl font-bold tracking-tight text-white md:text-3xl">{{ __('messages.timeline_page.title') }}</h2>
                <p class="mt-1 max-w-2xl text-sm text-rose-100/85">{{ __('messages.timeline_page.sub') }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-1.5 rounded-xl border border-[#C9A24B]/50 bg-white/10 px-4 py-2 text-xs font-bold text-white backdrop-blur transition hover:bg-white/20">
                    <x-icon name="map" class="h-3.5 w-3.5 text-[#DFC57B]" /> {{ __('messages.timeline_page.open_map') }}
                </a>
            </div>
        </div>
    </div>

    @if($shipments->isEmpty())
        <div class="rounded-2xl border border-slate-200 bg-white p-12 text-center shadow-sm">
            <p class="text-sm font-semibold text-slate-500">{{ __('messages.timeline_page.empty_shipments') }}</p>
        </div>
    @else
        <!-- Shipment Selector & Summary Bar -->
        <section class="rounded-2xl border border-slate-200 bg-white p-3.5 sm:p-5 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="min-w-0 w-full sm:min-w-[260px] flex-1">
                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-500">
                        {{ __('messages.timeline_page.select_shipment') }}
                    </label>
                    <select onchange="if(this.value) window.location.href = this.value"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm font-semibold text-slate-800 outline-none focus:border-ocean-500 focus:bg-white">
                        @foreach($shipments as $sh)
                            <option value="{{ route('timeline.show', $sh) }}" @selected($selectedShipment && $selectedShipment->id === $sh->id)>
                                {{ $sh->shipment_number }} · {{ $sh->origin?->city ?? 'Jakarta' }} ➔ {{ $sh->destination?->city ?? 'Destination' }} ({{ __('messages.statuses.' . $sh->status) ?? $sh->status }})
                            </option>
                        @endforeach
                    </select>
                </div>

                @if($selectedShipment)
                    <div class="flex flex-wrap items-center gap-3">
                        <div class="rounded-xl bg-slate-50 px-3.5 py-2 border border-slate-200 text-xs">
                            <span class="block text-[10px] font-bold uppercase text-slate-400">{{ __('messages.dashboard.recent_shipments.th_customer') }}</span>
                            <span class="font-bold text-slate-800">{{ $selectedShipment->customer?->company_name ?? $selectedShipment->customer?->name }}</span>
                        </div>
                        <div class="rounded-xl bg-slate-50 px-3.5 py-2 border border-slate-200 text-xs">
                            <span class="block text-[10px] font-bold uppercase text-slate-400">{{ __('messages.shipments_page.th_status') }}</span>
                            <span id="timelineHeaderStatus" class="font-bold text-ocean-700">{{ __('messages.statuses.' . $selectedShipment->status) ?? $selectedShipment->status }}</span>
                        </div>
                        <a href="{{ route('tracking.show', $selectedShipment) }}" class="inline-flex items-center gap-1.5 rounded-xl bg-ocean-600 px-4 py-2.5 text-xs font-bold text-white shadow-sm hover:bg-ocean-700 transition">
                            <x-icon name="crosshair" class="h-3.5 w-3.5" /> {{ __('messages.shipments_page.btn_track') }}
                        </a>
                    </div>
                @endif
            </div>

            @if($selectedShipment && $selectedShipment->items->isNotEmpty())
                <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-3 text-xs">
                    <span class="font-bold text-slate-500">Produk Mayora:</span>
                    @foreach($selectedShipment->items as $item)
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-cyan-50 px-3 py-1 font-semibold text-cyan-800 border border-cyan-200">
                            <x-icon name="package" class="h-3.5 w-3.5" /> {{ $item->product_name }} ({{ number_format($item->quantity) }} {{ str_replace('_', ' ', $item->package_type) }})
                        </span>
                    @endforeach
                </div>
            @endif
        </section>

        @if($selectedShipment)
            @php
                $tlModeUpper = strtoupper((string) ($selectedShipment->transport_mode ?? 'SEA'));
                $tlModeIconName = $tlModeUpper === 'ROAD' ? 'truck' : ($tlModeUpper === 'AIR' ? 'plane' : 'ship');
            @endphp
            <!-- Interactive 2D Map & 3D Globe for Selected Shipment -->
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="inline-flex items-center gap-2 text-sm font-bold text-slate-900">
                            <x-icon :name="$tlModeIconName" class="h-4 w-4 text-[#7D1530]" />
                            <span>{{ $selectedShipment->origin?->city ?? 'Jakarta' }} &rarr; {{ $selectedShipment->destination?->city ?? 'Destination' }}</span>
                        </h3>
                        <p class="text-xs text-slate-500">
                            {{ $selectedShipment->shipment_number }} · {{ $selectedShipment->carrier?->name }} · {{ $selectedShipment->vessel_name ?? 'Fleet' }}
                        </p>
                    </div>
                    <div class="inline-flex flex-wrap items-center rounded-xl border border-slate-200 bg-slate-100 p-1 text-xs">
                        <button type="button" id="btnTlMap2D" onclick="switchTimelineMapView('2D')" title="{{ __('messages.dashboard.map.view_2d_title') }}" class="inline-flex items-center gap-1 rounded-lg px-3 py-1 font-bold bg-white text-navy-950 shadow-xs transition cursor-pointer">
                            <x-icon name="map" class="h-3.5 w-3.5" /> {{ __('messages.dashboard.map.view_2d') }}
                        </button>
                        <button type="button" id="btnTlMapSat" onclick="switchTimelineMapView('SATELLITE')" title="{{ __('messages.dashboard.map.view_satellite_title') }}" class="inline-flex items-center gap-1 rounded-lg px-3 py-1 font-semibold text-slate-600 hover:text-slate-900 transition cursor-pointer">
                            <x-icon name="satellite" class="h-3.5 w-3.5" /> {{ __('messages.dashboard.map.view_satellite') }}
                        </button>
                        <button type="button" id="btnTlMap3D" onclick="switchTimelineMapView('3D')" title="{{ __('messages.dashboard.map.view_3d_title') }}" class="inline-flex items-center gap-1 rounded-lg px-3 py-1 font-semibold text-slate-600 hover:text-slate-900 transition cursor-pointer">
                            <x-icon name="globe" class="h-3.5 w-3.5" /> {{ __('messages.dashboard.map.view_3d') }} <span class="ml-0.5 rounded bg-teal-500/20 px-1 py-0.5 text-[9px] font-black text-teal-700">3D</span>
                        </button>
                    </div>
                </div>
                <div class="ct-map-stage h-[300px] sm:h-72 md:h-80 w-full rounded-xl">
                    <div id="tlMap2D" class="ct-map-layer ct-map-layer-active h-[300px] sm:h-72 md:h-80 w-full overflow-hidden rounded-xl border border-slate-200"></div>
                    <div id="tlGlobe3D" class="ct-map-layer ct-map-layer-inactive h-[300px] sm:h-72 md:h-80 w-full overflow-hidden rounded-xl border border-slate-800 bg-[#040d1a]">
                        <div id="tlGlobeMount" class="ct-globe-mount isolate z-0"></div>
                    </div>
                </div>
            </section>

            <div class="grid gap-6 {{ (auth()->user()->isAdmin() || auth()->user()->isOperator()) ? 'lg:grid-cols-12' : '' }}">
                <!-- Chronological Timeline Card (Reference Style: Left Date/Time, Vertical Line, Right Details) -->
                <section class="{{ (auth()->user()->isAdmin() || auth()->user()->isOperator()) ? 'lg:col-span-7' : '' }} rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 bg-slate-50/70 px-6 py-4">
                        <div class="flex items-center gap-2.5">
                            <span class="grid h-9 w-9 place-items-center rounded-xl bg-[#FAF2F4] text-[#7D1530] border border-[#C9A24B]/30">
                                <x-icon :name="$tlModeIconName" class="h-5 w-5" />
                            </span>
                            <div>
                                <h3 id="timelineCardStatusHeading" class="text-base font-extrabold text-slate-900">
                                    {{ __('messages.statuses.' . $selectedShipment->status) ?? $selectedShipment->status }}
                                </h3>
                                <p class="text-xs text-slate-500">
                                    {{ $selectedShipment->shipment_number }} · {{ $selectedShipment->carrier?->name }}
                                </p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 text-xs">
                            <span id="timelineEventCountBadge" class="rounded-full bg-slate-100 px-2.5 py-1 font-bold text-slate-600">
                                {{ $selectedShipment->trackingEvents->count() }} {{ __('messages.timeline_page.recorded_events') }}
                            </span>
                            <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-1 font-mono text-[11px] font-semibold text-emerald-700 border border-emerald-200">
                                <span class="h-2 w-2 rounded-full bg-emerald-500"></span> <span id="timelineLastSync">{{ now()->format('H:i:s') }}</span>
                            </span>
                        </div>
                    </div>

                    <div id="chronologicalTimelineBody" class="p-6">
                        @forelse($selectedShipment->trackingEvents as $event)
                            @php $isLatest = $loop->first; @endphp
                            <div class="timeline-row grid grid-cols-[64px_24px_1fr] gap-2 sm:gap-3">
                                <!-- Left Column: Date & Time -->
                                <div class="pb-7 pt-0.5 text-right leading-tight">
                                    <div class="text-xs font-semibold {{ $isLatest ? 'text-emerald-700' : 'text-slate-500' }}">
                                        {{ $event->event_time?->format('d M') ?? '—' }}
                                    </div>
                                    <div class="text-[11px] font-mono {{ $isLatest ? 'text-emerald-600 font-bold' : 'text-slate-400' }}">
                                        {{ $event->event_time?->format('H:i') ?? '—' }}
                                    </div>
                                </div>

                                <!-- Center Column: Vertical Connector & Dot -->
                                <div class="relative flex flex-col items-center">
                                    <span class="relative z-10 mt-1.5 flex h-3 w-3 shrink-0 items-center justify-center rounded-full {{ $event->is_exception ? 'bg-rose-500 ring-4 ring-rose-100' : ($isLatest ? 'bg-emerald-500 ring-4 ring-emerald-100' : 'bg-slate-300') }}">
                                        @if($isLatest && !$event->is_exception)
                                            <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-60"></span>
                                        @endif
                                    </span>
                                    @if(!$loop->last)
                                        <div class="w-px flex-1 bg-slate-200"></div>
                                    @endif
                                </div>

                                <!-- Right Column: Process / Hub / Transit / Delivered Description -->
                                <div class="pb-7 pt-0.5">
                                    <p class="text-sm leading-relaxed {{ $isLatest ? 'font-bold text-emerald-700' : 'font-normal text-slate-600' }}">
                                        {{ $event->description }}
                                    </p>
                                    @if($event->location_name)
                                        <p class="mt-1 inline-flex items-center gap-1 text-xs text-slate-400">
                                            <x-icon name="map-pin" class="h-3 w-3 text-[#7D1530]" />
                                            <span>{{ $event->location_name }}</span>
                                        </p>
                                    @endif
                                    @if((auth()->user()->isAdmin() || auth()->user()->isOperator()) && $event->creator)
                                        <p class="mt-1 text-[11px] text-slate-400">
                                            {{ __('messages.timeline_page.recorded_by') }}: <span class="font-semibold text-slate-600">{{ $event->creator->name }}</span>
                                        </p>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <p class="py-8 text-center text-sm text-slate-500">{{ __('messages.timeline_page.no_events') }}</p>
                        @endforelse
                    </div>
                </section>

                <!-- Operator / Admin Real-Time Milestone Recorder -->
                @can('update', $selectedShipment)
                    <section class="lg:col-span-5 h-fit rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                        <h3 class="inline-flex items-center gap-2 text-base font-bold text-slate-900">
                            <x-icon name="package" class="h-4 w-4 text-[#7D1530]" />
                            <span>{{ __('messages.timeline_page.add_event_title') }}</span>
                        </h3>
                        <p class="mt-1 text-xs text-slate-500">{{ __('messages.timeline_page.preset_label') }}</p>

                        <div class="mt-3 flex flex-wrap gap-1.5">
                            @php
                                $presets = [
                                    ['type' => 'ARRIVED_TRANSIT_HUB', 'label' => __('messages.timeline_page.presets.arrived_transit'), 'desc' => 'Pesanan tiba di lokasi transit Hub Pelabuhan / DC.'],
                                    ['type' => 'SORTING_PROCESS', 'label' => __('messages.timeline_page.presets.sorting_process'), 'desc' => 'Pesanan diproses di lokasi sortir gudang Mayora.'],
                                    ['type' => 'SORTED_AT_HUB', 'label' => __('messages.timeline_page.presets.sorted_done'), 'desc' => 'Pesanan telah disortir dan siap diberangkatkan.'],
                                    ['type' => 'DISPATCHED_NEXT_HUB', 'label' => __('messages.timeline_page.presets.dispatched_next'), 'desc' => 'Pesanan dikirim menuju hub berikutnya dengan estimasi sesuai jadwal.'],
                                    ['type' => 'COURIER_ASSIGNED', 'label' => __('messages.timeline_page.presets.courier_assigned'), 'desc' => 'Armada / kurir sudah ditugaskan. Pesanan akan dikirim.'],
                                    ['type' => 'OUT_FOR_DELIVERY', 'label' => __('messages.timeline_page.presets.out_for_delivery'), 'desc' => 'Pesanan dalam proses pengantaran ke alamat tujuan.'],
                                    ['type' => 'DELIVERED', 'label' => __('messages.timeline_page.presets.delivered'), 'desc' => 'Pesanan telah tiba dan diterima di tujuan akhir.'],
                                ];
                            @endphp
                            @foreach($presets as $pr)
                                <button type="button"
                                        onclick="applyTimelinePreset('{{ $pr['type'] }}', '{{ $pr['desc'] }}')"
                                        class="rounded-lg border border-cyan-200 bg-cyan-50 px-2.5 py-1 text-[11px] font-semibold text-cyan-800 hover:bg-cyan-100 cursor-pointer transition">
                                    + {{ $pr['label'] }}
                                </button>
                            @endforeach
                        </div>

                        <form id="timelineEventForm" class="mt-4 space-y-4">
                            <div>
                                <label class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-500">{{ __('messages.timeline_page.step_type') }}</label>
                                <input id="tl_event_type" name="event_type" value="SORTING_PROCESS" required class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm font-mono">
                            </div>

                            <div>
                                <label class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-500">{{ __('messages.timeline_page.location_label') }}</label>
                                <select id="tl_location_id" name="location_id" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm">
                                    <option value="">— {{ $selectedShipment->currentLocation?->name ?? 'Current Hub' }} —</option>
                                    @foreach($locations as $loc)
                                        <option value="{{ $loc->id }}">[{{ $loc->country_code }}] {{ $loc->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-500">{{ __('messages.timeline_page.status_transition') }}</label>
                                <select id="tl_new_status" name="new_status" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm font-semibold">
                                    <option value="">{{ __('messages.timeline_page.keep_status') }}</option>
                                    @foreach(\App\Services\ShipmentService::VALID_STATUS_FLOW[$selectedShipment->status] ?? [] as $nextSt)
                                        <option value="{{ $nextSt }}">{{ __('messages.statuses.' . $nextSt) ?? $nextSt }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-500">{{ __('messages.timeline_page.description_label') }}</label>
                                <textarea id="tl_description" name="description" rows="3" required placeholder="{{ __('messages.timeline_page.description_placeholder') }}" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm"></textarea>
                            </div>

                            <div id="tlFeedback" class="hidden rounded-xl px-3 py-2 text-xs font-semibold"></div>

                            <button type="submit" id="tlSubmitBtn" class="w-full rounded-xl bg-ocean-600 px-4 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-ocean-700 cursor-pointer transition">
                                {{ __('messages.timeline_page.btn_submit_event') }}
                            </button>
                        </form>
                    </section>
                @endcan
            </div>
        @endif
    @endif
</div>
@endsection

@if($selectedShipment)
@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
@include('partials.registered-places-script')
<script>
    const tlOrigin = [{{ (float) ($selectedShipment->origin?->latitude ?? -6.1018) }}, {{ (float) ($selectedShipment->origin?->longitude ?? 106.8837) }}];
    const tlDest = [{{ (float) ($selectedShipment->destination?->latitude ?? -6.1018) }}, {{ (float) ($selectedShipment->destination?->longitude ?? 106.8837) }}];
    const tlMode = @json($selectedShipment->transport_mode ?? 'SEA');
    const tlModeColor = tlMode === 'AIR' ? '#38bdf8' : (tlMode === 'ROAD' ? '#10b981' : '#1d4ed8');
    const tlIconName = tlMode === 'AIR' ? 'plane' : (tlMode === 'ROAD' ? 'truck' : 'ship');
    const tlIcon = window.ctSvgIcon(tlIconName, 'h-4 w-4');
    const tlOriginName = @json($selectedShipment->origin?->name ?? 'Mayora Hub');
    const tlDestName = @json($selectedShipment->destination?->name ?? 'Destination');
    let tlCurLat = {{ (float) ($selectedShipment->currentLocation?->latitude ?? $selectedShipment->origin?->latitude ?? -6.1018) }};
    let tlCurLng = {{ (float) ($selectedShipment->currentLocation?->longitude ?? $selectedShipment->origin?->longitude ?? 106.8837) }};

    // 1. 2D Leaflet Map
    const tlMaxZoom = {{ (int) config('services.maps.max_zoom', 20) }};
    const tlSatNativeZoom = {{ (int) config('services.maps.satellite_native_max_zoom', 19) }};

    const tlTileBounds = [[-85.0511, -540], [85.0511, 540]];
    const tlMap = L.map('tlMap2D', { worldCopyJump: false, minZoom: 2, maxZoom: tlMaxZoom }).setView(tlOrigin, 3);
    const tlStreetTiles = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}', {
        attribution: 'Tiles &copy; Esri',
        maxNativeZoom: 17,
        maxZoom: tlMaxZoom,
        noWrap: false,
        bounds: tlTileBounds
    }).addTo(tlMap);
    const tlOsmTiles = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors',
        maxNativeZoom: 19,
        maxZoom: tlMaxZoom,
        noWrap: false,
        bounds: tlTileBounds
    });
    const tlSatelliteTiles = L.tileLayer(@json(config('services.maps.satellite_tile_url')), {
        attribution: 'Tiles &copy; Esri &mdash; Source: Esri, Maxar, Earthstar Geographics',
        maxNativeZoom: tlSatNativeZoom,
        maxZoom: tlMaxZoom,
        noWrap: false,
        bounds: tlTileBounds
    });
    const tlSatelliteLabels = L.tileLayer(@json(config('services.maps.satellite_labels_url')), {
        attribution: '&copy; CARTO',
        subdomains: 'abcd',
        maxNativeZoom: 19,
        maxZoom: tlMaxZoom,
        noWrap: false,
        bounds: tlTileBounds
    });

    let tlSatErrCount = 0;
    tlSatelliteTiles.on('tileerror', () => {
        tlSatErrCount++;
        if (tlSatErrCount >= 6 && tlMap.hasLayer(tlSatelliteTiles)) {
            tlMap.removeLayer(tlSatelliteTiles);
            if (tlMap.hasLayer(tlSatelliteLabels)) tlMap.removeLayer(tlSatelliteLabels);
            if (!tlMap.hasLayer(tlStreetTiles)) tlStreetTiles.addTo(tlMap);
            tlSatErrCount = 0;
        }
    });

    const tlPlacesLayer = renderCargoTracePlaces2D(tlMap);
    const tlSatLabel = @json(__('messages.dashboard.map.satellite_hybrid'));
    L.control.layers({
        'World Street Map': tlStreetTiles,
        'OpenStreetMap': tlOsmTiles,
        [tlSatLabel]: tlSatelliteTiles
    }, tlPlacesLayer ? { 'Tempat & Toko Terdaftar': tlPlacesLayer } : null, { position: 'topleft' }).addTo(tlMap);

    tlMap.on('baselayerchange', (e) => {
        if (e.layer === tlSatelliteTiles) {
            if (!tlMap.hasLayer(tlSatelliteLabels)) tlSatelliteLabels.addTo(tlMap);
        } else if (tlMap.hasLayer(tlSatelliteLabels)) {
            tlMap.removeLayer(tlSatelliteLabels);
        }
    });

    let destLng2D = tlDest[1];
    if (tlOrigin[1] > 90 && destLng2D < -100) destLng2D += 360;
    const tlDest2D = [tlDest[0], destLng2D];

    const tlRoutePane = ensureCargoTraceRoutePane(tlMap);
    L.polyline([tlOrigin, tlDest2D], {
        pane: tlRoutePane,
        color: '#ffffff',
        weight: 6.8,
        dashArray: tlMode === 'AIR' ? '6, 6' : null,
        opacity: 0.85,
        lineCap: 'round',
        lineJoin: 'round',
        interactive: false
    }).addTo(tlMap);

    L.polyline([tlOrigin, tlDest2D], {
        pane: tlRoutePane,
        color: tlModeColor,
        weight: 3.8,
        dashArray: tlMode === 'AIR' ? '6, 6' : null,
        opacity: 0.96,
        lineCap: 'round',
        lineJoin: 'round'
    }).addTo(tlMap);

    L.circleMarker(tlOrigin, { radius: 6, color: '#10b981', fillColor: '#10b981', fillOpacity: 1 })
        .bindPopup(`<span class="inline-flex items-center gap-1 font-semibold">${window.ctSvgIcon('factory', 'h-3.5 w-3.5 text-emerald-600')} ${tlOriginName}</span>`).addTo(tlMap);
    L.circleMarker(tlDest2D, { radius: 6, color: tlModeColor, fillColor: tlModeColor, fillOpacity: 1 })
        .bindPopup(`<span class="inline-flex items-center gap-1 font-semibold">${window.ctSvgIcon('map-pin', 'h-3.5 w-3.5 text-rose-600')} ${tlDestName}</span>`).addTo(tlMap);

    const tlVehicleMarker = L.marker([tlCurLat, tlCurLng], {
        icon: L.divIcon({
            html: `<div style="display:flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:50%;background:#0f172a;border:2px solid ${tlModeColor};color:#fff;font-size:14px;box-shadow:0 4px 12px rgba(0,0,0,0.4);">${tlIcon}</div>`,
            className: 'tl-vehicle-pin',
            iconSize: [28, 28],
            iconAnchor: [14, 14]
        })
    }).addTo(tlMap);

    tlMap.fitBounds([tlOrigin, tlDest2D], { padding: [36, 36] });

    // 2. 3D Globe Toggle with Smooth Cross-Fade & Bidirectional Camera Sync
    let tlGlobe = null;
    let tlCurrentMode = '2D';
    window.switchTimelineMapView = function(mode) {
        const was3D = (tlCurrentMode === '3D');
        const going3D = (mode === '3D');
        if (was3D !== going3D && typeof window.ctAcquireViewLock === 'function' && !window.ctAcquireViewLock('tl_map', 520)) {
            return;
        }
        tlCurrentMode = mode;

        const el2d = document.getElementById('tlMap2D');
        const el3d = document.getElementById('tlGlobe3D');
        const b2d = document.getElementById('btnTlMap2D');
        const bSat = document.getElementById('btnTlMapSat');
        const b3d = document.getElementById('btnTlMap3D');

        if (going3D) {
            b3d.className = 'rounded-lg px-3 py-1 font-bold bg-white text-navy-950 shadow-xs transition cursor-pointer';
            b2d.className = 'rounded-lg px-3 py-1 font-semibold text-slate-600 hover:text-slate-900 transition cursor-pointer';
            if (bSat) bSat.className = 'rounded-lg px-3 py-1 font-semibold text-slate-600 hover:text-slate-900 transition cursor-pointer';

            if (!tlGlobe && typeof Globe !== 'undefined') {
                const mount = document.getElementById('tlGlobeMount');
                tlGlobe = Globe()(mount)
                    .globeImageUrl("{{ asset('vendor/globe/earth-blue-marble.jpg') }}")
                    .backgroundImageUrl("{{ asset('vendor/globe/night-sky.png') }}")
                    .showAtmosphere(true)
                    .atmosphereColor('#9A213F')
                    .atmosphereAltitude(0.25)
                    .width(mount.clientWidth || el3d.clientWidth || 700)
                    .height(mount.clientHeight || el3d.clientHeight || 320)
                    .arcsData([{
                        startLat: tlOrigin[0], startLng: tlOrigin[1],
                        endLat: tlDest[0], endLng: tlDest[1],
                        color: tlModeColor
                    }])
                    .arcColor(d => d.color)
                    .arcAltitude(tlMode === 'AIR' ? 0.24 : (tlMode === 'ROAD' ? 0.04 : 0.16))
                    .arcStroke(2.2)
                    .pointsData([
                        { lat: tlOrigin[0], lng: tlOrigin[1], color: '#10b981', radius: 0.6 },
                        { lat: tlDest[0], lng: tlDest[1], color: tlModeColor, radius: 0.6 },
                        { lat: tlCurLat, lng: tlCurLng, color: '#ffffff', radius: 0.75 }
                    ])
                    .pointColor('color')
                    .pointRadius('radius');

                const tlMidLat = (Number(tlOrigin[0]) + Number(tlDest[0])) / 2;
                const tlMidLng = (Number(tlOrigin[1]) + Number(tlDest[1])) / 2;
                tlGlobe.pointOfView({ lat: tlMidLat, lng: tlMidLng, altitude: 1.95 }, 0);

                if (tlGlobe.controls) {
                    tlGlobe.controls().minDistance = 104;
                    tlGlobe.controls().maxDistance = 520;
                    tlGlobe.controls().zoomSpeed = 1.25;
                }
                applyCargoTraceGlobeLabels(tlGlobe);
                if (typeof window.ctBindGlobeResize === 'function') {
                    window.ctBindGlobeResize(mount, () => tlGlobe);
                }
            }
            if (tlGlobe && !was3D) {
                const tlMidLat = (Number(tlOrigin[0]) + Number(tlDest[0])) / 2;
                const tlMidLng = (Number(tlOrigin[1]) + Number(tlDest[1])) / 2;
                tlGlobe.pointOfView({ lat: tlMidLat, lng: tlMidLng, altitude: 1.95 }, 450);
            }
            window.ctCrossFadeMapLayers(el3d, el2d, () => {
                if (tlGlobe) {
                    const mount = document.getElementById('tlGlobeMount');
                    if (mount && typeof window.ctCenterAndResizeGlobe === 'function') {
                        window.ctCenterAndResizeGlobe(mount, tlGlobe);
                    }
                }
            });
        } else {
            const isSat = mode === 'SATELLITE';
            if (isSat) {
                if (bSat) bSat.className = 'rounded-lg px-3 py-1 font-bold bg-indigo-950 text-cyan-300 shadow-xs transition cursor-pointer';
                b2d.className = 'rounded-lg px-3 py-1 font-semibold text-slate-600 hover:text-slate-900 transition cursor-pointer';
                if (tlMap.hasLayer(tlStreetTiles)) tlMap.removeLayer(tlStreetTiles);
                if (tlMap.hasLayer(tlOsmTiles)) tlMap.removeLayer(tlOsmTiles);
                if (!tlMap.hasLayer(tlSatelliteTiles)) tlSatelliteTiles.addTo(tlMap);
                if (!tlMap.hasLayer(tlSatelliteLabels)) tlSatelliteLabels.addTo(tlMap);
            } else {
                b2d.className = 'rounded-lg px-3 py-1 font-bold bg-white text-navy-950 shadow-xs transition cursor-pointer';
                if (bSat) bSat.className = 'rounded-lg px-3 py-1 font-semibold text-slate-600 hover:text-slate-900 transition cursor-pointer';
                if (tlMap.hasLayer(tlSatelliteTiles)) tlMap.removeLayer(tlSatelliteTiles);
                if (tlMap.hasLayer(tlSatelliteLabels)) tlMap.removeLayer(tlSatelliteLabels);
                if (!tlMap.hasLayer(tlStreetTiles) && !tlMap.hasLayer(tlOsmTiles)) tlStreetTiles.addTo(tlMap);
            }
            b3d.className = 'rounded-lg px-3 py-1 font-semibold text-slate-600 hover:text-slate-900 transition cursor-pointer';

            if (was3D && tlGlobe && typeof window.ctSyncCamera3Dto2D === 'function') {
                window.ctSyncCamera3Dto2D(tlGlobe, tlMap);
            }
            window.ctCrossFadeMapLayers(el2d, el3d, () => {
                tlMap.invalidateSize(true);
            });
        }
    };

    const timelineEventsUrl = @json(route('timeline.events', $selectedShipment));
    const timelineStoreUrl = @json(route('timeline.events.store', $selectedShipment));
    const canSeeCreator = @json(auth()->user()->isAdmin() || auth()->user()->isOperator());
    const recordedByLabel = @json(__('messages.timeline_page.recorded_by'));
    const recordedEventsLabel = @json(__('messages.timeline_page.recorded_events'));
    const noEventsLabel = @json(__('messages.timeline_page.no_events'));
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));

    function renderChronologicalEvents(data) {
        const container = document.getElementById('chronologicalTimelineBody');
        const syncEl = document.getElementById('timelineLastSync');
        const countEl = document.getElementById('timelineEventCountBadge');
        const headStatus = document.getElementById('timelineCardStatusHeading');
        const topStatus = document.getElementById('timelineHeaderStatus');

        if (syncEl && data.synced_at) syncEl.textContent = data.synced_at;
        if (countEl) countEl.textContent = `${data.events.length} ${recordedEventsLabel}`;
        if (headStatus && data.status_label) headStatus.textContent = data.status_label;
        if (topStatus && data.status_label) topStatus.textContent = data.status_label;

        if (Number.isFinite(data.current_latitude) && Number.isFinite(data.current_longitude)) {
            tlCurLat = data.current_latitude;
            tlCurLng = data.current_longitude;
            if (tlVehicleMarker) tlVehicleMarker.setLatLng([tlCurLat, tlCurLng]);
            if (tlGlobe) {
                tlGlobe.pointsData([
                    { lat: tlOrigin[0], lng: tlOrigin[1], color: '#10b981', radius: 0.6 },
                    { lat: tlDest[0], lng: tlDest[1], color: tlModeColor, radius: 0.6 },
                    { lat: tlCurLat, lng: tlCurLng, color: '#ffffff', radius: 0.75 }
                ]);
            }
        }

        if (!container) return;
        if (!data.events || data.events.length === 0) {
            container.innerHTML = `<p class="py-8 text-center text-sm text-slate-500">${esc(noEventsLabel)}</p>`;
            return;
        }

        container.innerHTML = data.events.map((ev, idx) => {
            const isLatest = idx === 0;
            const isLast = idx === data.events.length - 1;
            const dotClass = ev.is_exception
                ? 'bg-rose-500 ring-4 ring-rose-100'
                : (isLatest ? 'bg-emerald-500 ring-4 ring-emerald-100' : 'bg-slate-300');
            const pingHtml = (isLatest && !ev.is_exception)
                ? '<span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-60"></span>'
                : '';
            const lineHtml = !isLast ? '<div class="w-px flex-1 bg-slate-200"></div>' : '';
            const locHtml = ev.location_name ? `<p class="mt-1 inline-flex items-center gap-1 text-xs text-slate-400">${window.ctSvgIcon('map-pin', 'h-3 w-3 text-slate-400')} ${esc(ev.location_name)}</p>` : '';
            const creatorHtml = (canSeeCreator && ev.creator_name)
                ? `<p class="mt-1 text-[11px] text-slate-400">${esc(recordedByLabel)}: <span class="font-semibold text-slate-600">${esc(ev.creator_name)}</span></p>`
                : '';

            return `
                <div class="timeline-row grid grid-cols-[64px_24px_1fr] gap-2 sm:gap-3">
                    <div class="pb-7 pt-0.5 text-right leading-tight">
                        <div class="text-xs font-semibold ${isLatest ? 'text-emerald-700' : 'text-slate-500'}">${esc(ev.date_short)}</div>
                        <div class="text-[11px] font-mono ${isLatest ? 'text-emerald-600 font-bold' : 'text-slate-400'}">${esc(ev.time_short)}</div>
                    </div>
                    <div class="relative flex flex-col items-center">
                        <span class="relative z-10 mt-1.5 flex h-3 w-3 shrink-0 items-center justify-center rounded-full ${dotClass}">
                            ${pingHtml}
                        </span>
                        ${lineHtml}
                    </div>
                    <div class="pb-7 pt-0.5">
                        <p class="text-sm leading-relaxed ${isLatest ? 'font-bold text-emerald-700' : 'font-normal text-slate-600'}">${esc(ev.description)}</p>
                        ${locHtml}
                        ${creatorHtml}
                    </div>
                </div>
            `;
        }).join('');
    }

    async function pollTimelineEvents() {
        try {
            const res = await fetch(timelineEventsUrl, { headers: { 'Accept': 'application/json' } });
            if (!res.ok) return;
            const data = await res.json();
            renderChronologicalEvents(data);
        } catch (err) {
            console.warn('Timeline poll error:', err);
        }
    }

    setInterval(pollTimelineEvents, 5000);

    window.applyTimelinePreset = function(type, desc) {
        const typeEl = document.getElementById('tl_event_type');
        const descEl = document.getElementById('tl_description');
        const statusEl = document.getElementById('tl_new_status');
        if (typeEl) typeEl.value = type;
        if (descEl) descEl.value = desc;
        if (statusEl && type === 'DELIVERED') {
            const opt = Array.from(statusEl.options).find(o => o.value === 'DELIVERED');
            if (opt) statusEl.value = 'DELIVERED';
        }
    };

    const tlForm = document.getElementById('timelineEventForm');
    if (tlForm) {
        tlForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const btn = document.getElementById('tlSubmitBtn');
            const fb = document.getElementById('tlFeedback');
            if (btn) btn.disabled = true;

            try {
                const res = await fetch(timelineStoreUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({
                        event_type: document.getElementById('tl_event_type').value,
                        location_id: document.getElementById('tl_location_id').value || null,
                        new_status: document.getElementById('tl_new_status').value || null,
                        description: document.getElementById('tl_description').value
                    })
                });
                const data = await res.json();
                if (!res.ok) {
                    throw new Error(data.message || 'Validation failed');
                }
                renderChronologicalEvents(data);
                document.getElementById('tl_description').value = '';
                if (fb) {
                    fb.className = 'inline-flex items-center gap-1.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 px-3 py-2 text-xs font-semibold';
                    fb.innerHTML = `${window.ctSvgIcon('check-circle', 'h-3.5 w-3.5 text-emerald-600')} Timeline updated & synced in real time.`;
                    fb.classList.remove('hidden');
                }
            } catch (err) {
                if (fb) {
                    fb.className = 'inline-flex items-center gap-1.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 px-3 py-2 text-xs font-semibold';
                    fb.innerHTML = `${window.ctSvgIcon('alert-triangle', 'h-3.5 w-3.5 text-rose-600')} ${esc(err.message)}`;
                    fb.classList.remove('hidden');
                }
            } finally {
                if (btn) btn.disabled = false;
            }
        });
    }
</script>
@endpush
@endif
