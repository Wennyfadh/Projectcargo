@extends('layouts.app')

@section('title', __('messages.page_titles.tracking_detail') . ' · ' . $shipment->shipment_number)
@section('page-title', __('messages.nav.tracking'))

@push('head')
    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="" />
    <!-- Globe.gl 3D Earth Library -->
    <script src="{{ asset('vendor/globe/globe.gl.min.js') }}"></script>
    <script>
        if (typeof Globe === 'undefined') {
            document.write('<script src="https://unpkg.com/globe.gl@2.46.2/dist/globe.gl.min.js"><\/script>');
        }
    </script>
    <style>
        /* Map container setup */
        #liveTrackingMap {
            min-height: 360px;
            width: 100%;
            z-index: 1;
        }
        @media (min-width: 640px) {
            #liveTrackingMap {
                min-height: 460px;
            }
        }
        @media (min-width: 1024px) {
            #liveTrackingMap {
                min-height: 540px;
            }
        }

        /* Animated Vessel Pulse Ripple (Unified Vibe across all modes) */
        @keyframes vesselRadarPulse {
            0% {
                transform: scale(0.6);
                opacity: 0.9;
            }
            70% {
                transform: scale(2.2);
                opacity: 0.15;
            }
            100% {
                transform: scale(2.6);
                opacity: 0;
            }
        }
        .vessel-pulse {
            position: absolute;
            width: 52px;
            height: 52px;
            left: -6px;
            top: -6px;
            border-radius: 50%;
            background: rgba(6, 182, 212, 0.45);
            animation: vesselRadarPulse 2.4s ease-out infinite;
            pointer-events: none;
            z-index: -1;
        }
        .vessel-pulse-inner {
            position: absolute;
            width: 28px;
            height: 28px;
            left: 6px;
            top: 6px;
            border-radius: 50%;
            background: rgba(0, 168, 132, 0.35);
            animation: vesselRadarPulse 2.4s ease-out infinite 0.6s;
            pointer-events: none;
            z-index: -1;
        }

        /* Air Cargo Plane Radar Pulse */
        @keyframes planeRadarPulse {
            0% { transform: scale(0.6); opacity: 0.9; }
            70% { transform: scale(2.2); opacity: 0.15; }
            100% { transform: scale(2.6); opacity: 0; }
        }
        .plane-pulse {
            position: absolute;
            width: 52px;
            height: 52px;
            left: -6px;
            top: -6px;
            border-radius: 50%;
            background: rgba(2, 132, 199, 0.45);
            animation: planeRadarPulse 2.4s ease-out infinite;
            pointer-events: none;
            z-index: -1;
        }
        .plane-pulse-inner {
            position: absolute;
            width: 28px;
            height: 28px;
            left: 6px;
            top: 6px;
            border-radius: 50%;
            background: rgba(56, 189, 248, 0.35);
            animation: planeRadarPulse 2.4s ease-out infinite 0.6s;
            pointer-events: none;
            z-index: -1;
        }

        /* Road Cargo Truck GPS Radar Pulse */
        @keyframes truckRadarPulse {
            0% { transform: scale(0.6); opacity: 0.9; }
            70% { transform: scale(2.2); opacity: 0.15; }
            100% { transform: scale(2.6); opacity: 0; }
        }
        .truck-pulse {
            position: absolute;
            width: 52px;
            height: 52px;
            left: -6px;
            top: -6px;
            border-radius: 50%;
            background: rgba(5, 150, 105, 0.45);
            animation: truckRadarPulse 2.4s ease-out infinite;
            pointer-events: none;
            z-index: -1;
        }
        .truck-pulse-inner {
            position: absolute;
            width: 28px;
            height: 28px;
            left: 6px;
            top: 6px;
            border-radius: 50%;
            background: rgba(16, 185, 129, 0.35);
            animation: truckRadarPulse 2.4s ease-out infinite 0.6s;
            pointer-events: none;
            z-index: -1;
        }

        /* Floating Callout Popup matching user screenshot */
        .leaflet-popup-content-wrapper.vessel-callout-wrapper {
            background: transparent !important;
            box-shadow: none !important;
            padding: 0 !important;
            border-radius: 0 !important;
        }
        .leaflet-popup-content.vessel-callout-content {
            margin: 0 !important;
            line-height: normal !important;
        }
        .leaflet-popup-tip-container.vessel-callout-tip {
            display: none !important;
        }

        .custom-vessel-callout {
            background: #ffffff;
            border-radius: 18px;
            padding: 11px 18px 12px 18px;
            box-shadow: 0 14px 30px -4px rgba(15, 23, 42, 0.18), 0 6px 12px -2px rgba(15, 23, 42, 0.08);
            border: 1px solid rgba(226, 232, 240, 0.9);
            position: relative;
            white-space: nowrap;
            text-align: left;
            font-family: 'DM Sans', system-ui, -apple-system, sans-serif;
            transform: translateY(-10px);
            cursor: pointer;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .custom-vessel-callout:hover {
            transform: translateY(-13px);
            box-shadow: 0 18px 36px -4px rgba(15, 23, 42, 0.22);
        }
        .custom-vessel-callout .callout-sub {
            font-size: 13px;
            font-weight: 500;
            color: #475569; /* Slate 600 */
            letter-spacing: -0.01em;
            margin-bottom: 2px;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .custom-vessel-callout .callout-dest {
            font-size: 15px;
            font-weight: 700;
            color: #00a884; /* Vibrant teal matching user screenshot */
            letter-spacing: -0.015em;
        }
        .custom-vessel-callout .callout-arrow {
            position: absolute;
            bottom: -9px;
            left: 50%;
            transform: translateX(-50%);
            width: 0;
            height: 0;
            border-left: 9px solid transparent;
            border-right: 9px solid transparent;
            border-top: 9px solid #ffffff;
            filter: drop-shadow(0 2px 2px rgba(15, 23, 42, 0.08));
        }

        /* Custom Port Marker Pins */
        .port-pin {
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 9999px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.25);
            border: 2px solid #ffffff;
            font-size: 14px;
            cursor: pointer;
            transition: transform 0.15s ease;
        }
        .port-pin:hover {
            transform: scale(1.15);
        }
    </style>
@endpush

@section('content')
<div class="space-y-6 p-4 sm:p-6 md:p-8">
    <!-- Top Bar with Back Button & Export Reference -->
    <div class="flex flex-wrap items-center justify-between gap-4">
        <a href="{{ route('tracking.index') }}"
           class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 hover:text-cyan-700">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            {{ __('messages.tracking_page.view_all_shipments') }}
        </a>

        <div class="flex flex-wrap items-center gap-2">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                <span class="h-2 w-2 rounded-full bg-emerald-500 animate-pulse"></span>
                {{ __('messages.tracking_page.badge') }}
            </span>
            <span class="rounded-full bg-cyan-100 px-3 py-1 text-xs font-semibold text-cyan-800">
                PT Mayora Indah Tbk Global Trade
            </span>
        </div>
    </div>

    <!-- Shipment Overview Header Card -->
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm md:p-7">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded bg-navy-900 px-2.5 py-0.5 text-xs font-bold uppercase tracking-wider text-cyan-300">
                        {{ $shipment->carrier?->scac ?? 'CARRIER' }}
                    </span>
                    <span id="headerModeBadge" class="inline-flex items-center gap-1.5 rounded-full px-3 py-0.5 text-xs font-bold shadow-xs ring-1 ring-inset {{ $shipment->transport_mode === 'AIR' ? 'bg-sky-50 text-sky-700 ring-sky-300' : ($shipment->transport_mode === 'ROAD' ? 'bg-emerald-50 text-emerald-700 ring-emerald-300' : 'bg-cyan-50 text-cyan-700 ring-cyan-300') }}">
                        <span id="headerModeIcon">{{ $telemetry['transport_mode_icon'] }}</span>
                        <span id="headerModeLabel">{{ $telemetry['transport_mode_label'] }}</span>
                    </span>
                    <span class="text-xs font-semibold uppercase tracking-widest text-slate-400">Shipment No.</span>
                </div>
                <h2 class="mt-1.5 text-2xl font-extrabold text-slate-900 md:text-3xl tracking-tight">
                    {{ $shipment->shipment_number }}
                </h2>
                <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-slate-600">
                    <span class="font-medium text-slate-900" id="headerVehicleName">{{ $telemetry['transport_mode_icon'] }} {{ $shipment->vehicle_identifier ?? $shipment->vessel_name ?? 'Fleet Carrier' }}</span>
                    <span>•</span>
                    <span>Trip/Voyage: <strong class="text-slate-800">{{ $shipment->voyage_number ?? '—' }}</strong></span>
                    <span>•</span>
                    <span>Container/Unit: <strong class="font-mono text-cyan-800">{{ $shipment->container_number }}</strong></span>
                    <span>•</span>
                    <span>Seal: <strong class="font-mono text-slate-700">{{ $shipment->seal_number ?? '—' }}</strong></span>
                </div>
            </div>

            <!-- Status and Delay Badges -->
            <div class="flex flex-col items-start sm:items-end gap-2">
                @php
                    $statusStyles = [
                        'CREATED' => 'bg-slate-100 text-slate-700 ring-slate-300',
                        'BOOKED' => 'bg-sky-50 text-sky-800 ring-sky-300',
                        'PICKED_UP' => 'bg-blue-50 text-blue-800 ring-blue-300',
                        'IN_TRANSIT' => 'bg-cyan-50 text-cyan-800 ring-cyan-400 font-bold',
                        'DELIVERED' => 'bg-emerald-50 text-emerald-800 ring-emerald-300 font-bold',
                        'EXCEPTION' => 'bg-rose-50 text-rose-800 ring-rose-300 font-bold',
                    ];
                    $delayStyles = [
                        'ON_TIME' => 'bg-emerald-100 text-emerald-800 border-emerald-300',
                        'LOW_DELAY' => 'bg-amber-100 text-amber-800 border-amber-300',
                        'MEDIUM_DELAY' => 'bg-orange-100 text-orange-800 border-orange-300',
                        'HIGH_DELAY' => 'bg-rose-100 text-rose-800 border-rose-300 font-bold animate-pulse',
                    ];
                @endphp
                <span class="rounded-full px-4 py-1.5 text-sm font-bold shadow-sm ring-1 ring-inset {{ $statusStyles[$shipment->status] ?? 'bg-slate-100 text-slate-700 ring-slate-200' }}">
                    {{ __('messages.statuses.' . $shipment->status) ?? str_replace('_', ' ', $shipment->status) }}
                </span>
                <span class="inline-flex items-center gap-1.5 rounded-md border px-2.5 py-1 text-xs font-semibold {{ $delayStyles[$shipment->delay_status] ?? 'bg-slate-50 text-slate-600 border-slate-200' }}">
                    <span class="h-1.5 w-1.5 rounded-full {{ $shipment->delay_status === 'ON_TIME' ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
                    {{ __('messages.delays.' . $shipment->delay_status) ?? str_replace('_', ' ', $shipment->delay_status) }}
                    @if($shipment->delay_duration_hours > 0)
                        (+{{ $shipment->delay_duration_hours }}h)
                    @endif
                </span>
            </div>
        </div>

        <!-- Port-to-Port Route Flow Bar -->
        <div class="mt-6 grid grid-cols-1 gap-4 border-t border-slate-100 pt-6 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-xl bg-slate-50 p-3.5">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Pelabuhan Muat (Origin)</span>
                <p class="mt-1 font-bold text-slate-900">{{ $shipment->origin?->name ?? 'Tanjung Priok' }}</p>
                <p class="text-xs text-slate-500">{{ $shipment->origin?->city }}, {{ $shipment->origin?->country_code }} ({{ $shipment->origin?->unlocode }})</p>
                <p class="mt-2 text-[11px] font-medium text-slate-400">Berangkat: {{ $shipment->actual_departure_at?->format('d M Y, H:i') ?? $shipment->expected_departure_at?->format('d M Y, H:i') ?? '—' }}</p>
            </div>

            <div class="rounded-xl bg-teal-50/70 p-3.5 border border-teal-100">
                <span class="text-xs font-semibold uppercase tracking-wider text-teal-700">Pelabuhan Tujuan (Destination)</span>
                <p class="mt-1 font-bold text-teal-900">{{ $shipment->destination?->name ?? 'Destination Port' }}</p>
                <p class="text-xs text-teal-700 font-medium">{{ $shipment->destination?->city }}, {{ $shipment->destination?->country_code }} ({{ $shipment->destination?->unlocode }})</p>
                <p class="mt-2 text-[11px] font-semibold text-teal-800">Estimasi Tiba: {{ $shipment->estimated_arrival_at?->format('d M Y, H:i') ?? '—' }}</p>
            </div>

            <div class="rounded-xl bg-slate-50 p-3.5">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Posisi Terkini (GPS/Satelit)</span>
                <p class="mt-1 font-bold text-slate-900">{{ $telemetry['current_position']['name'] }}</p>
                <p class="text-xs text-cyan-800 font-mono">
                    {{ number_format($telemetry['current_position']['latitude'], 4) }}°, {{ number_format($telemetry['current_position']['longitude'], 4) }}°
                </p>
                <p class="mt-2 text-[11px] text-slate-500">Speed: <strong id="telemetrySpeedBadge">{{ $telemetry['speed_formatted'] }}</strong> · Status: <strong>{{ str_replace('_', ' ', $shipment->status) }}</strong></p>
            </div>

            <div class="rounded-xl bg-slate-50 p-3.5">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Progres Pelayaran Global</span>
                <div class="mt-1 flex items-baseline justify-between">
                    <span class="text-2xl font-black text-teal-700">{{ $telemetry['route']['progress_percent'] }}%</span>
                    <span class="text-xs text-slate-500">{{ number_format($telemetry['route']['sailed_distance_km']) }} / {{ number_format($telemetry['route']['total_distance_km']) }} km</span>
                </div>
                <!-- Progress Bar -->
                <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-slate-200">
                    <div class="h-full rounded-full bg-gradient-to-r from-teal-500 to-cyan-500 transition-all duration-1000"
                         style="width: {{ $telemetry['route']['progress_percent'] }}%"></div>
                </div>
                <p class="mt-1.5 text-[11px] text-slate-400 text-right">Sisa: ~{{ number_format($telemetry['route']['remaining_distance_km']) }} km</p>
            </div>
        </div>
    </section>

    <!-- Interactive Live Map Section (Matching User Reference Image) -->
    <section class="relative overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-md">
        <!-- Map Card Header with Realtime Controls & Multi-Modal Switcher -->
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 bg-slate-50/80 px-5 py-3.5">
            <div class="flex items-center gap-3">
                <div id="mapHeaderIcon" class="grid h-8 w-8 place-items-center rounded-lg bg-teal-600 text-white shadow-sm">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
                    </svg>
                </div>
                <div>
                    <h3 id="mapHeaderTitle" class="text-base font-bold text-slate-900">Peta Pelacakan Rute & Posisi Real-Time</h3>
                    <p class="text-xs text-slate-500">Koordinat satelit live, lintasan dua warna, dan status armada per moda.</p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <!-- 2D Map vs Satellite HD vs 3D Globe View Switcher -->
                <div class="inline-flex items-center rounded-xl border border-slate-200 bg-white p-1 text-xs shadow-xs">
                    <button type="button" id="btnDetailMap2D" onclick="switchDetailMapView('2D')"
                            title="{{ __('messages.dashboard.map.view_2d_title') }}"
                            class="map-view-btn flex items-center gap-1.5 rounded-lg px-3 py-1 font-bold bg-navy-900 text-cyan-300 shadow-xs transition cursor-pointer">
                        <x-icon name="map" class="h-3.5 w-3.5" />
                        <span>{{ __('messages.dashboard.map.view_2d') }}</span>
                    </button>
                    <button type="button" id="btnDetailMapSat" onclick="switchDetailMapView('SATELLITE')"
                            title="{{ __('messages.dashboard.map.view_satellite_title') }}"
                            class="map-view-btn flex items-center gap-1.5 rounded-lg px-3 py-1 font-semibold text-slate-600 hover:text-slate-900 transition cursor-pointer">
                        <x-icon name="satellite" class="h-3.5 w-3.5" />
                        <span>{{ __('messages.dashboard.map.view_satellite') }}</span>
                    </button>
                    <button type="button" id="btnDetailMap3D" onclick="switchDetailMapView('3D')"
                            title="{{ __('messages.dashboard.map.view_3d_title') }}"
                            class="map-view-btn flex items-center gap-1.5 rounded-lg px-3 py-1 font-semibold text-slate-600 hover:text-slate-900 transition cursor-pointer">
                        <x-icon name="globe" class="h-3.5 w-3.5" />
                        <span>{{ __('messages.dashboard.map.view_3d') }}</span>
                        <span class="rounded bg-teal-500/20 px-1 py-0.5 text-[9px] font-black text-teal-700 uppercase">3D</span>
                    </button>
                </div>

                <!-- Interactive Transport Mode Switcher / Simulator (Bagian 2) -->
                <div class="flex items-center gap-1 rounded-xl border border-slate-200 bg-white p-1 text-xs shadow-xs">
                    <span class="px-2 text-[10px] font-bold uppercase tracking-wider text-slate-400">Moda:</span>
                    <button type="button" onclick="switchTransportMode('SEA')" id="btnModeSEA"
                            class="mode-switch-btn inline-flex items-center gap-1 rounded-lg px-2.5 py-1 text-xs font-semibold transition hover:bg-slate-50">
                        <x-icon name="ship" class="h-3.5 w-3.5" /> Laut
                    </button>
                    <button type="button" onclick="switchTransportMode('ROAD')" id="btnModeROAD"
                            class="mode-switch-btn inline-flex items-center gap-1 rounded-lg px-2.5 py-1 text-xs font-semibold transition hover:bg-slate-50">
                        <x-icon name="truck" class="h-3.5 w-3.5" /> Darat
                    </button>
                </div>

                <!-- Sync API button -->
                <button id="btnManualSync" type="button"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 hover:text-cyan-700">
                    <svg id="syncIcon" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                    </svg>
                    <span id="syncText">Sync API</span>
                </button>

                <div class="hidden text-xs text-slate-400 sm:block">
                    Terakhir diperbarui: <span id="syncTimestamp" class="font-mono font-medium text-slate-600">{{ $weather['synced_at'] ?? now()->format('H:i:s T') }}</span>
                </div>
            </div>
        </div>

        <!-- The Map Container (2D Leaflet and 3D Globe) -->
        <div class="ct-map-stage h-[360px] sm:h-[460px] lg:min-h-[540px] w-full rounded-b-2xl">
            <!-- 2D Leaflet Map -->
            <div id="liveTrackingMap" class="ct-map-layer ct-map-layer-active"></div>

            <!-- 3D Globe Container (Globe.gl) -->
            <div id="liveTrackingGlobeContainer" class="ct-map-layer ct-map-layer-inactive h-[360px] sm:h-[460px] lg:min-h-[540px] w-full overflow-hidden rounded-b-2xl bg-[#040d1a]">
                <!-- Dedicated WebGL Canvas Mount -->
                <div id="detailGlobeCanvasMount" class="ct-globe-mount isolate z-0"></div>

                <!-- Floating Controls in Top-Left / Top-Right on Mobile -->
                <div class="pointer-events-auto absolute top-2.5 right-2.5 sm:right-auto sm:top-4 sm:left-4 z-30 flex items-center gap-1.5 sm:gap-2">
                    <button type="button" id="btnDetailGlobeAutoRotate" onclick="toggleDetailGlobeAutoRotate()"
                            title="{{ __('messages.dashboard.map.auto_rotate') }}"
                            class="flex items-center gap-1 sm:gap-1.5 rounded-xl border border-white/20 bg-navy-950/90 px-2.5 py-1 sm:px-3 sm:py-1.5 text-[11px] sm:text-xs font-bold text-cyan-300 shadow-lg backdrop-blur-md transition hover:bg-navy-900 cursor-pointer">
                        <span id="detailGlobeAutoRotateIcon" class="inline-flex items-center transition-transform duration-500 animate-spin"><x-icon name="refresh-cw" class="h-3.5 w-3.5" /></span>
                        <span id="detailGlobeAutoRotateText">{{ __('messages.dashboard.map.auto_rotate') }}</span>
                    </button>
                    <button type="button" id="btnDetailGlobeResetView" onclick="resetDetailGlobeView()"
                            title="{{ __('messages.dashboard.map.reset_view') }}"
                            class="flex items-center gap-1 sm:gap-1.5 rounded-xl border border-white/20 bg-navy-950/90 px-2.5 py-1 sm:px-3 sm:py-1.5 text-[11px] sm:text-xs font-bold text-slate-200 shadow-lg backdrop-blur-md transition hover:bg-navy-900 hover:text-white cursor-pointer">
                        <x-icon name="target" class="h-3.5 w-3.5 text-[#DFC57B]" />
                        <span>{{ __('messages.dashboard.map.reset_view') }}</span>
                    </button>
                </div>

                <!-- Globe Hint in Bottom-Left -->
                <div class="pointer-events-none hidden sm:flex absolute bottom-4 left-4 z-30 flex-wrap items-center gap-2 rounded-xl border border-white/10 bg-navy-950/85 px-3.5 py-2 text-xs text-slate-300 shadow-xl backdrop-blur-md">
                    <span class="flex items-center gap-1.5 font-bold text-teal-300">
                        <span class="h-2 w-2 rounded-full bg-teal-400 animate-ping"></span>
                        <span>{{ $shipment->shipment_number }}</span>
                    </span>
                    <span class="text-white/20">|</span>
                    <span class="text-[11px] text-slate-400">{{ __('messages.dashboard.map.globe_hint') }}</span>
                </div>
            </div>

            <!-- Floating Glassmorphism Card: Live Marine Weather via Open-Meteo API -->
            <div class="pointer-events-auto absolute bottom-2.5 left-2.5 sm:bottom-auto sm:left-auto sm:top-4 sm:right-4 z-[900] w-[180px] sm:w-64 md:w-72 rounded-2xl border border-white/60 bg-white/90 p-2 sm:p-3.5 shadow-xl backdrop-blur-md transition-all">
                <div class="flex items-center justify-between border-b border-slate-200/70 pb-2">
                    <div class="flex items-center gap-1.5">
                        <span class="relative flex h-2.5 w-2.5">
                            <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-teal-400 opacity-75"></span>
                            <span class="relative inline-flex h-2.5 w-2.5 rounded-full bg-teal-500"></span>
                        </span>
                        <span class="text-xs font-bold tracking-tight text-slate-800">Marine Weather API</span>
                    </div>
                    <span class="rounded bg-teal-100 px-1.5 py-0.5 text-[10px] font-bold text-teal-800">Open-Meteo</span>
                </div>

                <div class="mt-2.5 grid grid-cols-2 gap-2 text-xs">
                    <div>
                        <span class="block text-[10px] font-medium uppercase text-slate-400">Kondisi Laut</span>
                        <p id="weatherCondition" class="inline-flex items-center gap-1 font-bold text-slate-800">
                            <x-icon :name="$weather['condition_icon'] ?? 'cloud-sun'" class="h-4 w-4 text-amber-500" />
                            <span>{{ $weather['condition_text'] ?? 'Partly Cloudy' }}</span>
                        </p>
                    </div>
                    <div>
                        <span class="block text-[10px] font-medium uppercase text-slate-400">Suhu Udara</span>
                        <p id="weatherTemp" class="font-bold text-slate-800">
                            {{ $weather['temperature'] ?? 28.5 }} °C
                        </p>
                    </div>
                    <div>
                        <span class="block text-[10px] font-medium uppercase text-slate-400">Kecepatan Angin</span>
                        <p id="weatherWind" class="font-bold text-slate-800">
                            {{ $weather['wind_speed_knots'] ?? 8.0 }} kts
                            <span class="text-[10px] font-normal text-slate-500">({{ $weather['wind_speed_kmh'] ?? 14.8 }} km/h)</span>
                        </p>
                    </div>
                    <div>
                        <span class="block text-[10px] font-medium uppercase text-slate-400">Status Ombak</span>
                        <p id="weatherSea" class="font-bold text-teal-700">
                            {{ $weather['sea_state'] ?? 'Smooth Sea' }}
                        </p>
                    </div>
                </div>

                <div class="mt-2.5 flex items-center justify-between border-t border-slate-200/70 pt-2 text-[10px] text-slate-500">
                    <span class="font-mono" id="weatherCoords">
                        Lat {{ number_format($telemetry['current_position']['latitude'], 2) }}°, Lng {{ number_format($telemetry['current_position']['longitude'], 2) }}°
                    </span>
                    <span class="font-semibold text-teal-700">Live Satellite Data</span>
                </div>
            </div>

            <!-- Floating Bottom-Right GPS Re-Center FAB Button (Matching User Screenshot) -->
            <button id="btnRecenter" type="button" title="Pusatkan ke posisi kapal (Re-center)"
                    class="absolute bottom-6 right-6 z-[900] flex h-13 w-13 items-center justify-center rounded-full bg-white text-slate-700 shadow-2xl ring-1 ring-slate-200/80 transition-all hover:bg-slate-50 hover:scale-105 active:scale-95 focus:outline-none">
                <svg class="h-7 w-7 text-slate-800" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                    <circle cx="12" cy="12" r="7" stroke="currentColor" />
                    <circle cx="12" cy="12" r="3" fill="currentColor" />
                    <line x1="12" y1="2" x2="12" y2="5" stroke="currentColor" stroke-linecap="round" />
                    <line x1="12" y1="19" x2="12" y2="22" stroke="currentColor" stroke-linecap="round" />
                    <line x1="2" y1="12" x2="5" y2="12" stroke="currentColor" stroke-linecap="round" />
                    <line x1="19" y1="12" x2="22" y2="12" stroke="currentColor" stroke-linecap="round" />
                </svg>
            </button>

            <!-- Map Legend in Bottom-Left -->
            <div id="map2dLegend" class="pointer-events-none absolute bottom-4 left-4 z-[900] hidden rounded-xl bg-white/90 p-2.5 shadow-md backdrop-blur-sm sm:block">
                <div class="flex items-center gap-4 text-xs font-medium text-slate-700">
                    <div class="flex items-center gap-1.5">
                        <span class="h-2 w-5 rounded-full bg-slate-400"></span>
                        <span>Rute Terlewati</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span id="legendRemainingColor" class="h-2.5 w-6 rounded-full bg-[#00a884] transition-colors"></span>
                        <span id="legendRemainingText" class="font-bold text-[#00a884] transition-colors">Rute Menuju Tujuan</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Two-Column Section: Tracking Events History & Mayora Cargo Manifest -->
    <div class="grid gap-6 lg:grid-cols-12">
        <!-- Left: Tracking History Timeline -->
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm md:p-7 lg:col-span-7">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-4">
                <div>
                    <h3 class="text-lg font-bold text-slate-900">{{ __('messages.timeline_page.title') }}</h3>
                    <p class="text-xs text-slate-500">{{ __('messages.timeline_page.sub') }}</p>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('timeline.show', $shipment) }}" class="inline-flex items-center gap-1 rounded-full bg-cyan-50 px-3 py-1 text-xs font-bold text-ocean-700 border border-cyan-200 hover:bg-cyan-100">
                        <x-icon name="clock" class="h-3.5 w-3.5" /> {{ __('messages.nav.timeline') }}
                    </a>
                    <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">
                        {{ $shipment->trackingEvents->count() }} {{ __('messages.timeline_page.recorded_events') }}
                    </span>
                </div>
            </div>

            <div class="mt-6">
                @forelse($shipment->trackingEvents->sortByDesc('event_time')->values() as $event)
                    @php $isLatest = $loop->first; @endphp
                    <article class="grid grid-cols-[64px_24px_1fr] gap-2 sm:gap-3">
                        <!-- Left Column: Date & Time -->
                        <div class="pb-6 pt-0.5 text-right leading-tight">
                            <div class="text-xs font-semibold {{ $isLatest ? 'text-emerald-700' : 'text-slate-500' }}">
                                {{ $event->event_time?->format('d M') ?? '—' }}
                            </div>
                            <div class="text-[11px] font-mono {{ $isLatest ? 'text-emerald-600 font-bold' : 'text-slate-400' }}">
                                {{ $event->event_time?->format('H:i') ?? '—' }}
                            </div>
                        </div>

                        <!-- Center Column: Vertical line & dot -->
                        <div class="relative flex flex-col items-center">
                            <span class="relative z-10 mt-1.5 flex h-3 w-3 shrink-0 items-center justify-center rounded-full {{ $event->is_exception ? 'bg-rose-500 ring-4 ring-rose-100' : ($isLatest ? 'bg-emerald-500 ring-4 ring-emerald-100' : 'bg-slate-300') }}">
                                @if($isLatest && !$event->is_exception)
                                    <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-60"></span>
                                @endif
                            </span>
                            @if(! $loop->last)
                                <div class="w-px flex-1 bg-slate-200"></div>
                            @endif
                        </div>

                        <!-- Content -->
                        <div class="pb-6 pt-0.5">
                            <p class="text-sm leading-relaxed {{ $isLatest ? 'font-bold text-emerald-700' : 'text-slate-600' }}">{{ $event->description }}</p>

                            <div class="mt-1.5 flex flex-wrap items-center gap-3 text-xs text-slate-400">
                                <span class="inline-flex items-center gap-1"><x-icon name="map-pin" class="h-3.5 w-3.5 text-ocean-500" /> {{ $event->location_name ?? $event->location?->name ?? 'Maritime Location' }}</span>
                                @if($event->latitude && $event->longitude)
                                    <button type="button"
                                            onclick="focusWaypoint({{ (float)$event->latitude }}, {{ (float)$event->longitude }}, '{{ addslashes($event->location_name ?? $event->event_type) }}')"
                                            class="inline-flex items-center gap-1 font-semibold text-teal-700 hover:text-teal-900 hover:underline cursor-pointer">
                                        Lihat Titik di Peta
                                    </button>
                                @endif
                            </div>
                        </div>
                    </article>
                @empty
                    <p class="rounded-xl bg-slate-50 p-6 text-center text-sm text-slate-500">
                        {{ __('messages.timeline_page.no_events') }}
                    </p>
                @endforelse
            </div>
        </section>

        <!-- Right: Mayora Export Cargo Manifest & Buyer Details -->
        <div class="space-y-6 lg:col-span-5">
            <!-- Mayora Product Manifest Card -->
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm md:p-6">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="font-bold text-slate-900">Manifes Produk Ekspor Mayora</h3>
                    <span class="rounded bg-amber-100 px-2.5 py-0.5 text-xs font-bold text-amber-900">FCL / Dry Cargo</span>
                </div>

                <div class="mt-4 space-y-3">
                    @forelse($shipment->items as $item)
                        @php
                            $productIcons = [
                                'Kopiko' => 'package',
                                'Danisa' => 'package',
                                'Torabika' => 'package',
                                'Beng' => 'package',
                            ];
                            $icon = 'package';
                            foreach ($productIcons as $needle => $iconName) {
                                if (stripos($item->product_name, $needle) !== false) {
                                    $icon = $iconName;
                                    break;
                                }
                            }
                        @endphp
                        <div class="rounded-xl border border-slate-100 bg-slate-50 p-3.5">
                            <div class="flex items-start gap-3">
                                <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white border border-slate-200 text-ocean-600 shadow-xs">
                                    <x-icon :name="$icon" class="h-4 w-4" />
                                </span>
                                <div class="flex-1">
                                    <h4 class="font-bold text-slate-900 text-sm">{{ $item->product_name }}</h4>
                                    <div class="mt-1 flex flex-wrap gap-2 text-xs text-slate-500">
                                        <span>HS Code: <strong class="font-mono text-slate-700">{{ $item->hs_code ?? '1905.31.00' }}</strong></span>
                                        <span>•</span>
                                        <span>Jumlah: <strong class="text-slate-800">{{ number_format($item->packages_count) }} {{ $item->package_type ?? 'Cartons' }}</strong></span>
                                    </div>
                                    <div class="mt-1.5 flex justify-between text-xs text-slate-600 border-t border-slate-200/60 pt-1.5">
                                        <span>Berat Kotor: <strong>{{ number_format($item->gross_weight_kg, 1) }} kg</strong></span>
                                        <span>Volume: <strong>{{ number_format($item->volume_cbm ?? 0, 1) }} CBM</strong></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="rounded-xl bg-slate-50 p-4 text-center text-xs text-slate-500">
                            Produk utama: Kopiko Coffee Candy 100g Pouch / Danisa Butter Cookies 454g
                        </div>
                    @endforelse
                </div>

                <div class="mt-4 rounded-xl bg-slate-100/70 p-3 text-xs text-slate-600">
                    <p class="font-semibold text-slate-800">Petunjuk Khusus & Karantina:</p>
                    <p class="mt-1 text-slate-500 leading-relaxed">{{ $shipment->special_instructions ?? 'Handle with Care. Keep Dry & Ventilated. EU & FDA Food Safety Regulations Enclosed.' }}</p>
                </div>
            </section>

            <!-- Buyer & Consignee Information -->
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm md:p-6">
                <h3 class="font-bold text-slate-900 border-b border-slate-100 pb-3">Penerima Global (Consignee)</h3>

                <div class="mt-3 space-y-2 text-xs">
                    <div class="flex justify-between py-1 border-b border-slate-100">
                        <span class="text-slate-500">Perusahaan Pembeli</span>
                        <span class="font-bold text-slate-900">{{ $shipment->customer?->company_name ?? $shipment->customer?->name ?? 'Global Buyer' }}</span>
                    </div>
                    <div class="flex justify-between py-1 border-b border-slate-100">
                        <span class="text-slate-500">Kontak Person</span>
                        <span class="font-semibold text-slate-800">{{ $shipment->customer?->name ?? '—' }}</span>
                    </div>
                    <div class="flex justify-between py-1 border-b border-slate-100">
                        <span class="text-slate-500">Email Verifikasi</span>
                        <span class="font-mono text-cyan-800">{{ $shipment->customer?->email ?? '—' }}</span>
                    </div>
                    <div class="flex justify-between py-1">
                        <span class="text-slate-500">Operator Pelayaran</span>
                        <span class="font-semibold text-slate-800">{{ $shipment->carrier?->name }} ({{ $shipment->carrier?->scac }})</span>
                    </div>
                </div>

                @if($shipment->carrier?->tracking_url_template)
                    @php
                        $carrierUrl = str_replace(
                            ['{tracking_number}', '{container_number}'],
                            [$shipment->bill_of_lading_number ?? $shipment->container_number, $shipment->container_number],
                            $shipment->carrier->tracking_url_template
                        );
                    @endphp
                    <a href="{{ $carrierUrl }}" target="_blank" rel="noopener noreferrer"
                       class="mt-4 flex w-full items-center justify-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-100 hover:text-cyan-800">
                        <span>Buka Tracking Resmi {{ $shipment->carrier->name }}</span>
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                        </svg>
                    </a>
                @endif
            </section>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    <!-- Leaflet JS -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    @include('partials.registered-places-script')
    <script>
        // 3D Globe Global State (Hoisted to top of script)
        var detailGlobeInstance = null;
        var detailViewMode = '2D';
        var isDetailGlobeAutoRotating = true;

        // Server Telemetry Payload
        const telemetryData = @json($telemetry);
        const shipmentData = @json($shipment);

        const currentPos = [
            Number(telemetryData.current_position.latitude),
            Number(telemetryData.current_position.longitude)
        ];
        const originPos = [
            Number(telemetryData.origin.latitude),
            Number(telemetryData.origin.longitude)
        ];
        const destPos = [
            Number(telemetryData.destination.latitude),
            Number(telemetryData.destination.longitude)
        ];

        const destinationName = telemetryData.destination.name || telemetryData.destination.city || 'Tujuan Akhir';
        const destinationCountry = telemetryData.destination.country_code ? `, ${telemetryData.destination.country_code}` : '';
        const destinationFullLabel = destinationName + destinationCountry;

        const detailMaxZoom = {{ (int) config('services.maps.max_zoom', 20) }};
        const detailSatNativeZoom = {{ (int) config('services.maps.satellite_native_max_zoom', 19) }};

        // Initialize Leaflet Map
        const map = L.map('liveTrackingMap', {
            zoomControl: false, // custom position
            minZoom: 2,
            maxZoom: detailMaxZoom,
            worldCopyJump: false
        }).setView(currentPos, 7);

        // Zoom control on top-left
        L.control.zoom({ position: 'topleft' }).addTo(map);

        const detailTileBounds = [[-85.0511, -540], [85.0511, 540]];

        // Layer 1: Esri World Street Map (Clean, high-detail pastel colors, seamless Pacific wrapping!)
        const streetLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}', {
            attribution: 'Tiles &copy; Esri',
            maxNativeZoom: 17,
            maxZoom: detailMaxZoom,
            noWrap: false,
            bounds: detailTileBounds
        }).addTo(map);

        // Layer 2: OpenStreetMap Standard
        const osmLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
            maxNativeZoom: 19,
            maxZoom: detailMaxZoom,
            noWrap: false,
            bounds: detailTileBounds
        });

        // Layer 3: CartoDB Voyager
        const voyagerLayer = L.tileLayer('https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png', {
            attribution: '&copy; CARTO &copy; OpenStreetMap',
            subdomains: 'abcd',
            maxNativeZoom: 19,
            maxZoom: detailMaxZoom,
            noWrap: false,
            bounds: detailTileBounds
        });

        // Layer 4: High-Resolution Satellite Imagery (Close-Up Zoom)
        const satelliteLayer = L.tileLayer(@json(config('services.maps.satellite_tile_url')), {
            attribution: 'Tiles &copy; Esri &mdash; Source: Esri, Maxar, Earthstar Geographics',
            maxNativeZoom: detailSatNativeZoom,
            maxZoom: detailMaxZoom,
            noWrap: false,
            bounds: detailTileBounds
        });

        const satelliteLabelsLayer = L.tileLayer(@json(config('services.maps.satellite_labels_url')), {
            attribution: '&copy; CARTO',
            subdomains: 'abcd',
            maxNativeZoom: 19,
            maxZoom: detailMaxZoom,
            noWrap: false,
            bounds: detailTileBounds
        });

        let detailSatErrCount = 0;
        satelliteLayer.on('tileerror', () => {
            detailSatErrCount++;
            if (detailSatErrCount >= 6 && map.hasLayer(satelliteLayer)) {
                map.removeLayer(satelliteLayer);
                if (map.hasLayer(satelliteLabelsLayer)) map.removeLayer(satelliteLabelsLayer);
                if (!map.hasLayer(streetLayer)) streetLayer.addTo(map);
                detailSatErrCount = 0;
            }
        });

        // Layer control
        const detailPlacesLayer = renderCargoTracePlaces2D(map);
        const detailSatLabel = @json(__('messages.dashboard.map.satellite_hybrid'));
        L.control.layers({
            'Street Map (Clean)': streetLayer,
            'OpenStreetMap': osmLayer,
            'Voyager (Carto)': voyagerLayer,
            [detailSatLabel]: satelliteLayer
        }, detailPlacesLayer ? { 'Tempat & Toko Terdaftar': detailPlacesLayer } : null, { position: 'topleft' }).addTo(map);

        map.on('baselayerchange', (e) => {
            if (e.layer === satelliteLayer) {
                if (!map.hasLayer(satelliteLabelsLayer)) satelliteLabelsLayer.addTo(map);
            } else if (map.hasLayer(satelliteLabelsLayer)) {
                map.removeLayer(satelliteLabelsLayer);
            }
        });

        // 1. Two-Tone Polylines (Matching user reference, high-contrast over Satellite)
        const detailRoutePane = ensureCargoTraceRoutePane(map);
        // Traversed Route (Grey Line + White Halo)
        const traversedCoords = telemetryData.route.traversed_points.map(p => [Number(p[0]), Number(p[1])]);
        let traversedPolyline = null;
        if (traversedCoords.length >= 2) {
            L.polyline(traversedCoords, {
                pane: detailRoutePane,
                color: '#ffffff',
                weight: 7.5,
                opacity: 0.8,
                lineCap: 'round',
                lineJoin: 'round',
                interactive: false
            }).addTo(map);
            traversedPolyline = L.polyline(traversedCoords, {
                pane: detailRoutePane,
                color: '#94a3b8', // slate 400
                weight: 4.5,
                opacity: 0.95,
                lineCap: 'round',
                lineJoin: 'round',
                dashArray: null
            }).addTo(map);
        }

        // Remaining Route (Bold Vivid Teal Line #00a884 + White Halo)
        const remainingCoords = telemetryData.route.remaining_points.map(p => [Number(p[0]), Number(p[1])]);
        let remainingPolyline = null;
        if (remainingCoords.length >= 2) {
            L.polyline(remainingCoords, {
                pane: detailRoutePane,
                color: '#ffffff',
                weight: 8.5,
                opacity: 0.85,
                lineCap: 'round',
                lineJoin: 'round',
                interactive: false
            }).addTo(map);
            remainingPolyline = L.polyline(remainingCoords, {
                pane: detailRoutePane,
                color: '#00a884', // bright cyan / teal matching screenshot!
                weight: 5.5,
                opacity: 0.98,
                lineCap: 'round',
                lineJoin: 'round'
            }).addTo(map);
        }

        // 2. Multi-Modal 3D SVG & Pulse Generator (Uniform Vibe across SEA, AIR, ROAD)
        function buildMarkerHtml(mode) {
            if (mode === 'AIR') {
                return `
                    <div class="relative cursor-pointer select-none">
                        <!-- Air Altitude Radar Pulse (Sky Blue #0284c7) -->
                        <div class="plane-pulse"></div>
                        <div class="plane-pulse-inner"></div>

                        <!-- 3D Cargo Aircraft (Boeing 747/777 Freighter style) -->
                        <svg class="h-10 w-10 filter drop-shadow-lg transition-transform hover:scale-115" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <!-- Vapor Wake / Cloud Shadow -->
                            <ellipse cx="32" cy="54" rx="24" ry="5" fill="#38bdf8" fill-opacity="0.35"/>
                            <ellipse cx="32" cy="53" rx="16" ry="3" fill="#0284c7" fill-opacity="0.25"/>

                            <!-- Jet Turbines Under Wings -->
                            <rect x="17" y="34" width="6" height="11" rx="3" fill="#475569"/>
                            <rect x="41" y="34" width="6" height="11" rx="3" fill="#475569"/>
                            <circle cx="20" cy="36" r="2.2" fill="#0284c7"/>
                            <circle cx="44" cy="36" r="2.2" fill="#0284c7"/>

                            <!-- Main Swept Wings -->
                            <path d="M32 23 L6 41 L6 45 L30 37 L32 37 L34 37 L58 45 L58 41 Z" fill="#f8fafc" stroke="#94a3b8" stroke-width="1"/>
                            <!-- Winglets Sky Blue -->
                            <path d="M6 41 L6 45 L9 43 Z" fill="#0284c7"/>
                            <path d="M58 41 L58 45 L55 43 Z" fill="#0284c7"/>

                            <!-- Horizontal Tail Stabilizers -->
                            <path d="M22 51 L32 45 L42 51 L32 49 Z" fill="#cbd5e1"/>

                            <!-- Fuselage Body (Aerodynamic White) -->
                            <path d="M32 7 C27 13 26 36 27 51 C27 53 37 53 37 51 C38 36 37 13 32 7 Z" fill="#ffffff" stroke="#cbd5e1" stroke-width="1.2"/>

                            <!-- Cockpit Windshield (Deep Sapphire Blue) -->
                            <path d="M29 13 C30 11 34 11 35 13 L34 16 L30 16 Z" fill="#0369a1"/>

                            <!-- Cargo Livery Stripe (Mayora Cyan / Blue) -->
                            <path d="M29.5 20 L34.5 20 L34.5 44 L29.5 44 Z" fill="#0284c7" fill-opacity="0.85"/>

                            <!-- Vertical Tail Fin (Rudder) -->
                            <path d="M31 43 L33 43 L34.5 53 L29.5 53 Z" fill="#0284c7"/>
                        </svg>
                    </div>
                `;
            } else if (mode === 'ROAD') {
                return `
                    <div class="relative cursor-pointer select-none">
                        <!-- Highway GPS Radar Pulse (Emerald Green #059669) -->
                        <div class="truck-pulse"></div>
                        <div class="truck-pulse-inner"></div>

                        <!-- 3D Heavy-Duty Container Truck / Wingbox -->
                        <svg class="h-10 w-10 filter drop-shadow-lg transition-transform hover:scale-115" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <!-- Asphalt Ground Shadow -->
                            <ellipse cx="32" cy="54" rx="26" ry="6" fill="#1e293b" fill-opacity="0.35"/>

                            <!-- Heavy Duty Wheels & Silver Rims -->
                            <rect x="11" y="46" width="7" height="7" rx="3.5" fill="#0f172a"/>
                            <circle cx="14.5" cy="49.5" r="1.8" fill="#94a3b8"/>
                            <rect x="23" y="46" width="7" height="7" rx="3.5" fill="#0f172a"/>
                            <circle cx="26.5" cy="49.5" r="1.8" fill="#94a3b8"/>
                            <rect x="41" y="46" width="7" height="7" rx="3.5" fill="#0f172a"/>
                            <circle cx="44.5" cy="49.5" r="1.8" fill="#94a3b8"/>
                            <rect x="50" y="46" width="7" height="7" rx="3.5" fill="#0f172a"/>
                            <circle cx="53.5" cy="49.5" r="1.8" fill="#94a3b8"/>

                            <!-- Steel Chassis Frame -->
                            <rect x="9" y="43" width="50" height="4" rx="1" fill="#475569"/>

                            <!-- 40ft High-Cube Cargo Container (Mayora Emerald Green #059669) -->
                            <rect x="20" y="18" width="39" height="25" rx="2" fill="#059669" stroke="#047857" stroke-width="1.2"/>
                            <!-- Corrugated Box Ribs -->
                            <line x1="26" y1="20" x2="26" y2="41" stroke="#047857" stroke-width="1.2"/>
                            <line x1="32" y1="20" x2="32" y2="41" stroke="#047857" stroke-width="1.2"/>
                            <line x1="38" y1="20" x2="38" y2="41" stroke="#047857" stroke-width="1.2"/>
                            <line x1="44" y1="20" x2="44" y2="41" stroke="#047857" stroke-width="1.2"/>
                            <line x1="50" y1="20" x2="50" y2="41" stroke="#047857" stroke-width="1.2"/>
                            <!-- Container Top Highlight Stripe -->
                            <rect x="20" y="18" width="39" height="3" fill="#10b981"/>

                            <!-- Truck Cabin (Aerodynamic Heavy Hauler) -->
                            <path d="M6 43 L6 31 C6 28 8 25 11 25 L19 25 L19 43 Z" fill="#ffffff" stroke="#cbd5e1" stroke-width="1.2"/>
                            <!-- Panoramic Windshield (Sky Blue Glass) -->
                            <path d="M7 31 C7 28 9 27 12 27 L15 27 L15 35 L7 35 Z" fill="#0284c7"/>
                            <rect x="16" y="27" width="2.5" height="8" fill="#0369a1"/>
                            <!-- Golden Amber Headlights -->
                            <rect x="5.5" y="37" width="3.5" height="3" rx="0.8" fill="#f59e0b"/>
                            <!-- Front Bumper -->
                            <rect x="5" y="41" width="4" height="4" rx="1" fill="#64748b"/>
                        </svg>
                    </div>
                `;
            }

            // Default: SEA (Kapal Laut)
            return `
                <div class="relative cursor-pointer select-none">
                    <!-- Sonar radar pulse waves (Cyan / Teal) -->
                    <div class="vessel-pulse"></div>
                    <div class="vessel-pulse-inner"></div>

                    <!-- 3D Ship Icon -->
                    <svg class="h-10 w-10 filter drop-shadow-lg transition-transform hover:scale-115" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <ellipse cx="32" cy="54" rx="26" ry="7" fill="#38bdf8" fill-opacity="0.35"/>
                        <ellipse cx="32" cy="53" rx="20" ry="4" fill="#0284c7" fill-opacity="0.25"/>

                        <path d="M8 38 L16 50 C24 53 40 53 48 50 L56 38 C56 38 46 41 32 41 C18 41 8 38 8 38 Z" fill="#ef4444"/>
                        <path d="M12 44 C20 48 44 48 52 44 L50 47 C42 50 22 50 14 47 Z" fill="#b91c1c"/>
                        <path d="M10 40 C22 43 42 43 54 40 L53 42 C41 45 23 45 11 42 Z" fill="#06b6d4"/>

                        <path d="M12 36 L15 39 C24 41 40 41 49 39 L52 36 C52 36 43 38 32 38 C21 38 12 36 12 36 Z" fill="#f8fafc"/>

                        <rect x="20" y="27" width="24" height="9" rx="2" fill="#ffffff" stroke="#cbd5e1" stroke-width="1"/>
                        <rect x="23" y="29.5" width="3" height="3" rx="0.5" fill="#0284c7"/>
                        <rect x="28" y="29.5" width="3" height="3" rx="0.5" fill="#0284c7"/>
                        <rect x="33" y="29.5" width="3" height="3" rx="0.5" fill="#0284c7"/>
                        <rect x="38" y="29.5" width="3" height="3" rx="0.5" fill="#0284c7"/>

                        <rect x="24" y="20" width="16" height="7" rx="1.5" fill="#ffffff" stroke="#cbd5e1" stroke-width="1"/>
                        <rect x="27" y="22" width="3" height="2.5" rx="0.5" fill="#0369a1"/>
                        <rect x="34" y="22" width="3" height="2.5" rx="0.5" fill="#0369a1"/>

                        <rect x="29" y="13" width="6" height="7" rx="1" fill="#dc2626"/>
                        <rect x="28.5" y="12" width="7" height="2" rx="0.5" fill="#1e293b"/>

                        <line x1="32" y1="12" x2="32" y2="7" stroke="#64748b" stroke-width="1.5"/>
                        <circle cx="32" cy="6.5" r="1.5" fill="#ef4444"/>
                    </svg>
                </div>
            `;
        }

        // Multi-Modal Configurations Dictionary
        const modeConfigs = {
            SEA: {
                label: 'Laut (Kapal Laut)',
                iconName: 'ship',
                prefix: 'Dalam perjalanan ke',
                color: '#00a884',
                vehicle: shipmentData.vessel_name || 'Maersk Mc-Kinney Moller',
                speed: telemetryData.speed_formatted || '18.5 Kts (34.3 km/h)',
                badgeBg: 'bg-cyan-50 text-cyan-700 ring-cyan-300'
            },
            AIR: {
                label: 'Udara (Pesawat Cargo)',
                iconName: 'plane',
                prefix: 'Dalam penerbangan ke',
                color: '#0284c7',
                vehicle: shipmentData.vehicle_identifier || 'Boeing 747-400F Cargo Express',
                speed: '840 km/h (Mach 0.78)',
                badgeBg: 'bg-sky-50 text-sky-700 ring-sky-300'
            },
            ROAD: {
                label: 'Darat (Mobil Truk)',
                iconName: 'truck',
                prefix: 'Dalam perjalanan darat ke',
                color: '#059669',
                vehicle: shipmentData.vehicle_identifier || 'Truk Wingbox Volvo FMX 440',
                speed: '68 km/h',
                badgeBg: 'bg-emerald-50 text-emerald-700 ring-emerald-300'
            }
        };

        let currentActiveMode = telemetryData.transport_mode || 'SEA';

        function createModeMarkerIcon(mode) {
            return L.divIcon({
                html: buildMarkerHtml(mode),
                className: `custom-${mode.toLowerCase()}-marker`,
                iconSize: [40, 40],
                iconAnchor: [20, 20],
                popupAnchor: [0, -22]
            });
        }

        const vesselMarker = L.marker(currentPos, {
            icon: createModeMarkerIcon(currentActiveMode),
            zIndexOffset: 1000
        }).addTo(map);

        // 3. Permanent Floating Callout Badge
        function getCalloutHtml(mode) {
            const cfg = modeConfigs[mode] || modeConfigs.SEA;
            return `
                <div class="custom-vessel-callout" onclick="map.flyTo([${currentPos[0]}, ${currentPos[1]}], 8, { duration: 1.2 })">
                    <div class="callout-sub">
                        <span>${cfg.prefix}</span>
                    </div>
                    <div class="callout-dest" style="color: ${cfg.color}">${destinationFullLabel}</div>
                    <div class="callout-arrow"></div>
                </div>
            `;
        }

        vesselMarker.bindPopup(getCalloutHtml(currentActiveMode), {
            className: 'vessel-callout-wrapper',
            closeButton: false,
            autoClose: false,
            closeOnClick: false,
            offset: [0, -10]
        }).openPopup();

        // Mode Switching Function for Live Testing & Seamless Simulation
        window.switchTransportMode = function(mode) {
            if (!modeConfigs[mode]) return;
            currentActiveMode = mode;
            const cfg = modeConfigs[mode];

            // 1. Update button states
            ['SEA', 'ROAD'].forEach(m => {
                const btn = document.getElementById(`btnMode${m}`);
                if (!btn) return;
                if (m === mode) {
                    btn.className = 'mode-switch-btn inline-flex items-center gap-1 rounded-lg px-2.5 py-1 text-xs font-bold shadow-sm transition bg-navy-900 text-cyan-300 ring-1 ring-cyan-400';
                } else {
                    btn.className = 'mode-switch-btn inline-flex items-center gap-1 rounded-lg px-2.5 py-1 text-xs font-semibold transition hover:bg-slate-100 text-slate-600';
                }
            });

            // 2. Change marker icon & radar pulse animation
            vesselMarker.setIcon(createModeMarkerIcon(mode));

            // 3. Update callout popup
            vesselMarker.setPopupContent(getCalloutHtml(mode));
            if (!vesselMarker.isPopupOpen()) {
                vesselMarker.openPopup();
            }

            // 4. Update polyline color
            if (remainingPolyline) {
                remainingPolyline.setStyle({ color: cfg.color });
            }

            // 5. Update Map Legend
            const legColor = document.getElementById('legendRemainingColor');
            const legText = document.getElementById('legendRemainingText');
            if (legColor) legColor.style.backgroundColor = cfg.color;
            if (legText) {
                legText.style.color = cfg.color;
                legText.textContent = `Rute ${cfg.label}`;
            }

            // 6. Update Top Header Badges & Info
            const headerIcon = document.getElementById('headerModeIcon');
            const headerLabel = document.getElementById('headerModeLabel');
            const headerVehicle = document.getElementById('headerVehicleName');
            const speedBadge = document.getElementById('telemetrySpeedBadge');
            const headerBadge = document.getElementById('headerModeBadge');

            if (headerIcon) headerIcon.innerHTML = window.ctSvgIcon(cfg.iconName, 'h-3.5 w-3.5');
            if (headerLabel) headerLabel.textContent = cfg.label;
            if (headerVehicle) headerVehicle.innerHTML = `<span class="inline-flex items-center gap-1.5">${window.ctSvgIcon(cfg.iconName, 'h-4 w-4')} ${cfg.vehicle}</span>`;
            if (speedBadge) speedBadge.textContent = cfg.speed;
            if (headerBadge) {
                headerBadge.className = `inline-flex items-center gap-1.5 rounded-full px-3 py-0.5 text-xs font-bold shadow-xs ring-1 ring-inset ${cfg.badgeBg}`;
            }

            // 7. Update 3D Globe if initialized
            if (typeof updateDetailGlobeData === 'function') {
                updateDetailGlobeData(mode);
            }
        };

        // Initialize button highlight matching current mode
        window.switchTransportMode(currentActiveMode);

        // Keep popup open when map moves
        map.on('zoomend moveend', () => {
            if (!vesselMarker.isPopupOpen()) {
                vesselMarker.openPopup();
            }
        });

        // 4. Origin & Destination Markers
        const originIcon = L.divIcon({
            html: `<div class="port-pin bg-emerald-600 text-white w-8 h-8">${window.ctSvgIcon('factory', 'h-4 w-4')}</div>`,
            className: '',
            iconSize: [32, 32],
            iconAnchor: [16, 16]
        });
        const originMarker = L.marker(originPos, { icon: originIcon }).addTo(map)
            .bindPopup(`<strong>Origin:</strong> ${telemetryData.origin.name}<br><small>${telemetryData.origin.city}, ${telemetryData.origin.country_code}</small>`);

        const destIcon = L.divIcon({
            html: `<div class="port-pin bg-rose-600 text-white w-8 h-8">${window.ctSvgIcon('anchor', 'h-4 w-4')}</div>`,
            className: '',
            iconSize: [32, 32],
            iconAnchor: [16, 16]
        });
        const destMarker = L.marker(destPos, { icon: destIcon }).addTo(map)
            .bindPopup(`<strong>Destination:</strong> ${telemetryData.destination.name}<br><small>${telemetryData.destination.city}, ${telemetryData.destination.country_code}</small>`);

        // Intermediate Waypoints Markers
        telemetryData.waypoints.forEach(wp => {
            if (wp.latitude && wp.longitude) {
                const isException = wp.is_exception;
                const dotIcon = L.divIcon({
                    html: `<span class="block w-3 h-3 rounded-full border-2 border-white shadow ${isException ? 'bg-rose-500' : 'bg-cyan-600'}"></span>`,
                    className: '',
                    iconSize: [12, 12],
                    iconAnchor: [6, 6]
                });
                L.marker([wp.latitude, wp.longitude], { icon: dotIcon }).addTo(map)
                    .bindPopup(`<strong>${wp.event_type.replaceAll('_', ' ')}</strong><br><small>${wp.event_time}</small><br>${wp.location_name}<br><p class="text-xs text-slate-500 mt-1">${wp.description}</p>`);
            }
        });

        // Fit map bounds to view all points comfortably
        const allPoints = [originPos, currentPos, destPos];
        const bounds = L.latLngBounds(allPoints);
        map.fitBounds(bounds, { padding: [60, 60], maxZoom: 7 });

        // 5. GPS Re-Center FAB Button (Pusatkan ke posisi kapal)
        document.getElementById('btnRecenter').addEventListener('click', () => {
            map.flyTo(currentPos, Math.max(map.getZoom(), 7), {
                animate: true,
                duration: 1.2
            });
            setTimeout(() => {
                vesselMarker.openPopup();
            }, 600);
        });

        // 6. Interactive Waypoint Focus from timeline
        window.focusWaypoint = function(lat, lng, label) {
            map.flyTo([lat, lng], 9, {
                animate: true,
                duration: 1.0
            });
            L.popup()
                .setLatLng([lat, lng])
                .setContent(`<div class="p-1 font-bold text-slate-900">${label}</div>`)
                .openOn(map);
        };

        // 7. Dynamic API Refresh Handler ("sertakan maps dengan api")
        const syncButton = document.getElementById('btnManualSync');
        const syncIcon = document.getElementById('syncIcon');
        const syncText = document.getElementById('syncText');
        const syncTimestamp = document.getElementById('syncTimestamp');

        syncButton.addEventListener('click', async () => {
            syncIcon.classList.add('animate-spin');
            syncText.textContent = 'Syncing API...';
            syncButton.disabled = true;

            try {
                const response = await fetch("{{ route('tracking.data', $shipment) }}", {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                if (response.ok) {
                    const data = await response.json();
                    
                    // Update weather card
                    if (data.weather) {
                        document.getElementById('weatherCondition').innerHTML = `<span class="inline-flex items-center gap-1.5">${window.ctSvgIcon(data.weather.condition_icon || 'cloud-sun', 'h-4 w-4 text-amber-500')} ${data.weather.condition_text || 'Fair'}</span>`;
                        document.getElementById('weatherTemp').textContent = `${data.weather.temperature} °C`;
                        document.getElementById('weatherWind').innerHTML = `${data.weather.wind_speed_knots} kts <span class="text-[10px] font-normal text-slate-500">(${data.weather.wind_speed_kmh} km/h)</span>`;
                        document.getElementById('weatherSea').textContent = data.weather.sea_state;
                    }

                    // Update timestamp
                    syncTimestamp.textContent = data.synced_at || new Date().toLocaleTimeString();

                    // Animate marker slightly to indicate live ping
                    vesselMarker.setLatLng([
                        data.telemetry.current_position.latitude,
                        data.telemetry.current_position.longitude
                    ]);

                    syncText.textContent = 'API Synced!';
                    setTimeout(() => {
                        syncText.textContent = 'Sync API';
                    }, 2000);
                } else {
                    syncText.textContent = 'Sync Error';
                }
            } catch (err) {
                console.error('API Sync failed:', err);
                syncText.textContent = 'Offline';
            } finally {
                syncIcon.classList.remove('animate-spin');
                syncButton.disabled = false;
            }
        });

        // 8. 3D Globe Implementation for Tracking Detail (Globe.gl)
        const detailGlobeContainer = document.getElementById('liveTrackingGlobeContainer');
        const detailMap2DContainer = document.getElementById('liveTrackingMap');
        const recenterDetailBtn = document.getElementById('btnRecenter');

        window.switchDetailMapView = function(mode) {
            const was3D = (detailViewMode === '3D');
            const going3D = (mode === '3D');
            if (was3D !== going3D && typeof window.ctAcquireViewLock === 'function' && !window.ctAcquireViewLock('detail_map', 520)) {
                return;
            }

            detailViewMode = mode;
            const btn2D = document.getElementById('btnDetailMap2D');
            const btnSat = document.getElementById('btnDetailMapSat');
            const btn3D = document.getElementById('btnDetailMap3D');
            const map2dLegend = document.getElementById('map2dLegend');

            if (going3D) {
                btn3D.className = 'map-view-btn flex items-center gap-1.5 rounded-lg px-3 py-1 font-bold bg-navy-900 text-cyan-300 shadow-xs transition cursor-pointer';
                btn2D.className = 'map-view-btn flex items-center gap-1.5 rounded-lg px-3 py-1 font-semibold text-slate-600 hover:text-slate-900 transition cursor-pointer';
                if (btnSat) btnSat.className = 'map-view-btn flex items-center gap-1.5 rounded-lg px-3 py-1 font-semibold text-slate-600 hover:text-slate-900 transition cursor-pointer';
                if (recenterDetailBtn) recenterDetailBtn.classList.add('hidden');
                if (map2dLegend) {
                    map2dLegend.classList.add('hidden');
                    map2dLegend.style.display = 'none';
                }

                if (!detailGlobeInstance) {
                    initDetailGlobe3D();
                } else {
                    detailGlobeInstance.resumeAnimation();
                    resizeDetailGlobe();
                    updateDetailGlobeData(currentActiveMode);
                }

                if (!was3D && detailGlobeInstance && typeof window.ctSyncCamera2Dto3D === 'function') {
                    window.ctSyncCamera2Dto3D(map, detailGlobeInstance, 550);
                }
                window.ctCrossFadeMapLayers(detailGlobeContainer, detailMap2DContainer, () => resizeDetailGlobe());
            } else {
                const isSat = mode === 'SATELLITE';
                if (isSat) {
                    if (btnSat) btnSat.className = 'map-view-btn flex items-center gap-1.5 rounded-lg px-3 py-1 font-bold bg-indigo-950 text-cyan-300 shadow-xs transition cursor-pointer';
                    btn2D.className = 'map-view-btn flex items-center gap-1.5 rounded-lg px-3 py-1 font-semibold text-slate-600 hover:text-slate-900 transition cursor-pointer';
                    if (map.hasLayer(streetLayer)) map.removeLayer(streetLayer);
                    if (map.hasLayer(osmLayer)) map.removeLayer(osmLayer);
                    if (map.hasLayer(voyagerLayer)) map.removeLayer(voyagerLayer);
                    if (!map.hasLayer(satelliteLayer)) satelliteLayer.addTo(map);
                    if (!map.hasLayer(satelliteLabelsLayer)) satelliteLabelsLayer.addTo(map);
                } else {
                    btn2D.className = 'map-view-btn flex items-center gap-1.5 rounded-lg px-3 py-1 font-bold bg-navy-900 text-cyan-300 shadow-xs transition cursor-pointer';
                    if (btnSat) btnSat.className = 'map-view-btn flex items-center gap-1.5 rounded-lg px-3 py-1 font-semibold text-slate-600 hover:text-slate-900 transition cursor-pointer';
                    if (map.hasLayer(satelliteLayer)) map.removeLayer(satelliteLayer);
                    if (map.hasLayer(satelliteLabelsLayer)) map.removeLayer(satelliteLabelsLayer);
                    if (!map.hasLayer(streetLayer) && !map.hasLayer(osmLayer) && !map.hasLayer(voyagerLayer)) streetLayer.addTo(map);
                }
                btn3D.className = 'map-view-btn flex items-center gap-1.5 rounded-lg px-3 py-1 font-semibold text-slate-600 hover:text-slate-900 transition cursor-pointer';

                if (was3D && detailGlobeInstance && typeof window.ctSyncCamera3Dto2D === 'function') {
                    window.ctSyncCamera3Dto2D(detailGlobeInstance, map);
                }
                if (recenterDetailBtn) recenterDetailBtn.classList.remove('hidden');
                if (map2dLegend) {
                    map2dLegend.classList.remove('hidden');
                    map2dLegend.style.display = '';
                }

                window.ctCrossFadeMapLayers(detailMap2DContainer, detailGlobeContainer, () => {
                    map.invalidateSize(true);
                });
                setTimeout(() => {
                    if (detailGlobeInstance && detailViewMode !== '3D') {
                        detailGlobeInstance.pauseAnimation();
                    }
                }, 540);
            }
        };

        function safeText(str) {
            if (str === null || str === undefined) return '';
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function resizeDetailGlobe() {
            if (!detailGlobeInstance) return;
            const mount = document.getElementById('detailGlobeCanvasMount');
            if (!mount) return;
            if (typeof window.ctCenterAndResizeGlobe === 'function') {
                window.ctCenterAndResizeGlobe(mount, detailGlobeInstance);
            } else {
                const width = mount.clientWidth || 800;
                const height = mount.clientHeight || 540;
                detailGlobeInstance.width(width).height(height);
            }
        }

        function isValidCoord(lat, lng) {
            if (lat === null || lat === undefined || lat === '' ||
                lng === null || lng === undefined || lng === '') {
                return false;
            }
            const nLat = typeof lat === 'number' ? lat : parseFloat(lat);
            const nLng = typeof lng === 'number' ? lng : parseFloat(lng);

            if (isNaN(nLat) || isNaN(nLng) || !Number.isFinite(nLat) || !Number.isFinite(nLng)) {
                return false;
            }
            if (nLat < -90 || nLat > 90 || nLng < -180 || nLng > 180) {
                return false;
            }
            if (Math.abs(nLat) < 0.0001 && Math.abs(nLng) < 0.0001) {
                return false; // Null Island (0,0) unmapped fallback
            }
            return true;
        }

        function haversineDistanceRad(lat1, lng1, lat2, lng2) {
            const toRad = Math.PI / 180;
            const phi1 = lat1 * toRad;
            const phi2 = lat2 * toRad;
            const deltaPhi = (lat2 - lat1) * toRad;
            const deltaLambda = (lng2 - lng1) * toRad;

            const a = Math.sin(deltaPhi / 2) * Math.sin(deltaPhi / 2) +
                      Math.cos(phi1) * Math.cos(phi2) *
                      Math.sin(deltaLambda / 2) * Math.sin(deltaLambda / 2);
            return 2 * Math.atan2(Math.sqrt(a), Math.sqrt(Math.max(0, 1 - a)));
        }

        function calculateSafeArcAltitude(startLat, startLng, endLat, endLng, mode) {
            const theta = haversineDistanceRad(startLat, startLng, endLat, endLng);

            // Minimum peak clearance above globe surface (radius = 1.0)
            let minPeak = 0.14; // Default shipping sea route
            if (mode === 'AIR') {
                minPeak = 0.28; // Aircraft flight path arches higher
            } else if (mode === 'ROAD') {
                minPeak = 0.08; // Road transport stays closer to surface
            }

            const cHalf = Math.cos(theta / 2);
            const cQuarter = Math.cos(theta / 4);

            // Mathematical formula ensuring CubicBezierCurve3 never dips below radius (1.0 + minPeak)
            const numerator = 1.0 + minPeak - 0.25 * cHalf - 0.75 * cQuarter;
            const denominator = 1.125 * Math.max(0.01, cQuarter);
            const safeD = numerator / denominator;

            return Math.max(minPeak, safeD);
        }

        function getSphericalMidpoint(lat1, lng1, lat2, lng2) {
            const toRad = Math.PI / 180;
            const toDeg = 180 / Math.PI;

            const phi1 = lat1 * toRad;
            const lambda1 = lng1 * toRad;
            const phi2 = lat2 * toRad;
            const deltaLambda = (lng2 - lng1) * toRad;

            const Bx = Math.cos(phi2) * Math.cos(deltaLambda);
            const By = Math.cos(phi2) * Math.sin(deltaLambda);

            const midPhi = Math.atan2(
                Math.sin(phi1) + Math.sin(phi2),
                Math.sqrt((Math.cos(phi1) + Bx) * (Math.cos(phi1) + Bx) + By * By)
            );
            const midLambda = lambda1 + Math.atan2(By, Math.cos(phi1) + Bx);

            let midLat = midPhi * toDeg;
            let midLng = ((midLambda * toDeg + 540) % 360) - 180;

            return { lat: midLat, lng: midLng };
        }

        function initDetailGlobe3D() {
            if (typeof Globe === 'undefined') {
                console.error('Globe.gl not loaded');
                return;
            }

            const mount = document.getElementById('detailGlobeCanvasMount');
            if (!mount) return;

            const width = mount.clientWidth || 800;
            const height = mount.clientHeight || 540;

            const blueMarbleUrl = "{{ asset('vendor/globe/earth-blue-marble.jpg') }}";
            const nightSkyUrl = "{{ asset('vendor/globe/night-sky.png') }}";
            const bumpUrl = "{{ asset('vendor/globe/earth-night.jpg') }}";

            detailGlobeInstance = Globe()(mount)
                .globeImageUrl(blueMarbleUrl)
                .backgroundImageUrl(nightSkyUrl)
                .bumpImageUrl(bumpUrl)
                .showAtmosphere(true)
                .atmosphereColor('#9A213F')
                .atmosphereAltitude(0.25)
                .width(width)
                .height(height);

            // Center camera on spherical midpoint of origin and destination or current position
            if (isValidCoord(originPos[0], originPos[1]) && isValidCoord(destPos[0], destPos[1])) {
                const mid = getSphericalMidpoint(originPos[0], originPos[1], destPos[0], destPos[1]);
                detailGlobeInstance.pointOfView({ lat: mid.lat, lng: mid.lng, altitude: 1.85 }, 0);
            } else if (isValidCoord(currentPos[0], currentPos[1])) {
                detailGlobeInstance.pointOfView({ lat: currentPos[0], lng: currentPos[1], altitude: 1.85 }, 0);
            }

            detailGlobeInstance.controls().autoRotate = true;
            detailGlobeInstance.controls().autoRotateSpeed = 0.6;
            detailGlobeInstance.controls().enableDamping = true;
            detailGlobeInstance.controls().dampingFactor = 0.08;
            detailGlobeInstance.controls().minDistance = 104;
            detailGlobeInstance.controls().maxDistance = 520;
            detailGlobeInstance.controls().zoomSpeed = 1.25;
            applyCargoTraceGlobeLabels(detailGlobeInstance);
            if (typeof window.ctBindGlobeResize === 'function') {
                window.ctBindGlobeResize(mount, () => detailGlobeInstance);
            }

            detailGlobeContainer.addEventListener('pointerdown', () => {
                if (isDetailGlobeAutoRotating && detailGlobeInstance) {
                    detailGlobeInstance.controls().autoRotate = false;
                }
            });

            detailGlobeContainer.addEventListener('pointerup', () => {
                if (isDetailGlobeAutoRotating && detailGlobeInstance) {
                    setTimeout(() => {
                        if (isDetailGlobeAutoRotating && detailGlobeInstance) {
                            detailGlobeInstance.controls().autoRotate = true;
                        }
                    }, 2500);
                }
            });

            updateDetailGlobeData(currentActiveMode);
            window.addEventListener('resize', resizeDetailGlobe);
        }

        window.toggleDetailGlobeAutoRotate = function() {
            if (!detailGlobeInstance) return;
            isDetailGlobeAutoRotating = !isDetailGlobeAutoRotating;
            detailGlobeInstance.controls().autoRotate = isDetailGlobeAutoRotating;

            const icon = document.getElementById('detailGlobeAutoRotateIcon');
            const btn = document.getElementById('btnDetailGlobeAutoRotate');
            if (isDetailGlobeAutoRotating) {
                if (icon) icon.className = 'inline-block transition-transform duration-500 animate-spin';
                if (btn) btn.className = 'flex items-center gap-1.5 rounded-xl border border-white/20 bg-navy-950/85 px-3 py-1.5 text-xs font-bold text-cyan-300 shadow-lg backdrop-blur-md transition hover:bg-navy-900';
            } else {
                if (icon) icon.className = 'inline-block transition-transform duration-500';
                if (btn) btn.className = 'flex items-center gap-1.5 rounded-xl border border-white/20 bg-navy-950/50 px-3 py-1.5 text-xs font-bold text-slate-400 shadow-lg backdrop-blur-md transition hover:bg-navy-900 hover:text-white';
            }
        };

        window.resetDetailGlobeView = function() {
            if (!detailGlobeInstance) return;
            if (isValidCoord(currentPos[0], currentPos[1])) {
                detailGlobeInstance.pointOfView({ lat: currentPos[0], lng: currentPos[1], altitude: 1.6 }, 1000);
            } else if (isValidCoord(originPos[0], originPos[1]) && isValidCoord(destPos[0], destPos[1])) {
                const mid = getSphericalMidpoint(originPos[0], originPos[1], destPos[0], destPos[1]);
                detailGlobeInstance.pointOfView({ lat: mid.lat, lng: mid.lng, altitude: 1.85 }, 1000);
            }
        };

        function updateDetailGlobeData(mode) {
            if (!detailGlobeInstance) return;

            const isAir = mode === 'AIR';
            const isRoad = mode === 'ROAD';

            const solidTrackColor = isAir
                ? 'rgba(56, 189, 248, 0.45)'
                : (isRoad ? 'rgba(52, 211, 153, 0.45)' : 'rgba(45, 212, 191, 0.48)');

            const pulseTrackColor = isAir
                ? ['#e0f2fe', '#0284c7']
                : (isRoad ? ['#d1fae5', '#059669'] : ['#ccfbf1', '#0f766e']);

            // 1. Build Multi-Leg Route from Telemetry Waypoints (Following true sea lanes around continents)
            let waypoints = [];
            if (telemetryData && telemetryData.route) {
                if (Array.isArray(telemetryData.route.traversed_points)) {
                    telemetryData.route.traversed_points.forEach(pt => {
                        if (isValidCoord(pt[0], pt[1])) waypoints.push([parseFloat(pt[0]), parseFloat(pt[1])]);
                    });
                }
                if (Array.isArray(telemetryData.route.remaining_points)) {
                    telemetryData.route.remaining_points.forEach(pt => {
                        if (isValidCoord(pt[0], pt[1])) {
                            const last = waypoints[waypoints.length - 1];
                            if (!last || Math.abs(last[0] - pt[0]) > 0.001 || Math.abs(last[1] - pt[1]) > 0.001) {
                                waypoints.push([parseFloat(pt[0]), parseFloat(pt[1])]);
                            }
                        }
                    });
                }
            }

            // Fallback to origin and destination if waypoints are not provided
            if (waypoints.length < 2) {
                waypoints = [];
                if (isValidCoord(originPos[0], originPos[1])) waypoints.push(originPos);
                if (isValidCoord(destPos[0], destPos[1])) waypoints.push(destPos);
            }

            // Generate Great-Circle Arcs (Solid Continuous Base + Animated Energy Beam)
            const arcs = [];
            for (let i = 0; i < waypoints.length - 1; i++) {
                const s = waypoints[i];
                const e = waypoints[i + 1];
                if (haversineDistanceRad(s[0], s[1], e[0], e[1]) > 0.001) {
                    const safeAlt = calculateSafeArcAltitude(s[0], s[1], e[0], e[1], mode);

                    // Track 1: Solid, unbroken guide line
                    arcs.push({
                        startLat: s[0],
                        startLng: s[1],
                        endLat: e[0],
                        endLng: e[1],
                        color: solidTrackColor,
                        altitude: safeAlt,
                        stroke: isAir ? 1.8 : 1.5,
                        dashLength: 1.0,
                        dashGap: 0,
                        dashAnimateTime: 0
                    });

                    // Track 2: Animated luminous pulse riding on the line
                    arcs.push({
                        startLat: s[0],
                        startLng: s[1],
                        endLat: e[0],
                        endLng: e[1],
                        color: pulseTrackColor,
                        altitude: safeAlt,
                        stroke: isAir ? 2.6 : 2.2,
                        dashLength: 0.35,
                        dashGap: 0.65,
                        dashAnimateTime: 2200
                    });
                }
            }

            detailGlobeInstance
                .arcsData(arcs)
                .arcStartLat(d => d.startLat)
                .arcStartLng(d => d.startLng)
                .arcStartAltitude(0)
                .arcEndLat(d => d.endLat)
                .arcEndLng(d => d.endLng)
                .arcEndAltitude(0)
                .arcColor(d => d.color)
                .arcAltitude(d => d.altitude)
                .arcStroke(d => d.stroke)
                .arcDashLength(d => d.dashLength)
                .arcDashGap(d => d.dashGap)
                .arcDashAnimateTime(d => d.dashAnimateTime)
                .arcLabel(() => `
                    <div style="background: rgba(7, 26, 45, 0.95); border: 1px solid rgba(56, 189, 248, 0.4); padding: 10px 14px; border-radius: 12px; color: #fff; font-family: 'DM Sans', sans-serif; box-shadow: 0 10px 25px rgba(0,0,0,0.5);">
                        <div style="font-size: 11px; font-weight: 800; color: #38bdf8; text-transform: uppercase;">{{ $shipment->shipment_number }}</div>
                        <div style="display:flex;align-items:center;gap:5px;font-size: 13px; font-weight: 700; margin-top: 2px;">${window.ctSvgIcon('map-pin', 'h-3.5 w-3.5 text-cyan-400')} <span>{{ $shipment->origin?->city ?? 'Origin' }} ➔ {{ $shipment->destination?->city ?? 'Destination' }}</span></div>
                        <div style="display:flex;align-items:center;gap:5px;font-size: 11px; color: #2dd4bf; margin-top: 4px;">${window.ctSvgIcon(isAir ? 'plane' : (isRoad ? 'truck' : 'ship'), 'h-3.5 w-3.5')} <span>{{ $shipment->vehicle_identifier ?? $shipment->vessel_name }}</span></div>
                    </div>
                `);

            // 2. 3D Surface Beacon Dots on Globe Geometry
            const surfaceDots = [];
            waypoints.forEach(wp => {
                surfaceDots.push({
                    lat: wp[0],
                    lng: wp[1],
                    color: isAir ? '#38bdf8' : (isRoad ? '#34d399' : '#00a884'),
                    radius: 0.35
                });
            });

            detailGlobeInstance
                .pointsData(surfaceDots)
                .pointLat('lat')
                .pointLng('lng')
                .pointAltitude(0.002)
                .pointColor('color')
                .pointRadius('radius')
                .pointResolution(24);

            // 3. Sonar Rings at Origin, Waypoints, and Destination
            const rings = [];
            const hasValidOrigin = isValidCoord(originPos[0], originPos[1]);
            const hasValidDest = isValidCoord(destPos[0], destPos[1]);
            const hasValidCurrent = isValidCoord(currentPos[0], currentPos[1]);

            if (hasValidOrigin) {
                rings.push({ lat: originPos[0], lng: originPos[1], maxR: 4.5, propSpeed: 2, repeatPeriod: 1200, color: '#10b981' });
            }
            if (hasValidDest) {
                rings.push({ lat: destPos[0], lng: destPos[1], maxR: 3.5, propSpeed: 1.5, repeatPeriod: 1500, color: '#00a884' });
            }
            if (hasValidCurrent && (!hasValidDest || Math.abs(currentPos[0] - destPos[0]) > 0.05 || Math.abs(currentPos[1] - destPos[1]) > 0.05)) {
                rings.push({ lat: currentPos[0], lng: currentPos[1], maxR: 2.8, propSpeed: 1.8, repeatPeriod: 1400, color: '#38bdf8' });
            }

            detailGlobeInstance
                .ringsData(rings)
                .ringAltitude(0.001)
                .ringColor(d => d.color)
                .ringMaxRadius(d => d.maxR)
                .ringPropagationSpeed(d => d.propSpeed)
                .ringRepeatPeriod(d => d.repeatPeriod);

            // 4. HTML Surface Markers (Origin, Destination & Live Directional Vehicle)
            const vehicleIcon = window.ctSvgIcon(isAir ? 'plane' : (isRoad ? 'truck' : 'ship'), 'h-3.5 w-3.5');
            const markers = [];

            // Detect if vehicle is very close to destination (< 15km / 0.15 deg) to prevent label overlap
            const isNearDestination = hasValidCurrent && hasValidDest &&
                Math.hypot(currentPos[0] - destPos[0], currentPos[1] - destPos[1]) < 0.25;

            if (hasValidOrigin) {
                markers.push({
                    lat: originPos[0],
                    lng: originPos[1],
                    type: 'origin',
                    name: 'Origin: {{ $shipment->origin?->name ?? 'Tanjung Priok' }}'
                });
            }

            if (hasValidDest) {
                markers.push({
                    lat: destPos[0],
                    lng: destPos[1],
                    type: 'destination',
                    isNearVehicle: isNearDestination,
                    name: 'Destination: ' + destinationFullLabel
                });
            }

            if (hasValidCurrent) {
                const courseHeading = telemetryData && telemetryData.vessel && telemetryData.vessel.course_heading
                    ? Number(telemetryData.vessel.course_heading)
                    : 45;

                markers.push({
                    lat: currentPos[0],
                    lng: currentPos[1],
                    type: 'vehicle',
                    name: '{{ $shipment->shipment_number }}',
                    vesselName: telemetryData && telemetryData.vessel ? telemetryData.vessel.name : '{{ $shipment->vehicle_identifier ?? $shipment->vessel_name }}',
                    icon: vehicleIcon,
                    heading: courseHeading,
                    isNearDestination: isNearDestination
                });
            }

            detailGlobeInstance
                .htmlElementsData(markers)
                .htmlLat(d => d.lat)
                .htmlLng(d => d.lng)
                .htmlAltitude(0)
                .htmlTransitionDuration(0)
                .htmlElement(d => {
                    const el = document.createElement('div');
                    el.style.pointerEvents = 'auto';
                    el.style.cursor = 'pointer';

                    if (d.type === 'vehicle') {
                        const bg = isAir ? 'rgba(2, 132, 199, 0.95)' : (isRoad ? 'rgba(5, 150, 105, 0.95)' : 'rgba(0, 168, 132, 0.95)');
                        const border = isAir ? '#7dd3fc' : (isRoad ? '#6ee7b7' : '#5eead4');
                        const rot = isAir ? (d.heading - 45) : d.heading;
                        // If near destination, offset slightly to the right
                        const xOffset = d.isNearDestination ? '15%' : '-50%';

                        el.innerHTML = `
                            <div style="cursor: pointer; text-align: center; transform: translate(${xOffset}, -100%);">
                                <div style="display: inline-flex; align-items: center; gap: 5px; background: ${bg}; border: 1.5px solid ${border}; padding: 3px 9px; border-radius: 20px; color: #fff; font-size: 11px; font-weight: 800; box-shadow: 0 6px 20px rgba(0,0,0,0.5), 0 0 10px ${border}; backdrop-filter: blur(4px); white-space: nowrap;">
                                    <span style="display: inline-block; transform: rotate(${rot}deg); font-size: 14px;">${d.icon}</span>
                                    <span style="font-family: monospace;">${d.name} · ${safeText(d.vesselName)}</span>
                                </div>
                                <div style="display: flex; flex-direction: column; align-items: center; margin-top: 1px;">
                                    <div style="width: 1.5px; height: 5px; background: ${border};"></div>
                                    <div style="width: 5px; height: 5px; background: #fff; border: 1.5px solid ${border}; border-radius: 50%; box-shadow: 0 0 6px ${border};"></div>
                                </div>
                            </div>
                        `;
                    } else if (d.type === 'origin') {
                        el.innerHTML = `
                            <div style="cursor: default; text-align: center; transform: translate(-50%, -100%);">
                                <div style="display: inline-flex; align-items: center; gap: 4px; background: rgba(6, 78, 59, 0.95); border: 1.5px solid #10b981; padding: 2px 8px; border-radius: 16px; color: #6ee7b7; font-size: 10px; font-weight: 800; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.4);">
                                    ${window.ctSvgIcon('factory', 'h-3 w-3')}
                                    <span>ORIGIN</span>
                                </div>
                                <div style="display: flex; flex-direction: column; align-items: center; margin-top: 1px;">
                                    <div style="width: 1.5px; height: 5px; background: #10b981;"></div>
                                    <div style="width: 5px; height: 5px; background: #fff; border: 1.5px solid #10b981; border-radius: 50%; box-shadow: 0 0 6px #10b981;"></div>
                                </div>
                            </div>
                        `;
                    } else {
                        // If near vehicle, offset slightly to the left so labels don't collide
                        const xOffset = d.isNearVehicle ? '-115%' : '-50%';
                        el.innerHTML = `
                            <div style="cursor: default; text-align: center; transform: translate(${xOffset}, -100%);">
                                <div style="display: inline-flex; align-items: center; gap: 4px; background: rgba(15, 23, 42, 0.95); border: 1.5px solid #38bdf8; padding: 2px 8px; border-radius: 16px; color: #7dd3fc; font-size: 10px; font-weight: 800; box-shadow: 0 4px 12px rgba(56, 189, 248, 0.4);">
                                    ${window.ctSvgIcon('map-pin', 'h-3 w-3')}
                                    <span>DEST</span>
                                </div>
                                <div style="display: flex; flex-direction: column; align-items: center; margin-top: 1px;">
                                    <div style="width: 1.5px; height: 5px; background: #38bdf8;"></div>
                                    <div style="width: 5px; height: 5px; background: #fff; border: 1.5px solid #38bdf8; border-radius: 50%; box-shadow: 0 0 6px #38bdf8;"></div>
                                </div>
                            </div>
                        `;
                    }
                    return el;
                });
        }
    </script>
@endpush
