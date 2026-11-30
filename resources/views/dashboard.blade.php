@extends('layouts.app')

@section('title', __('messages.page_titles.dashboard'))
@section('page-title', __('messages.nav.dashboard'))

@push('head')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
    <script src="{{ asset('vendor/globe/globe.gl.min.js') }}"></script>
    <script>
        if (typeof Globe === 'undefined') {
            document.write('<script src="https://unpkg.com/globe.gl@2.46.2/dist/globe.gl.min.js"><\/script>');
        }
    </script>
    <style>
        .scene-container canvas {
            outline: none;
        }
        .globe-vehicle-marker {
            pointer-events: auto;
            user-select: none;
            transition: transform 0.2s cubic-bezier(0.34, 1.56, 0.64, 1);
        }
        .globe-origin-marker {
            pointer-events: auto;
            user-select: none;
        }
        @keyframes vesselRadarPulse {
            0% { transform: scale(0.8); opacity: 0.7; }
            70% { transform: scale(1.3); opacity: 0.15; }
            100% { transform: scale(1.45); opacity: 0; }
        }
        .vessel-pulse {
            position: absolute;
            width: 32px;
            height: 32px;
            left: 0px;
            top: 0px;
            border-radius: 50%;
            background: rgba(6, 182, 212, 0.35);
            animation: vesselRadarPulse 2.4s ease-out infinite;
            pointer-events: none;
            z-index: -1;
        }

        /* Plane Radar Pulse */
        @keyframes planeRadarPulse {
            0% { transform: scale(0.8); opacity: 0.7; }
            70% { transform: scale(1.3); opacity: 0.15; }
            100% { transform: scale(1.45); opacity: 0; }
        }
        .plane-pulse {
            position: absolute;
            width: 32px;
            height: 32px;
            left: 0px;
            top: 0px;
            border-radius: 50%;
            background: rgba(2, 132, 199, 0.35);
            animation: planeRadarPulse 2.4s ease-out infinite;
            pointer-events: none;
            z-index: -1;
        }

        /* Truck Radar Pulse */
        @keyframes truckRadarPulse {
            0% { transform: scale(0.8); opacity: 0.7; }
            70% { transform: scale(1.3); opacity: 0.15; }
            100% { transform: scale(1.45); opacity: 0; }
        }
        .truck-pulse {
            position: absolute;
            width: 32px;
            height: 32px;
            left: 0px;
            top: 0px;
            border-radius: 50%;
            background: rgba(5, 150, 105, 0.35);
            animation: truckRadarPulse 2.4s ease-out infinite;
            pointer-events: none;
            z-index: -1;
        }
        .leaflet-popup-content-wrapper.dash-vessel-popup {
            background: transparent !important;
            box-shadow: none !important;
            padding: 0 !important;
            border-radius: 0 !important;
        }
        .leaflet-popup-content.dash-vessel-content {
            margin: 0 !important;
            line-height: normal !important;
        }
        .leaflet-popup-tip-container.dash-vessel-tip {
            display: none !important;
        }
        .custom-dash-callout {
            background: #ffffff;
            border-radius: 16px;
            padding: 9px 15px 10px 15px;
            box-shadow: 0 12px 28px -4px rgba(15, 23, 42, 0.18);
            border: 1px solid rgba(226, 232, 240, 0.9);
            position: relative;
            white-space: nowrap;
            text-align: left;
            font-family: 'DM Sans', sans-serif;
            transform: translateY(-8px);
        }
        .custom-dash-callout .callout-sub {
            font-size: 11px;
            font-weight: 500;
            color: #64748b;
            margin-bottom: 2px;
        }
        .custom-dash-callout .callout-dest {
            font-size: 13px;
            font-weight: 700;
            color: #00a884;
        }
        .custom-dash-callout .callout-arrow {
            position: absolute;
            bottom: -8px;
            left: 50%;
            transform: translateX(-50%);
            width: 0;
            height: 0;
            border-left: 8px solid transparent;
            border-right: 8px solid transparent;
            border-top: 8px solid #ffffff;
        }
    </style>
@endpush

@section('content')
<div class="space-y-5 p-5 md:p-8">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h2 class="text-2xl font-bold text-slate-900">{{ __('messages.dashboard.overview_title') }}</h2>
            <p class="mt-1 text-sm text-slate-500">{{ __('messages.dashboard.overview_subtitle') }}</p>
        </div>
        <a href="{{ route('shipments.index') }}" class="rounded-lg bg-ocean-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-ocean-700">{{ __('messages.dashboard.view_shipments') }}</a>
    </div>

    <section class="grid grid-cols-2 gap-3 xl:grid-cols-5">
        @foreach([
            [__('messages.dashboard.stats.total_shipments'), $dashboard['total_shipments'], '◇', 'bg-cyan-100 text-cyan-700'],
            [__('messages.dashboard.stats.in_transit'), $dashboard['in_transit'], '⇢', 'bg-sky-100 text-sky-700'],
            [__('messages.dashboard.stats.delivered'), $dashboard['delivered'], '✓', 'bg-emerald-100 text-emerald-700'],
            [__('messages.dashboard.stats.delayed'), $dashboard['delayed'], '◷', 'bg-amber-100 text-amber-700'],
            [__('messages.dashboard.stats.open_exceptions'), $dashboard['open_exceptions'], '△', 'bg-rose-100 text-rose-700']
        ] as [$label, $value, $icon, $color])
            <article class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm md:p-5">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-medium text-slate-500 md:text-sm">{{ $label }}</p>
                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full {{ $color }}">{{ $icon }}</span>
                </div>
                <p class="mt-3 text-2xl font-bold text-slate-900 md:text-3xl">{{ number_format($value) }}</p>
            </article>
        @endforeach
    </section>

    <section class="grid gap-5 xl:grid-cols-12">
        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm xl:col-span-5">
            <div class="mb-4">
                <h3 class="font-bold text-slate-900">{{ __('messages.dashboard.charts.shipments_by_status') }}</h3>
                <p class="text-xs text-slate-500">{{ __('messages.dashboard.charts.shipments_by_status_sub') }}</p>
            </div>
            <div class="h-64"><canvas id="statusChart"></canvas></div>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm xl:col-span-4">
            <div class="mb-4">
                <h3 class="font-bold text-slate-900">{{ __('messages.dashboard.charts.carrier_distribution') }}</h3>
                <p class="text-xs text-slate-500">{{ __('messages.dashboard.charts.carrier_distribution_sub') }}</p>
            </div>
            <div class="h-64"><canvas id="carrierChart"></canvas></div>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm xl:col-span-3">
            <div class="mb-4">
                <h3 class="font-bold text-slate-900">{{ __('messages.dashboard.performance.title') }}</h3>
                <p class="text-xs text-slate-500">{{ __('messages.dashboard.performance.sub') }}</p>
            </div>
            <div class="space-y-6 pt-2">
                <div>
                    <div class="mb-2 flex justify-between text-sm"><span class="text-slate-600">{{ __('messages.dashboard.performance.on_time_rate') }}</span><strong>{{ $dashboard['on_time_rate'] }}%</strong></div>
                    <div class="h-2 rounded-full bg-slate-100"><div class="h-2 rounded-full bg-emerald-500" style="width: {{ min($dashboard['on_time_rate'], 100) }}%"></div></div>
                </div>
                <div>
                    <div class="mb-2 flex justify-between text-sm"><span class="text-slate-600">{{ __('messages.dashboard.performance.exception_rate') }}</span><strong>{{ $dashboard['exception_rate'] }}%</strong></div>
                    <div class="h-2 rounded-full bg-slate-100"><div class="h-2 rounded-full bg-rose-500" style="width: {{ min($dashboard['exception_rate'], 100) }}%"></div></div>
                </div>
                <div class="rounded-lg bg-slate-50 p-3">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('messages.dashboard.performance.open_issues') }}</p>
                    <p class="mt-1 text-2xl font-bold text-rose-600">{{ $dashboard['open_exceptions'] }}</p>
                    <a href="{{ route('exceptions.index') }}" class="mt-2 inline-block text-xs font-semibold text-ocean-700 hover:underline">{{ __('messages.dashboard.performance.review_exceptions') }}</a>
                </div>
            </div>
        </article>
    </section>

    <section class="grid gap-5 xl:grid-cols-12">
        <article class="relative rounded-xl border border-slate-200 bg-white p-5 shadow-sm xl:col-span-8">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="font-bold text-slate-900">{{ __('messages.dashboard.map.title') }}</h3>
                    <p class="text-xs text-slate-500">{{ __('messages.dashboard.map.sub') }}</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <!-- 2D vs 3D Globe Toggle Switcher -->
                    <div class="inline-flex items-center rounded-xl border border-slate-200 bg-slate-100 p-1 text-xs shadow-inner">
                        <button type="button" id="btnDashMap2D" onclick="switchDashboardView('2D')"
                                title="{{ __('messages.dashboard.map.view_2d_title') }}"
                                class="map-view-btn flex items-center gap-1.5 rounded-lg px-3 py-1 font-bold bg-white text-navy-950 shadow-xs transition">
                            <span>{{ __('messages.dashboard.map.view_2d') }}</span>
                        </button>
                        <button type="button" id="btnDashMap3D" onclick="switchDashboardView('3D')"
                                title="{{ __('messages.dashboard.map.view_3d_title') }}"
                                class="map-view-btn flex items-center gap-1.5 rounded-lg px-3 py-1 font-semibold text-slate-600 hover:text-slate-900 transition">
                            <span>{{ __('messages.dashboard.map.view_3d') }}</span>
                            <span class="rounded bg-teal-500/20 px-1.5 py-0.5 text-[9px] font-black text-teal-700 uppercase">3D</span>
                        </button>
                    </div>

                    <!-- Filter Moda Bar -->
                    <div class="flex items-center gap-1 rounded-xl border border-slate-200 bg-slate-50 p-1 text-xs">
                        <button type="button" onclick="filterDashboardModa('ALL')" id="dashModa-ALL"
                                class="dash-moda-btn rounded-lg px-2.5 py-1 font-bold bg-white text-navy-900 shadow-xs">
                            {{ __('messages.dashboard.map.filter_all') }}
                        </button>
                        <button type="button" onclick="filterDashboardModa('SEA')" id="dashModa-SEA"
                                class="dash-moda-btn rounded-lg px-2.5 py-1 font-medium text-slate-600 hover:text-slate-900">
                            {{ __('messages.dashboard.map.filter_sea') }}
                        </button>
                        <button type="button" onclick="filterDashboardModa('AIR')" id="dashModa-AIR"
                            class="dash-moda-btn rounded-lg px-2.5 py-1 font-medium text-slate-600 hover:text-slate-900">
                            {{ __('messages.dashboard.map.filter_air') }}
                        </button>
                        <button type="button" onclick="filterDashboardModa('ROAD')" id="dashModa-ROAD"
                            class="dash-moda-btn rounded-lg px-2.5 py-1 font-medium text-slate-600 hover:text-slate-900">
                            {{ __('messages.dashboard.map.filter_road') }}
                        </button>
                    </div>

                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                        Live
                    </span>
                </div>
            </div>
            <div class="relative">
                <!-- 2D Leaflet Flat Map -->
                <div id="shipmentMap" class="h-96 md:h-[440px] overflow-hidden rounded-xl border border-slate-200"></div>

                <!-- 3D Globe Container (Globe.gl) -->
                <div id="globe3dContainer" class="hidden h-96 md:h-[440px] w-full overflow-hidden rounded-xl border border-slate-800 bg-[#040d1a] relative">
                    <!-- Dedicated WebGL Canvas Mount (Globe.gl renders strictly inside here) -->
                    <div id="globeCanvasMount" class="absolute inset-0 w-full h-full z-0"></div>

                    <!-- Globe Controls in Top-Right (z-30 ensures permanently visible & clickable above 3D canvas) -->
                    <div class="pointer-events-auto absolute top-3 right-3 z-30 flex items-center gap-2">
                        <button type="button" id="btnGlobeAutoRotate" onclick="toggleGlobeAutoRotate()"
                                title="{{ __('messages.dashboard.map.auto_rotate') }}"
                                class="flex items-center gap-1.5 rounded-xl border border-white/20 bg-navy-950/90 px-3 py-1.5 text-xs font-bold text-cyan-300 shadow-xl backdrop-blur-md transition hover:bg-navy-900 cursor-pointer">
                            <span id="globeAutoRotateIcon" class="inline-block transition-transform duration-500 animate-spin">🔄</span>
                            <span id="globeAutoRotateText">{{ __('messages.dashboard.map.auto_rotate') }}</span>
                        </button>
                        <button type="button" id="btnGlobeResetView" onclick="resetGlobeView()"
                                title="{{ __('messages.dashboard.map.reset_view') }}"
                                class="flex items-center gap-1.5 rounded-xl border border-white/20 bg-navy-950/90 px-3 py-1.5 text-xs font-bold text-slate-200 shadow-xl backdrop-blur-md transition hover:bg-navy-900 hover:text-white cursor-pointer">
                            <span>🎯</span>
                            <span>{{ __('messages.dashboard.map.reset_view') }}</span>
                        </button>
                    </div>

                    <!-- Globe Legend in Bottom-Left -->
                    <div class="pointer-events-none absolute bottom-3 left-3 z-30 flex flex-wrap items-center gap-2 rounded-xl border border-white/10 bg-navy-950/85 px-3 py-1.5 text-xs text-slate-300 shadow-xl backdrop-blur-md">
                        <span class="flex items-center gap-1 font-bold text-teal-300">
                            <span class="h-2 w-2 rounded-full bg-teal-400 animate-ping"></span>
                            <span>Mayora Hub (ID)</span>
                        </span>
                        <span class="text-white/20">|</span>
                        <span class="flex items-center gap-1.5 text-[11px]">
                            <span class="inline-flex items-center gap-0.5"><span class="h-2 w-2.5 rounded-xs bg-[#00a884]"></span> 🚢</span>
                            <span class="inline-flex items-center gap-0.5"><span class="h-2 w-2.5 rounded-xs bg-[#0284c7]"></span> ✈️</span>
                            <span class="inline-flex items-center gap-0.5"><span class="h-2 w-2.5 rounded-xs bg-[#059669]"></span> 🚛</span>
                        </span>
                        <span class="text-white/20 hidden md:inline">|</span>
                        <span class="text-[11px] text-slate-400 hidden md:inline">{{ __('messages.dashboard.map.globe_hint') }}</span>
                    </div>

                    <!-- Floating Interactive Shipment Card on 3D Globe -->
                    <div id="globeShipmentCard" class="hidden pointer-events-auto absolute top-3 left-3 z-50 max-w-[280px] sm:max-w-[320px] rounded-2xl border border-cyan-400/40 bg-navy-950/95 p-4 text-white shadow-2xl backdrop-blur-md transition-all">
                        <div class="flex items-start justify-between gap-3 border-b border-white/10 pb-2">
                            <div class="flex items-center gap-2 min-w-0">
                                <span id="globeCardModeIcon" class="text-lg shrink-0">🚢</span>
                                <div class="min-w-0 truncate">
                                    <span id="globeCardCarrier" class="rounded bg-white/10 px-2 py-0.5 text-[10px] font-bold text-cyan-300 font-mono">CARRIER</span>
                                    <h4 id="globeCardShipmentNo" class="text-sm font-black text-white truncate">CT-SHIPMENT</h4>
                                </div>
                            </div>
                            <button type="button" onclick="closeGlobeShipmentCard()" class="rounded-lg p-1 text-slate-400 hover:bg-white/10 hover:text-white cursor-pointer shrink-0">✕</button>
                        </div>
                        <div class="mt-2.5 space-y-1.5 text-xs text-slate-300">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-slate-400 shrink-0">{{ __('messages.dashboard.map.origin') }}:</span>
                                <span id="globeCardOrigin" class="font-bold text-white text-right truncate">Jakarta (ID)</span>
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-slate-400 shrink-0">{{ __('messages.dashboard.map.destination') }}:</span>
                                <span id="globeCardDestination" class="font-bold text-cyan-300 text-right truncate">Rotterdam (NL)</span>
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-slate-400 shrink-0">{{ __('messages.dashboard.map.status') }}:</span>
                                <span id="globeCardStatus" class="rounded-full px-2 py-0.5 text-[10px] font-bold bg-cyan-500/20 text-cyan-300">IN_TRANSIT</span>
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-slate-400 shrink-0">{{ __('messages.dashboard.map.carrier') }}:</span>
                                <span id="globeCardVehicle" class="font-medium text-slate-200 text-right truncate">MV Kopiko Express</span>
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-slate-400 shrink-0">ETA:</span>
                                <span id="globeCardEta" class="font-medium text-slate-200 text-right">—</span>
                            </div>
                        </div>

                        <!-- Live Shipment Progress Indicator -->
                        <div class="mt-2.5 pt-2 border-t border-white/10">
                            <div class="flex items-center justify-between text-[11px] mb-1">
                                <span class="text-slate-400">Progres Pengiriman</span>
                                <span id="globeCardProgressText" class="font-bold text-teal-300">0%</span>
                            </div>
                            <div class="h-1.5 w-full rounded-full bg-white/10 overflow-hidden">
                                <div id="globeCardProgressBar" class="h-full bg-gradient-to-r from-teal-400 to-cyan-400 rounded-full transition-all duration-500" style="width: 0%;"></div>
                            </div>
                        </div>

                        <div class="mt-3 pt-2.5 border-t border-white/10 flex justify-end">
                            <a id="globeCardTrackLink" href="#" class="inline-flex items-center gap-1.5 rounded-xl bg-gradient-to-r from-teal-500 to-cyan-500 px-3 py-1.5 text-xs font-bold text-navy-950 shadow-md hover:from-teal-400 hover:to-cyan-400 transition">
                                <span>{{ __('messages.shipments_page.btn_track') }}</span>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Re-center button for 2D Leaflet -->
                <button id="btnRecenterDash" type="button" title="{{ __('messages.dashboard.map.recenter') }}"
                        class="absolute bottom-4 right-4 z-[900] flex h-10 w-10 items-center justify-center rounded-full bg-white text-slate-700 shadow-xl ring-1 ring-slate-200 transition hover:bg-slate-50 hover:scale-105 active:scale-95">
                    <svg class="h-5 w-5 text-slate-800" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <circle cx="12" cy="12" r="7" stroke="currentColor"/>
                        <circle cx="12" cy="12" r="3" fill="currentColor"/>
                        <line x1="12" y1="2" x2="12" y2="5" stroke="currentColor" stroke-linecap="round"/>
                        <line x1="12" y1="19" x2="12" y2="22" stroke="currentColor" stroke-linecap="round"/>
                        <line x1="2" y1="12" x2="5" y2="12" stroke="currentColor" stroke-linecap="round"/>
                        <line x1="19" y1="12" x2="22" y2="12" stroke="currentColor" stroke-linecap="round"/>
                    </svg>
                </button>
            </div>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm xl:col-span-4">
            <div class="mb-4">
                <h3 class="font-bold text-slate-900">{{ __('messages.dashboard.operations_context.title') }}</h3>
                <p class="text-xs text-slate-500">{{ __('messages.dashboard.operations_context.sub') }}</p>
            </div>
            <div class="border-b border-slate-100 pb-4">
                <div class="flex items-center justify-between">
                    <p class="text-sm font-semibold">{{ __('messages.dashboard.operations_context.port_weather') }}</p>
                    <span class="text-xs text-slate-400">{{ __('messages.dashboard.operations_context.weather_context') }}</span>
                </div>
                @if(!empty($weather['current']))
                    <div class="mt-3 grid grid-cols-2 gap-3 text-sm">
                        <div class="rounded-lg bg-slate-50 p-3"><span class="block text-xs text-slate-500">{{ __('messages.dashboard.operations_context.temperature') }}</span><strong>{{ $weather['current']['temperature_2m'] ?? 'N/A' }} °C</strong></div>
                        <div class="rounded-lg bg-slate-50 p-3"><span class="block text-xs text-slate-500">{{ __('messages.dashboard.operations_context.wind_speed') }}</span><strong>{{ $weather['current']['wind_speed_10m'] ?? 'N/A' }} km/h</strong></div>
                    </div>
                @else
                    <p class="mt-3 text-sm text-slate-500">{{ __('messages.dashboard.operations_context.weather_unavailable') }}</p>
                @endif
                <p class="mt-2 text-xs text-slate-400">{{ __('messages.dashboard.operations_context.weather_disclaimer') }}</p>
            </div>
            <div class="pt-4">
                <p class="text-sm font-semibold">{{ __('messages.dashboard.operations_context.shipping_news') }}</p>
                <div class="mt-2 space-y-3">
                    @forelse(($news ?? []) as $item)
                        <a href="{{ $item['url'] ?? '#' }}" target="_blank" rel="noopener noreferrer" class="block rounded-lg bg-slate-50 p-3 hover:bg-cyan-50">
                            <span class="line-clamp-2 text-sm font-medium text-slate-800">{{ $item['title'] ?? 'Shipping industry update' }}</span>
                            <span class="mt-1 block text-xs text-slate-500">{{ $item['source']['name'] ?? 'Industry source' }}</span>
                        </a>
                    @empty
                        <p class="text-sm text-slate-500">{{ __('messages.dashboard.operations_context.news_empty') }}</p>
                    @endforelse
                </div>
            </div>
        </article>
    </section>

    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
            <div>
                <h3 class="font-bold text-slate-900">{{ __('messages.dashboard.recent_shipments.title') }}</h3>
                <p class="text-xs text-slate-500">{{ __('messages.dashboard.recent_shipments.sub') }}</p>
            </div>
            <a href="{{ route('shipments.index') }}" class="text-sm font-semibold text-ocean-700 hover:underline">{{ __('messages.dashboard.view_shipments') }}</a>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3">{{ __('messages.dashboard.recent_shipments.th_shipment') }}</th>
                        <th class="px-5 py-3">{{ __('messages.dashboard.recent_shipments.th_customer') }}</th>
                        <th class="px-5 py-3">{{ __('messages.dashboard.recent_shipments.th_carrier') }}</th>
                        <th class="px-5 py-3">{{ __('messages.dashboard.recent_shipments.th_origin') }}</th>
                        <th class="px-5 py-3">{{ __('messages.dashboard.recent_shipments.th_destination') }}</th>
                        <th class="px-5 py-3">{{ __('messages.dashboard.recent_shipments.th_eta') }}</th>
                        <th class="px-5 py-3">{{ __('messages.dashboard.recent_shipments.th_status') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($shipments as $shipment)
                        <tr class="hover:bg-slate-50 transition-colors cursor-pointer shipment-table-row" data-shipment-id="{{ $shipment->id }}">
                            <td class="whitespace-nowrap px-5 py-3 font-semibold"><a class="text-ocean-700 hover:underline" href="{{ route('tracking.show', $shipment) }}">{{ $shipment->shipment_number }}</a></td>
                            <td class="whitespace-nowrap px-5 py-3">{{ $shipment->customer?->company_name ?? $shipment->customer?->name ?? '—' }}</td>
                            <td class="whitespace-nowrap px-5 py-3">{{ $shipment->carrier?->name ?? '—' }}</td>
                            <td class="whitespace-nowrap px-5 py-3">{{ $shipment->origin?->city ?? $shipment->origin?->name ?? '—' }}</td>
                            <td class="whitespace-nowrap px-5 py-3">{{ $shipment->destination?->city ?? $shipment->destination?->name ?? '—' }}</td>
                            <td class="whitespace-nowrap px-5 py-3">{{ $shipment->estimated_arrival_at?->format('M d, Y') ?? '—' }}</td>
                            <td class="whitespace-nowrap px-5 py-3"><span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $shipment->status === 'DELIVERED' ? 'bg-emerald-100 text-emerald-700' : ($shipment->delay_status !== 'ON_TIME' ? 'bg-rose-100 text-rose-700' : 'bg-cyan-100 text-cyan-800') }}">{{ __('messages.statuses.' . $shipment->status) ?? str_replace('_', ' ', $shipment->status) }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-10 text-center text-slate-500">{{ __('messages.dashboard.recent_shipments.no_data') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <script>
        const statusData = @json($statusBreakdown);
        const carrierData = @json($carrierBreakdown);
        const routePoints = @json($routePoints);
        const statusTranslations = @json(__('messages.statuses'));
        const transportCallouts = @json(__('messages.transport_modes.callouts'));
        const palette = ['#1483a1', '#28a879', '#e99538', '#d84c5c', '#8795a7', '#7856a8'];

        new Chart(document.getElementById('statusChart'), {
            type: 'bar',
            data: {
                labels: statusData.map(item => statusTranslations[item.label] || item.label.replaceAll('_', ' ')),
                datasets: [{ data: statusData.map(item => item.value), backgroundColor: palette, borderRadius: 6, maxBarThickness: 48 }]
            },
            options: { maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } }, x: { grid: { display: false } } } }
        });
        new Chart(document.getElementById('carrierChart'), {
            type: 'doughnut',
            data: { labels: carrierData.map(item => item.label), datasets: [{ data: carrierData.map(item => item.value), backgroundColor: palette, borderWidth: 0 }] },
            options: { maintainAspectRatio: false, cutout: '66%', plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } } } }
        });

        const map = L.map('shipmentMap', {
            zoomControl: true,
            minZoom: 2,
            maxZoom: 18,
            worldCopyJump: false,
            maxBounds: [[-82, -135], [84, 290]],
            maxBoundsViscosity: 0.95
        }).setView([10, 85], 2);
        
        // Clean Basemap (Esri World Street Map - No watermark)
        const streetTiles = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}', {
            attribution: 'Tiles &copy; Esri',
            maxZoom: 18
        }).addTo(map);

        const voyagerTiles = L.tileLayer('https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png', {
            attribution: '&copy; CARTO &copy; OpenStreetMap',
            subdomains: 'abcd',
            maxZoom: 19
        });

        const osmTiles = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors',
            maxZoom: 19
        });

        const satelliteTiles = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
            attribution: 'Tiles &copy; Esri',
            maxZoom: 18
        });

        L.control.layers({
            'World Street Map': streetTiles,
            'Voyager (Carto)': voyagerTiles,
            'OpenStreetMap': osmTiles,
            'Satellite Imagery': satelliteTiles
        }, null, { position: 'topleft' }).addTo(map);

        const bounds = [];
        const safeText = value => String(value ?? '').replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char]));

        // Multi-Modal 2D Leaflet Vehicle Marker HTML
        function getDashMarkerHtml(mode, heading = 0, point = {}, isSelected = false) {
            const isAir = mode === 'AIR';
            const isRoad = mode === 'ROAD';
            const isDelivered = !!point.is_delivered || point.status === 'DELIVERED';
            const isPending = !!point.is_pending;
            const isTransit = !isDelivered && !isPending;
            const progress = point.progress_percent !== undefined ? point.progress_percent : 50;

            const bg = isAir ? 'linear-gradient(135deg, #0284c7, #0369a1)' : (isRoad ? 'linear-gradient(135deg, #059669, #047857)' : 'linear-gradient(135deg, #0d9488, #0f766e)');
            const border = isAir ? '#7dd3fc' : (isRoad ? '#6ee7b7' : '#5eead4');
            const glow = isAir ? 'rgba(56, 189, 248, 0.45)' : (isRoad ? 'rgba(52, 211, 153, 0.45)' : 'rgba(45, 212, 191, 0.45)');
            const icon = isAir ? '✈️' : (isRoad ? '🚛' : '🚢');
            const iconRot = isAir ? (heading - 45) : heading;

            let badgeText = `${progress}%`;
            let badgeBg = 'bg-cyan-50 text-cyan-800 border-cyan-300';
            if (isDelivered) {
                badgeText = '✓ Tiba';
                badgeBg = 'bg-emerald-50 text-emerald-700 border-emerald-300';
            } else if (isPending) {
                badgeText = '🏭 Siap';
                badgeBg = 'bg-slate-50 text-slate-600 border-slate-300';
            }

            const pulseHtml = isTransit ? `<span class="absolute -inset-1 rounded-full animate-ping opacity-30" style="background-color: ${border}"></span>` : '';

            return `
                <div class="relative flex flex-col items-center select-none cursor-pointer transition-transform duration-200 ${isSelected ? 'scale-115 z-50' : 'hover:scale-110 z-20'}">
                    ${pulseHtml}
                    <div class="relative flex items-center justify-center w-7 h-7 rounded-full shadow-md text-white transition-all duration-300"
                         style="background: ${bg}; border: 1.5px solid ${border}; box-shadow: 0 4px 10px ${glow};">
                        <span class="dash-v-icon transform transition-transform duration-100 text-xs leading-none" style="display:inline-block; transform: rotate(${iconRot.toFixed(1)}deg);">${icon}</span>
                    </div>
                    <div class="mt-0.5 whitespace-nowrap rounded-md px-1 py-0.2 text-[9px] font-bold border shadow-xs transition-all ${badgeBg}">
                        ${badgeText}
                    </div>
                </div>
            `;
        }

        // Realistic Logistics Routing Engine (Maritime corridors, High air arcs & Overland road corridors)
        // Implements Traffic Separation Schemes (TSS) so no routes collide, overlap, or cross landmasses
        function getRealisticCorridorWaypoints(point) {
            const sLat = (point.origin_latitude !== null && point.origin_latitude !== undefined) ? parseFloat(point.origin_latitude) : -6.1018;
            const sLng = (point.origin_longitude !== null && point.origin_longitude !== undefined) ? parseFloat(point.origin_longitude) : 106.8837;
            const eLat = parseFloat(point.destination_latitude);
            const eLng = parseFloat(point.destination_longitude);

            if (isNaN(eLat) || isNaN(eLng) || !Number.isFinite(eLat) || !Number.isFinite(eLng)) {
                return [[sLat, sLng], [sLat, sLng]];
            }

            const mode = point.transport_mode || 'SEA';
            const shipNo = String(point.shipment_number || '');

            // ==========================================
            // 1. ROAD (TRUK) - Realistic Land Corridors
            // ==========================================
            if (mode === 'ROAD') {
                if (shipNo.includes('TRK-01') || (eLng > 110 && eLat < -6)) {
                    // Trans-Java Toll Highway: Jayanti/Tangerang -> Jakarta -> Cikampek -> Cirebon -> Semarang -> Surabaya
                    return [
                        [sLat, sLng],
                        [-6.2000, 106.8167],
                        [-6.4100, 107.4500],
                        [-6.7200, 108.5600],
                        [-6.9900, 110.4200],
                        [eLat, eLng]
                    ];
                } else if (shipNo.includes('TRK-02') || (eLng < 102 && eLat > 0)) {
                    // Trans-Sumatra Highway: Jayanti -> Merak -> Ferry Selat Sunda -> Bakauheni -> Lampung -> Palembang -> Jambi -> Pekanbaru -> Medan
                    return [
                        [sLat, sLng],
                        [-5.9320, 105.9960],
                        [-5.8710, 105.7530],
                        [-5.4300, 105.2600],
                        [-2.9900, 104.7600],
                        [-1.6100, 103.6100],
                        [0.5100, 101.4500],
                        [eLat, eLng]
                    ];
                } else {
                    return [[sLat, sLng], [eLat, eLng]];
                }
            }

            // ==========================================
            // 2. AIR (PESAWAT) - High Great-Circle Flight Path
            // ==========================================
            if (mode === 'AIR') {
                if (shipNo.includes('AIR-02') || eLng < 20) {
                    // Intercontinental Flight (Jakarta to Amsterdam Schiphol) via modern airways
                    return [
                        [sLat, sLng],
                        [7.5000, 94.0000],   // Nicobar airway
                        [18.5000, 75.0000],  // India airway
                        [28.0000, 56.0000],  // Persian Gulf airway
                        [37.5000, 38.0000],  // Anatolia airway
                        [45.5000, 20.0000],  // Central Europe airway
                        [eLat, eLng]
                    ];
                }
                return [[sLat, sLng], [eLat, eLng]];
            }

            // ==========================================
            // 3. SEA (KAPAL) - Dedicated Traffic Separation Schemes (TSS)
            // ==========================================
            // Specific Individual Shipment Corridors (Zero Collision, Zero Overlap & Zero Land Cut)

            // CT-MYR-2026-001: Philippines (Puregold DC, Bulacan/Manila)
            // Eastern Palawan Passage & Mindoro Strait
            if (shipNo.includes('2026-001')) {
                return [
                    [sLat, sLng],
                    [-2.2000, 108.3000], // Karimata East Channel
                    [2.0000, 110.2000],  // South China Sea East
                    [7.8000, 116.8000],  // Balabac / Palawan West
                    [12.2000, 119.5000], // Mindoro Strait approach
                    [eLat, eLng]
                ];
            }

            // CT-MYR-2026-004: Philippines (Port of Manila MICT)
            // Natuna West Channel & Spratly Western Lane (parallel to 001 with 2 deg clearance)
            if (shipNo.includes('2026-004')) {
                return [
                    [sLat, sLng],
                    [-1.2000, 106.8000], // Bangka-Belitung Channel
                    [3.8000, 108.2000],  // Natuna West
                    [9.5000, 114.5000],  // Spratly Western Lane
                    [13.8000, 118.5000], // Luzon Outer approach
                    [eLat, eLng]
                ];
            }

            // CT-MYR-2026-007: China (Port of Shanghai, Yangshan)
            // Central South China Sea & Taiwan Strait
            if (shipNo.includes('2026-007')) {
                return [
                    [sLat, sLng],
                    [-0.5000, 107.5000], // Karimata North
                    [5.5000, 108.0000],  // Natuna Sea
                    [15.5000, 113.5000], // Central South China Sea
                    [22.5000, 118.0000], // Taiwan Strait South
                    [27.5000, 121.8000], // East China Sea off Zhejiang
                    [eLat, eLng]
                ];
            }

            // CT-MYR-2026-010: Japan (Port of Yokohama)
            // Java Sea East & Makassar Strait -> Celebes Sea -> Open Pacific (no overlap with China)
            if (shipNo.includes('2026-010')) {
                return [
                    [sLat, sLng],
                    [-3.5000, 116.5000], // Java Sea East
                    [-0.5000, 119.0000], // Makassar Strait
                    [5.0000, 125.5000],  // Celebes Sea / Sangihe
                    [16.0000, 133.5000], // Philippine Sea
                    [27.5000, 137.5000], // Izu Ridge oceanic lane
                    [34.0000, 139.8000], // Sagami Bay approach
                    [eLat, eLng]
                ];
            }

            // CT-MYR-2026-003: USA West Coast (Port of Los Angeles)
            // Continuous Pacific East via Makassar Strait & North Pacific (targetLng = 241.73 in 2D)
            if (shipNo.includes('2026-003')) {
                const targetLng = eLng < 0 ? eLng + 360 : eLng;
                return [
                    [sLat, sLng],
                    [-2.5000, 117.5000], // Makassar Strait Upper
                    [2.5000, 123.5000],  // Celebes Sea
                    [11.0000, 137.0000], // Micronesia open Pacific
                    [23.5000, 158.0000], // Central North Pacific
                    [29.5000, 179.0000], // Western Dateline
                    [32.5000, 204.0000], // Eastern Pacific (156 W)
                    [33.8000, 234.0000], // California offshore approach (126 W)
                    [eLat, targetLng]
                ];
            }

            // CT-MYR-2026-005: Australia (Port of Melbourne)
            // Lombok Strait -> Great Australian Bight -> Bass Strait
            if (shipNo.includes('2026-005')) {
                return [
                    [sLat, sLng],
                    [-7.5000, 114.0000], // Bali Sea
                    [-8.8000, 115.8000], // Lombok Strait
                    [-18.0000, 112.5000], // North West Shelf
                    [-32.0000, 114.0000], // Offshore Perth
                    [-36.5000, 119.5000], // Cape Leeuwin Outer
                    [-38.0000, 133.0000], // Great Australian Bight
                    [-39.5000, 142.5000], // Bass Strait approach
                    [eLat, eLng]
                ];
            }

            // CT-MYR-2026-002: Netherlands (Port of Rotterdam)
            // Sunda Strait Lane 1 -> Indian Ocean Lane 1 -> Bab-el-Mandeb North -> Red Sea Lane 1 -> Mediterranean Lane 1 -> Gibraltar North -> Dover Strait
            if (shipNo.includes('2026-002')) {
                return [
                    [sLat, sLng],
                    [-5.9000, 105.8000], // Sunda Strait North (pure water, no Sumatra cut!)
                    [-5.5000, 104.5000], // Sunda Strait Ocean Exit
                    [-1.0000, 92.0000],  // Central Indian Ocean Lane 1
                    [5.0000, 79.5000],   // South of Sri Lanka Lane 1
                    [12.0000, 51.0000],  // Gulf of Aden Lane 1
                    [12.5000, 43.6000],  // Bab-el-Mandeb TSS North
                    [18.5000, 39.8000],  // Red Sea Lane 1
                    [25.5000, 36.2000],  // Red Sea North Lane 1
                    [29.9300, 32.5500],  // Suez Canal South
                    [31.2600, 32.3100],  // Port Said
                    [34.8000, 24.5000],  // Mediterranean North Lane
                    [36.5000, 14.5000],  // Malta Channel North
                    [36.3000, -5.2000],  // Gibraltar North Lane
                    [39.5000, -9.5000],  // Portugal Coast Lane 1
                    [47.0000, -5.5000],  // Bay of Biscay Lane 1
                    [50.0000, -2.5000],  // English Channel North
                    [51.4000, 2.5000],   // Dover Strait North
                    [eLat, eLng]
                ];
            }

            // CT-MYR-2026-006: Germany (Port of Hamburg)
            // Sunda Strait Lane 2 -> Indian Ocean Lane 2 -> Bab-el-Mandeb South -> Red Sea Lane 2 -> Mediterranean South -> Gibraltar South -> German Bight
            if (shipNo.includes('2026-006')) {
                return [
                    [sLat, sLng],
                    [-6.1500, 105.7000], // Sunda Strait South (pure water, no Sumatra cut!)
                    [-6.8000, 104.2000], // Sunda Strait Ocean Exit South
                    [-2.5000, 90.0000],  // Central Indian Ocean Lane 2
                    [4.0000, 78.5000],   // South of Sri Lanka Lane 2
                    [11.0000, 49.5000],  // Gulf of Aden Lane 2
                    [12.3000, 43.2000],  // Bab-el-Mandeb TSS South
                    [17.5000, 39.2000],  // Red Sea Lane 2
                    [24.5000, 35.8000],  // Red Sea North Lane 2
                    [29.8500, 32.5000],
                    [31.2000, 32.2500],
                    [33.8000, 23.5000],  // Mediterranean South Lane
                    [35.5000, 13.5000],  // Malta Channel South
                    [35.8000, -5.5000],  // Gibraltar South Lane
                    [38.5000, -10.2000], // Portugal Outer TSS
                    [46.0000, -6.5000],  // Bay of Biscay Outer
                    [49.0000, -3.8000],  // English Channel South
                    [51.5000, 2.2000],   // Dover Strait Outer
                    [53.8000, 6.8000],   // German Bight Outer TSS
                    [53.9500, 8.5000],   // Elbe Approach
                    [eLat, eLng]
                ];
            }

            // CT-MYR-2026-011: United Kingdom (Port of Felixstowe)
            // Bangka & Malacca Strait Channel (strictly water) -> Bay of Bengal South -> Red Sea Lane 3 -> UK Coastal Channel
            if (shipNo.includes('2026-011')) {
                return [
                    [sLat, sLng],
                    [-2.2000, 105.8000], // Bangka Strait Entrance (pure water)
                    [1.2000, 103.8000],  // Singapore Strait / Malacca South
                    [2.8000, 101.2000],  // Malacca Strait Middle
                    [5.5000, 97.5000],   // Malacca Strait North Exit (water)
                    [6.5000, 81.0000],   // Sri Lanka East
                    [13.0000, 52.0000],  // Gulf of Aden Lane 3
                    [12.9000, 43.8000],  // Bab-el-Mandeb Lane 3
                    [19.0000, 40.2000],  // Red Sea Lane 3
                    [26.0000, 36.5000],  // Red Sea Lane 3
                    [29.9800, 32.6000],
                    [31.3000, 32.3500],
                    [35.5000, 25.5000],  // Mediterranean High Sea
                    [37.0000, 15.5000],  // Sicily Strait North
                    [36.2000, -5.0000],  // Gibraltar Middle
                    [40.2000, -9.2000],  // Galicia approach
                    [47.8000, -5.0000],  // Biscay North
                    [50.2000, -1.5000],  // UK South Coast
                    [51.3000, 1.8000],   // Thames Estuary Deep Water
                    [eLat, eLng]
                ];
            }

            // CT-MYR-2026-014: USA East Coast (Port of New York & New Jersey)
            // Sunda Strait Lane 4 -> Transatlantic South Azores Lane (never overlaps Europe after Gibraltar!)
            if (shipNo.includes('2026-014')) {
                return [
                    [sLat, sLng],
                    [-6.4000, 105.5000], // Sunda Strait Outer
                    [-7.5000, 103.5000], // Indian Ocean South Deep
                    [-4.0000, 88.0000],
                    [3.0000, 77.0000],   // South of Maldives
                    [10.0000, 48.0000],  // Socotra South
                    [12.1000, 43.0000],  // Bab-el-Mandeb Western Passage
                    [17.0000, 38.8000],
                    [24.0000, 35.5000],
                    [29.8000, 32.4500],
                    [31.1500, 32.2000],
                    [33.0000, 22.0000],  // Libyan Sea corridor
                    [34.5000, 12.0000],  // Tunisian Shelf
                    [35.5000, -5.8000],  // Gibraltar Atlantic Exit
                    [34.0000, -25.0000], // South Azores Transatlantic Lane
                    [36.5000, -52.0000], // Mid-Atlantic Lane
                    [39.0000, -68.0000], // US Eastern Seaboard approach
                    [eLat, eLng]
                ];
            }

            // CT-MYR-2026-008: UAE (Port of Jebel Ali, Dubai)
            // Sunda Strait -> Central Indian Ocean -> Arabian Sea -> Strait of Hormuz
            if (shipNo.includes('2026-008')) {
                return [
                    [sLat, sLng],
                    [-5.7000, 105.6000], // Sunda Strait
                    [-4.5000, 104.0000],
                    [0.5000, 93.0000],
                    [7.5000, 77.0000],   // Cape Comorin / South India
                    [15.5000, 65.0000],  // Arabian Sea Central
                    [22.5000, 60.5000],  // Gulf of Oman South
                    [25.0000, 58.0000],  // Gulf of Oman North
                    [26.2000, 56.4000],  // Strait of Hormuz TSS
                    [24.9900, 55.0300]   // Jebel Ali
                ];
            }

            // CT-MYR-2026-009: Saudi Arabia (Jeddah Islamic Port)
            // Sunda Strait -> Deep Indian Ocean -> Bab-el-Mandeb -> Southern Red Sea Farasan Channel
            if (shipNo.includes('2026-009')) {
                return [
                    [sLat, sLng],
                    [-6.0000, 105.4000], // Sunda Strait
                    [-5.0000, 103.0000],
                    [-1.5000, 91.0000],
                    [6.5000, 78.0000],   // Maldives North
                    [11.5000, 52.5000],  // Socotra Channel
                    [12.4000, 43.5000],  // Bab-el-Mandeb
                    [16.5000, 41.2000],  // Farasan Islands Channel
                    [21.4600, 39.1600]   // Jeddah Islamic Port
                ];
            }

            // CT-MYR-2026-012: Nigeria (Port of Lagos, Apapa)
            // Sunda Strait -> Central Indian Ocean -> Cape Agulhas Inshore -> South Atlantic off Namibia & Angola -> Gulf of Guinea
            if (shipNo.includes('2026-012')) {
                return [
                    [sLat, sLng],
                    [-6.2000, 105.3000], // Sunda Strait
                    [-12.0000, 95.0000], // Cocos Keeling Outer Lane
                    [-22.0000, 68.0000], // Mauritius South Oceanic Lane
                    [-33.5000, 26.0000], // Port Elizabeth Offshore
                    [-34.8000, 20.5000], // Cape Agulhas Inshore Navigation TSS
                    [-33.8000, 17.2000], // Cape Town Coastal Lane
                    [-22.5000, 12.5000], // Walvis Bay / Namibia Offshore
                    [-8.0000, 8.5000],   // Angola Offshore
                    [-1.0000, 5.0000],   // Gulf of Guinea
                    [eLat, eLng]
                ];
            }

            // CT-MYR-2026-013: Brazil (Port of Santos)
            // Deep Southern Roaring Forties (lat -38.5 deg, 400km SOUTH of Africa) -> South Atlantic to Brazil (never touches Lagos or Africa coast!)
            if (shipNo.includes('2026-013')) {
                return [
                    [sLat, sLng],
                    [-6.6000, 105.1000], // Sunda Strait
                    [-16.0000, 90.0000], // Deep South Indian Ocean
                    [-29.0000, 50.0000], // Sub-tropical convergence
                    [-38.5000, 16.0000], // Deep South of Africa (Roaring Forties, 400km away from any coast!)
                    [-32.0000, -15.0000],// South Atlantic
                    [-27.0000, -36.0000],// South American shelf approach
                    [eLat, eLng]
                ];
            }

            // ==========================================
            // Fallback for Dynamic Future Shipments by Destination Geography
            // ==========================================
            const isEurope = (eLat > 45 && eLng < 15 && eLng > -15);
            const isMiddleEast = (eLat > 12 && eLat < 32 && eLng > 35 && eLng < 60);
            const isEastAsia = (eLat > 20 && eLng > 115 && eLng < 145);
            const isPhilippines = (eLat > 10 && eLat < 20 && eLng > 118 && eLng < 126);
            const isNorthAmericaWest = (eLat > 25 && eLat < 50 && eLng < -110 && eLng > -130);
            const isNorthAmericaEast = (eLat > 25 && eLat < 50 && eLng < -65 && eLng > -85);
            const isSouthAmerica = (eLat < 0 && eLng < -30 && eLng > -70);
            const isWestAfrica = (eLat > 0 && eLat < 15 && eLng > -10 && eLng < 15);
            const isAustralia = (eLat < -25 && eLng > 110 && eLng < 155);

            const offset = ((point.id || 1) % 5) * 0.4 - 0.8; // dynamic micro-lane offset

            if (isEurope) {
                return [
                    [sLat, sLng],
                    [-5.9000 + offset, 105.8000],
                    [-5.5000 + offset, 104.5000],
                    [-1.0000 + offset, 92.0000],
                    [5.0000 + offset, 79.5000],
                    [12.0000 + offset, 51.0000],
                    [12.5000, 43.5000],
                    [18.5000 + offset, 39.8000],
                    [25.5000 + offset, 36.2000],
                    [29.9300, 32.5500],
                    [31.2600, 32.3100],
                    [34.8000 + offset, 24.5000],
                    [36.0000 + offset, 14.0000],
                    [36.0000 + offset, -5.3500],
                    [39.0000 + offset, -9.8000],
                    [46.5000 + offset, -6.0000],
                    [49.5000 + offset, -3.5000],
                    [eLat, eLng]
                ];
            }

            if (isNorthAmericaEast) {
                return [
                    [sLat, sLng],
                    [-6.4000, 105.5000],
                    [-7.5000, 103.5000],
                    [-4.0000, 88.0000],
                    [3.0000, 77.0000],
                    [10.0000, 48.0000],
                    [12.1000, 43.0000],
                    [17.0000, 38.8000],
                    [24.0000, 35.5000],
                    [29.8000, 32.4500],
                    [31.1500, 32.2000],
                    [33.0000, 22.0000],
                    [34.5000, 12.0000],
                    [35.5000, -5.8000],
                    [34.0000, -25.0000],
                    [36.5000, -52.0000],
                    [39.0000, -68.0000],
                    [eLat, eLng]
                ];
            }

            if (isMiddleEast) {
                if (eLng < 45) {
                    return [
                        [sLat, sLng],
                        [-6.0000, 105.4000],
                        [-5.0000, 103.0000],
                        [-1.5000, 91.0000],
                        [6.5000, 78.0000],
                        [11.5000, 52.5000],
                        [12.4000, 43.5000],
                        [16.5000, 41.2000],
                        [eLat, eLng]
                    ];
                } else {
                    return [
                        [sLat, sLng],
                        [-5.7000, 105.6000],
                        [-4.5000, 104.0000],
                        [0.5000, 93.0000],
                        [7.5000, 77.0000],
                        [15.5000, 65.0000],
                        [22.5000, 60.5000],
                        [25.0000, 58.0000],
                        [26.2000, 56.4000],
                        [eLat, eLng]
                    ];
                }
            }

            if (isEastAsia) {
                if (eLng > 130) {
                    return [
                        [sLat, sLng],
                        [-3.5000, 116.5000],
                        [-0.5000, 119.0000],
                        [5.0000, 125.5000],
                        [16.0000, 133.5000],
                        [27.5000, 137.5000],
                        [34.0000, 139.8000],
                        [eLat, eLng]
                    ];
                } else {
                    return [
                        [sLat, sLng],
                        [-0.5000, 107.5000],
                        [5.5000, 108.0000],
                        [15.5000, 113.5000],
                        [22.5000, 118.0000],
                        [27.5000, 121.8000],
                        [eLat, eLng]
                    ];
                }
            }

            if (isPhilippines) {
                return [
                    [sLat, sLng],
                    [-1.2000, 106.8000],
                    [3.8000, 108.2000],
                    [9.5000, 114.5000],
                    [13.8000, 118.5000],
                    [eLat, eLng]
                ];
            }

            if (isNorthAmericaWest) {
                const targetLng = eLng < 0 ? eLng + 360 : eLng;
                return [
                    [sLat, sLng],
                    [-2.5000, 117.5000],
                    [2.5000, 123.5000],
                    [11.0000, 137.0000],
                    [23.5000, 158.0000],
                    [29.5000, 179.0000],
                    [32.5000, 204.0000],
                    [33.8000, 234.0000],
                    [eLat, targetLng]
                ];
            }

            if (isSouthAmerica) {
                return [
                    [sLat, sLng],
                    [-6.6000, 105.1000],
                    [-16.0000, 90.0000],
                    [-29.0000, 50.0000],
                    [-38.5000, 16.0000],
                    [-32.0000, -15.0000],
                    [-27.0000, -36.0000],
                    [eLat, eLng]
                ];
            }

            if (isWestAfrica) {
                return [
                    [sLat, sLng],
                    [-6.2000, 105.3000],
                    [-12.0000, 95.0000],
                    [-22.0000, 68.0000],
                    [-33.5000, 26.0000],
                    [-34.8000, 20.5000],
                    [-33.8000, 17.2000],
                    [-22.5000, 12.5000],
                    [-8.0000, 8.5000],
                    [-1.0000, 5.0000],
                    [eLat, eLng]
                ];
            }

            if (isAustralia) {
                return [
                    [sLat, sLng],
                    [-7.5000, 114.0000],
                    [-8.8000, 115.8000],
                    [-18.0000, 112.5000],
                    [-32.0000, 114.0000],
                    [-36.5000, 119.5000],
                    [-38.0000, 133.0000],
                    [-39.5000, 142.5000],
                    [eLat, eLng]
                ];
            }

            // Singapore / Malacca Strait corridor
            if (eLat > 0 && eLat < 5 && eLng > 100 && eLng < 105) {
                return [
                    [sLat, sLng],
                    [-2.2000, 105.8000],
                    [0.8000, 104.2000],
                    [eLat, eLng]
                ];
            }

            return [[sLat, sLng], [eLat, eLng]];
        }

        // Normalize longitude between -180 and 180
        function normalizeLng(lng) {
            let l = lng % 360;
            if (l > 180) l -= 360;
            if (l < -180) l += 360;
            return l;
        }

        // Seamless 2D Polyline Segments: Single continuous line connected directly to Mayora Hub
        function prepare2DPolylineSegments(waypoints) {
            if (!waypoints || waypoints.length < 2) return [];
            return [waypoints];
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

        function calculateBearing(lat1, lng1, lat2, lng2) {
            const toRad = Math.PI / 180;
            const toDeg = 180 / Math.PI;
            const phi1 = lat1 * toRad;
            const phi2 = lat2 * toRad;
            const deltaLambda = (lng2 - lng1) * toRad;
            const y = Math.sin(deltaLambda) * Math.cos(phi2);
            const x = Math.cos(phi1) * Math.sin(phi2) - Math.sin(phi1) * Math.cos(phi2) * Math.cos(deltaLambda);
            const brng = Math.atan2(y, x) * toDeg;
            return (brng + 360) % 360;
        }

        function UY_cartesian(lat, lng, alt, LY = 100) {
            const phi = (90 - lat) * Math.PI / 180;
            const theta = (90 - lng) * Math.PI / 180;
            const r = LY * (1 + (alt || 0));
            const sinPhi = Math.sin(phi);
            return {
                x: r * sinPhi * Math.sin(theta),
                y: r * Math.cos(phi),
                z: r * sinPhi * Math.cos(theta)
            };
        }

        function BY_geo(v, LY = 100) {
            const r = Math.sqrt(v.x * v.x + v.y * v.y + v.z * v.z);
            const phi = Math.acos(Math.max(-1.0, Math.min(1.0, v.y / r)));
            const theta = Math.atan2(v.x, v.z);
            let lat = 90 - phi * 180 / Math.PI;
            let lng = 90 - theta * 180 / Math.PI;
            while (lng > 180) lng -= 360;
            while (lng < -180) lng += 360;
            const alt = (r / LY) - 1.0;
            return { lat, lng, alt };
        }

        function slerpCartesian(v0, v1, t) {
            const len0 = Math.sqrt(v0.x * v0.x + v0.y * v0.y + v0.z * v0.z);
            const len1 = Math.sqrt(v1.x * v1.x + v1.y * v1.y + v1.z * v1.z);
            const u0 = { x: v0.x / (len0 || 1), y: v0.y / (len0 || 1), z: v0.z / (len0 || 1) };
            const u1 = { x: v1.x / (len1 || 1), y: v1.y / (len1 || 1), z: v1.z / (len1 || 1) };
            const dot = Math.max(-0.9999, Math.min(0.9999, u0.x * u1.x + u0.y * u1.y + u0.z * u1.z));
            const theta = Math.acos(dot);
            if (Math.abs(theta) < 0.001 || Math.abs(Math.sin(theta)) < 0.0001) {
                return {
                    x: (1 - t) * u0.x + t * u1.x,
                    y: (1 - t) * u0.y + t * u1.y,
                    z: (1 - t) * u0.z + t * u1.z
                };
            }
            const s0 = Math.sin((1 - t) * theta) / Math.sin(theta);
            const s1 = Math.sin(t * theta) / Math.sin(theta);
            return {
                x: u0.x * s0 + u1.x * s1,
                y: u0.y * s0 + u1.y * s1,
                z: u0.z * s0 + u1.z * s1
            };
        }

        // Realistic Multi-Waypoint Trajectory Generator (2D Flat & 3D Spherical)
        function createRouteTrajectory(waypoints, mode, arcAlt) {
            if (!waypoints || waypoints.length < 2) {
                return {
                    mode,
                    waypoints: waypoints || [],
                    eval2D: () => ({ lat: -6.1, lng: 106.8, heading: 0 }),
                    eval3D: () => ({ x: 0, y: 0, z: 100, lat: -6.1, lng: 106.8, alt: 0, heading: 0 })
                };
            }

            const segDistances = [];
            let totalDist = 0;
            for (let i = 0; i < waypoints.length - 1; i++) {
                const d = haversineDistanceRad(waypoints[i][0], waypoints[i][1], waypoints[i+1][0], waypoints[i+1][1]);
                segDistances.push(d);
                totalDist += d;
            }

            if (totalDist < 0.0001) {
                const p0 = waypoints[0];
                return {
                    mode,
                    waypoints,
                    eval2D: () => ({ lat: p0[0], lng: p0[1], heading: 0 }),
                    eval3D: () => ({ x: 0, y: 0, z: 100, lat: p0[0], lng: p0[1], alt: 0.001, heading: 0 })
                };
            }

            function getSegmentAt(t) {
                const tc = Math.max(0, Math.min(1.0, t));
                if (tc >= 0.9999) {
                    const lastIdx = waypoints.length - 2;
                    return {
                        segIdx: lastIdx,
                        segProgress: 1.0,
                        wpA: waypoints[lastIdx],
                        wpB: waypoints[lastIdx + 1],
                        tc
                    };
                }
                if (tc <= 0.0001) {
                    return {
                        segIdx: 0,
                        segProgress: 0.0,
                        wpA: waypoints[0],
                        wpB: waypoints[1],
                        tc
                    };
                }

                const targetD = tc * totalDist;
                let accumulated = 0;
                let segIdx = 0;
                let segProgress = 0;

                for (let i = 0; i < segDistances.length; i++) {
                    const d = segDistances[i];
                    if (accumulated + d >= targetD || i === segDistances.length - 1) {
                        segIdx = i;
                        segProgress = d > 0.00001 ? (targetD - accumulated) / d : 0;
                        break;
                    }
                    accumulated += d;
                }

                return {
                    segIdx,
                    segProgress: Math.max(0, Math.min(1.0, segProgress)),
                    wpA: waypoints[segIdx],
                    wpB: waypoints[segIdx + 1],
                    tc
                };
            }

            return {
                mode,
                waypoints,
                eval2D: function(t) {
                    const { segProgress, wpA, wpB } = getSegmentAt(t);
                    let dLng = wpB[1] - wpA[1];
                    if (dLng > 180) dLng -= 360;
                    if (dLng < -180) dLng += 360;

                    const lat = wpA[0] + segProgress * (wpB[0] - wpA[0]);
                    let lng = wpA[1] + segProgress * dLng;
                    let wrappedLng = lng;
                    while (wrappedLng > 180) wrappedLng -= 360;
                    while (wrappedLng < -180) wrappedLng += 360;

                    const heading = calculateBearing(wpA[0], wpA[1], wpB[0], wpB[1]);
                    return { lat, lng, wrappedLng, heading };
                },
                eval3D: function(t) {
                    const { segProgress, wpA, wpB, tc } = getSegmentAt(t);

                    const pA = UY_cartesian(wpA[0], wpA[1], 0);
                    const pB = UY_cartesian(wpB[0], wpB[1], 0);
                    const unitPos = slerpCartesian(pA, pB, segProgress);

                    const segProgressNext = Math.min(1.0, segProgress + 0.02);
                    const unitNext = slerpCartesian(pA, pB, segProgressNext);
                    const geoCurrent = BY_geo(unitPos);
                    const geoNext = BY_geo(unitNext);
                    const heading = calculateBearing(geoCurrent.lat, geoCurrent.lng, geoNext.lat, geoNext.lng);

                    let alt = (arcAlt !== undefined && arcAlt !== null) ? arcAlt : 0.010; // maritime ocean near-surface
                    if (mode === 'AIR') {
                        const peakAlt = (arcAlt !== undefined && arcAlt !== null) ? arcAlt : 0.28;
                        alt = peakAlt * 4 * tc * (1 - tc); // Stratosphere arch
                    } else if (mode === 'ROAD') {
                        alt = 0.003; // Land ground surface
                    }
                    if (tc <= 0.001 || tc >= 0.999) {
                        alt = 0.001; // Anchor strictly at surface for origin and destination
                    }

                    const R = 100 * (1 + alt);
                    const len = Math.sqrt(unitPos.x * unitPos.x + unitPos.y * unitPos.y + unitPos.z * unitPos.z) || 1;
                    const x = (unitPos.x / len) * R;
                    const y = (unitPos.y / len) * R;
                    const z = (unitPos.z / len) * R;

                    return {
                        x, y, z,
                        lat: geoCurrent.lat,
                        lng: geoCurrent.lng,
                        alt,
                        heading
                    };
                }
            };
        }

        // Store map items categorized by transport mode for interactive filtering
        const modeLayers = {
            SEA: [],
            AIR: [],
            ROAD: []
        };
        const allShipmentItems = [];
        let active2DShipmentId = null;

        window.highlight2DRoute = function(pointId, forceState = null) {
            const isCurrentlyActive = (active2DShipmentId === pointId);
            const willBeActive = (forceState !== null) ? forceState : !isCurrentlyActive;

            if (!willBeActive) {
                // Deselect / toggle off
                active2DShipmentId = null;
                allShipmentItems.forEach(item => {
                    const baseWeight = item.mode === 'ROAD' ? 4.0 : (item.mode === 'AIR' ? 2.8 : 3.5);
                    const baseOpacity = item.mode === 'ROAD' ? 0.9 : (item.mode === 'AIR' ? 0.85 : 0.85);
                    item.polyLines.forEach(pl => {
                        pl.setStyle({ weight: baseWeight, opacity: baseOpacity });
                    });
                    if (item.marker) {
                        const el = item.marker.getElement();
                        if (el) el.style.opacity = '1.0';
                    }
                });
                return;
            }

            active2DShipmentId = pointId;
            allShipmentItems.forEach(item => {
                const isActive = item.point.id === pointId;
                item.polyLines.forEach(pl => {
                    if (isActive) {
                        pl.setStyle({ weight: 5.5, opacity: 1.0 });
                        pl.bringToFront();
                    } else {
                        pl.setStyle({ weight: 1.2, opacity: 0.10 });
                    }
                });
                if (item.marker) {
                    const el = item.marker.getElement();
                    if (el) {
                        el.style.opacity = isActive ? '1.0' : '0.15';
                        if (isActive) {
                            el.style.zIndex = '1000';
                            if (forceState === true) {
                                item.marker.openPopup();
                            }
                        } else {
                            el.style.zIndex = '100';
                        }
                    }
                }
            });
        };

        map.on('click', () => {
            if (active2DShipmentId !== null) {
                highlight2DRoute(active2DShipmentId);
            }
        });

        // ==========================================
        // 2D Central Origin Hub: PT Mayora Indah Tbk Global Logistics
        // ==========================================
        const centralHubLat = -6.1018;
        const centralHubLng = 106.8837;

        const centralHubIconHtml = `
            <div class="relative flex items-center justify-center cursor-pointer group" style="transform: translate(-50%, -50%);">
                <span class="absolute inline-flex h-11 w-11 rounded-full bg-emerald-400 opacity-60 animate-ping"></span>
                <span class="absolute inline-flex h-9 w-9 rounded-full bg-emerald-500 opacity-40 animate-pulse"></span>
                <div class="relative flex items-center justify-center w-8 h-8 rounded-full bg-gradient-to-tr from-emerald-700 via-teal-600 to-emerald-500 shadow-xl border-2 border-white text-white">
                    <span class="text-base select-none">🏭</span>
                </div>
                <div class="absolute -top-7 left-1/2 -translate-x-1/2 pointer-events-none whitespace-nowrap px-2.5 py-0.5 rounded-full text-[10px] font-black tracking-wide bg-slate-900/90 text-emerald-300 border border-emerald-500/50 shadow-lg backdrop-blur-sm">
                    MAYORA HUB
                </div>
            </div>
        `;

        const centralHubIcon = L.divIcon({
            html: centralHubIconHtml,
            className: 'mayora-central-hub-marker',
            iconSize: [32, 32],
            iconAnchor: [16, 16],
            popupAnchor: [0, -20]
        });

        const centralHubPopupContent = `
            <div class="p-3 text-slate-800 text-xs min-w-[210px]">
                <div class="flex items-center gap-2 mb-2 pb-1.5 border-b border-slate-100">
                    <span class="text-lg">🏭</span>
                    <div>
                        <div class="font-black text-slate-900 text-[13px] leading-tight">Mayora Logistics Hub</div>
                        <div class="text-[10px] text-emerald-600 font-semibold tracking-wider uppercase">Global Headquarters & Origin</div>
                    </div>
                </div>
                <div class="space-y-1 text-[11px] text-slate-600">
                    <div class="flex justify-between"><span class="text-slate-400">Location:</span> <span class="font-medium text-slate-800">Jakarta / Banten, ID</span></div>
                    <div class="flex justify-between"><span class="text-slate-400">Terminal:</span> <span class="font-medium text-slate-800">JICT Tanjung Priok</span></div>
                    <div class="flex justify-between"><span class="text-slate-400">Coordinates:</span> <span class="font-mono text-slate-700">6.1018° S, 106.8837° E</span></div>
                    <div class="flex justify-between"><span class="text-slate-400">Active Corridors:</span> <span class="font-bold text-emerald-600">Global (Sea, Air, Road)</span></div>
                </div>
            </div>
        `;

        const centralHubMarker = L.marker([centralHubLat, centralHubLng], {
            icon: centralHubIcon,
            zIndexOffset: 1200
        }).addTo(map);

        centralHubMarker.bindPopup(centralHubPopupContent, {
            className: 'dash-vessel-popup',
            offset: [0, -10]
        });
        bounds.push([centralHubLat, centralHubLng]);

        // Clean Destination Pins for 2D Leaflet
        const added2DDestKeys = new Set();
        routePoints.forEach((p) => {
            const corridorWps = getRealisticCorridorWaypoints(p);
            if (!corridorWps || corridorWps.length < 2) return;
            const lastPoint = corridorWps[corridorWps.length - 1];
            const destLat = lastPoint[0];
            const destLng = lastPoint[1];
            if (isNaN(destLat) || isNaN(destLng) || !Number.isFinite(destLat) || !Number.isFinite(destLng)) return;
            const destKey = `${destLat.toFixed(3)},${destLng.toFixed(3)}`;
            if (added2DDestKeys.has(destKey)) return;
            added2DDestKeys.add(destKey);

            const destHtml = `
                <div class="relative group cursor-pointer flex items-center justify-center">
                    <span class="absolute inline-flex h-3.5 w-3.5 rounded-full bg-sky-400 opacity-40 group-hover:animate-ping"></span>
                    <div class="w-2.5 h-2.5 rounded-full bg-slate-900 border-2 border-sky-400 shadow-md group-hover:scale-125 transition-transform duration-200"></div>
                </div>
            `;
            const destIcon = L.divIcon({
                html: destHtml,
                className: 'dest-dot-2d',
                iconSize: [12, 12],
                iconAnchor: [6, 6]
            });
            const dMarker = L.marker([destLat, destLng], {
                icon: destIcon,
                zIndexOffset: 120
            }).addTo(map);

            dMarker.bindPopup(`
                <div class="p-2 text-xs font-semibold text-slate-800">
                    <div class="text-sky-600 font-bold text-[10px] uppercase tracking-wider">Destination Port / Hub</div>
                    <div class="text-slate-900 font-medium text-xs mt-0.5">${safeText(p.destination_label || p.destination)}</div>
                </div>
            `, {
                className: 'dash-vessel-popup',
                offset: [0, -6]
            });
        });

        routePoints.forEach((point, index) => {
            const mode = point.transport_mode || 'SEA';
            const origin = [Number(point.origin_latitude), Number(point.origin_longitude)];
            const destination = [Number(point.destination_latitude), Number(point.destination_longitude)];

            const hasOrigin = origin.every(Number.isFinite);
            const hasDest = destination.every(Number.isFinite);
            if (!hasDest) return;

            const pointLayers = [];
            const polyLines = [];
            const routeAccentColor = mode === 'AIR' ? '#0284c7' : (mode === 'ROAD' ? '#059669' : '#00a884');
            const calloutPrefix = transportCallouts[mode] || point.callout_prefix || 'En route to';

            // Realistic multi-waypoint path for 2D flat map (seamless without severed floating lines)
            const corridorWaypoints = getRealisticCorridorWaypoints(point);
            const trajectory = createRouteTrajectory(corridorWaypoints, mode);

            if (corridorWaypoints && corridorWaypoints.length >= 2) {
                const segments = prepare2DPolylineSegments(corridorWaypoints);
                const polylineOptions = {
                    color: routeAccentColor,
                    weight: mode === 'ROAD' ? 4.0 : (mode === 'AIR' ? 2.8 : 3.5),
                    dashArray: mode === 'AIR' ? '6, 6' : null,
                    opacity: 0.85,
                    lineCap: 'round',
                    lineJoin: 'round'
                };

                const routeLine = L.polyline(segments, polylineOptions).addTo(map);
                routeLine.on('click', (e) => {
                    L.DomEvent.stopPropagation(e);
                    highlight2DRoute(point.id);
                });

                pointLayers.push(routeLine);
                polyLines.push(routeLine);
                corridorWaypoints.forEach(wp => bounds.push([wp[0], wp[1]]));
            }

            // Determine accurate lifecycle progress & position ON TOP of polyline
            // Pending vehicles are slightly fanned out along their departure corridors so they don't pile up at origin
            const isDelivered = !!point.is_delivered || point.status === 'DELIVERED';
            const isPending = !!point.is_pending;
            const isTransit = !isDelivered && !isPending;
            const baseProgress = isDelivered ? 1.0 : (isPending ? (0.025 + ((index * 0.015) % 0.045)) : ((point.progress_percent || 50) / 100.0));

            // Initial 2D position calculated along trajectory (continuous unified coordinates)
            const initialPos = trajectory.eval2D(baseProgress);
            const markerCoord = [initialPos.lat, initialPos.lng];
            bounds.push(markerCoord);

            const calloutContent = `
                <div class="custom-dash-callout" onclick="window.location.href='${point.tracking_url}'">
                    <div class="callout-sub">
                        <span>${safeText(calloutPrefix)}</span>
                    </div>
                    <div class="callout-dest" style="color: ${routeAccentColor}">${safeText(point.destination_label)}</div>
                    <div class="mt-1 flex items-center justify-between gap-3 text-[11px] text-slate-500 border-t border-slate-100 pt-1">
                        <span class="font-bold text-slate-700">${safeText(point.shipment_number)}</span>
                        <span class="font-semibold" style="color: ${routeAccentColor}">{{ __('messages.shipments_page.btn_track') }}</span>
                    </div>
                    <div class="callout-arrow"></div>
                </div>
            `;

            const markerIcon = L.divIcon({
                html: getDashMarkerHtml(mode, initialPos.heading, point, false),
                className: `custom-${mode.toLowerCase()}-marker-dash`,
                iconSize: [36, 44],
                iconAnchor: [18, 22],
                popupAnchor: [0, -22]
            });

            const marker = L.marker(markerCoord, {
                icon: markerIcon,
                zIndexOffset: isTransit ? 500 : 200
            }).addTo(map);

            marker.bindPopup(calloutContent, {
                className: 'dash-vessel-popup',
                closeButton: false,
                autoClose: true,
                closeOnClick: true,
                offset: [0, -10]
            });

            marker.on('click', (e) => {
                L.DomEvent.stopPropagation(e);
                highlight2DRoute(point.id);
            });

            pointLayers.push(marker);

            // Register into mode group & animation list
            if (!modeLayers[mode]) modeLayers[mode] = [];
            modeLayers[mode].push(...pointLayers);
            allShipmentItems.push({
                mode,
                point,
                layers: pointLayers,
                polyLines,
                marker,
                trajectory,
                isDelivered,
                isPending,
                isTransit,
                baseProgress,
                speedRate: mode === 'AIR' ? 0.000075 : (mode === 'ROAD' ? 0.000055 : 0.000038),
                phaseOffset: ((index * 0.17 + 0.15) % 1.0),
                current: markerCoord,
                origin,
                destination
            });
        });

        // 2D Vehicle Animation Loop
        let animFrame2D = null;
        function start2DVehicleAnimationLoop() {
            if (animFrame2D) {
                cancelAnimationFrame(animFrame2D);
                animFrame2D = null;
            }
            const startTime = performance.now();

            function render2DFrame(now) {
                if (currentViewMode !== '2D') return;

                const elapsed = now - startTime;
                allShipmentItems.forEach(item => {
                    if (!item.isTransit || !item.marker) return;

                    const cruiseWindow = 0.04;
                    const progressDelta = ((elapsed * item.speedRate) % cruiseWindow) - (cruiseWindow / 2);
                    const t = Math.max(0.01, Math.min(0.99, item.baseProgress + progressDelta));
                    const pos = item.trajectory.eval2D(t);

                    item.marker.setLatLng([pos.lat, pos.lng]);
                    const iconEl = item.marker.getElement()?.querySelector('.dash-v-icon');
                    if (iconEl) {
                        const rot = item.mode === 'AIR' ? (pos.heading - 45) : pos.heading;
                        iconEl.style.transform = `rotate(${rot.toFixed(1)}deg)`;
                    }
                });

                animFrame2D = requestAnimationFrame(render2DFrame);
            }

            animFrame2D = requestAnimationFrame(render2DFrame);
        }

        if (bounds.length > 1) {
            map.fitBounds(bounds, { padding: [35, 35], maxZoom: 4 });
        }

        // Interactive Moda Filter Handler
        window.filterDashboardModa = function(selectedMode) {
            currentFilterMode = selectedMode;

            // Update button styles
            ['ALL', 'SEA', 'AIR', 'ROAD'].forEach(m => {
                const btn = document.getElementById(`dashModa-${m}`);
                if (!btn) return;
                if (m === selectedMode) {
                    btn.className = 'dash-moda-btn rounded-lg px-2.5 py-1 font-bold bg-white text-navy-900 shadow-xs ring-1 ring-slate-200';
                } else {
                    btn.className = 'dash-moda-btn rounded-lg px-2.5 py-1 font-medium text-slate-600 hover:text-slate-900';
                }
            });

            // Filter layers on 2D map
            const visibleBounds = [];
            allShipmentItems.forEach(item => {
                const isVisible = (selectedMode === 'ALL' || item.mode === selectedMode);
                item.layers.forEach(layer => {
                    if (isVisible) {
                        if (!map.hasLayer(layer)) map.addLayer(layer);
                    } else {
                        if (map.hasLayer(layer)) map.removeLayer(layer);
                    }
                });
                if (isVisible) {
                    if (item.current && Number.isFinite(item.current[0])) visibleBounds.push(item.current);
                    if (item.destination && Number.isFinite(item.destination[0])) visibleBounds.push(item.destination);
                }
            });

            if (visibleBounds.length > 0 && currentViewMode === '2D') {
                map.flyToBounds(visibleBounds, { padding: [40, 40], maxZoom: 6, duration: 1.0 });
            }

            // Sync with 3D Globe
            if (globeInstance) {
                updateGlobeData(selectedMode);
            }
        };

        document.getElementById('btnRecenterDash').addEventListener('click', () => {
            if (bounds.length > 1) {
                map.flyToBounds(bounds, { padding: [35, 35], maxZoom: 4, duration: 1.2 });
            }
        });

        // 3D Globe Implementation (Globe.gl)
        let currentViewMode = '2D';
        let currentFilterMode = 'ALL';
        let globeInstance = null;
        let isGlobeAutoRotating = true;

        const globeContainer = document.getElementById('globe3dContainer');
        const map2DContainer = document.getElementById('shipmentMap');
        const recenter2DBtn = document.getElementById('btnRecenterDash');

        window.switchDashboardView = function(view) {
            currentViewMode = view;
            try {
                localStorage.setItem('cargotrace_dashboard_view', view);
            } catch (e) {}

            const btn2D = document.getElementById('btnDashMap2D');
            const btn3D = document.getElementById('btnDashMap3D');

            if (view === '3D') {
                btn3D.className = 'map-view-btn flex items-center gap-1.5 rounded-lg px-3 py-1 font-bold bg-navy-950 text-cyan-300 shadow-xs transition';
                btn2D.className = 'map-view-btn flex items-center gap-1.5 rounded-lg px-3 py-1 font-semibold text-slate-600 hover:text-slate-900 transition';
                map2DContainer.classList.add('hidden');
                if (recenter2DBtn) recenter2DBtn.classList.add('hidden');
                globeContainer.classList.remove('hidden');

                if (animFrame2D) {
                    cancelAnimationFrame(animFrame2D);
                    animFrame2D = null;
                }

                if (!globeInstance) {
                    initGlobe3D();
                } else {
                    globeInstance.resumeAnimation();
                    resizeGlobe();
                    updateGlobeData(currentFilterMode || 'ALL');
                    startVehicleAnimationLoop();
                }
            } else {
                btn2D.className = 'map-view-btn flex items-center gap-1.5 rounded-lg px-3 py-1 font-bold bg-white text-navy-950 shadow-xs transition';
                btn3D.className = 'map-view-btn flex items-center gap-1.5 rounded-lg px-3 py-1 font-semibold text-slate-600 hover:text-slate-900 transition';
                globeContainer.classList.add('hidden');
                map2DContainer.classList.remove('hidden');
                if (recenter2DBtn) recenter2DBtn.classList.remove('hidden');

                if (globeInstance) {
                    globeInstance.pauseAnimation();
                }
                if (vehicleAnimFrame) {
                    cancelAnimationFrame(vehicleAnimFrame);
                    vehicleAnimFrame = null;
                }
                start2DVehicleAnimationLoop();
                setTimeout(() => {
                    map.invalidateSize();
                }, 100);
            }
        };

        function resizeGlobe() {
            if (!globeInstance) return;
            const mount = document.getElementById('globeCanvasMount');
            if (!mount) return;
            const width = mount.clientWidth || 800;
            const height = mount.clientHeight || 440;
            globeInstance.width(width).height(height);
        }

        function initGlobe3D() {
            if (typeof Globe === 'undefined') {
                console.error('Globe.gl library is not loaded');
                return;
            }

            const mount = document.getElementById('globeCanvasMount');
            if (!mount) return;

            const width = mount.clientWidth || 800;
            const height = mount.clientHeight || 440;

            const blueMarbleUrl = "{{ asset('vendor/globe/earth-blue-marble.jpg') }}";
            const nightSkyUrl = "{{ asset('vendor/globe/night-sky.png') }}";
            const bumpUrl = "{{ asset('vendor/globe/earth-night.jpg') }}";

            globeInstance = Globe()(mount)
                .globeImageUrl(blueMarbleUrl)
                .backgroundImageUrl(nightSkyUrl)
                .bumpImageUrl(bumpUrl)
                .showAtmosphere(true)
                .atmosphereColor('#38bdf8')
                .atmosphereAltitude(0.22)
                .width(width)
                .height(height);

            // Centered on Indonesia / Southeast Asia global trade hub
            globeInstance.pointOfView({ lat: -2, lng: 118, altitude: 2.2 }, 0);

            // Controls config
            globeInstance.controls().autoRotate = true;
            globeInstance.controls().autoRotateSpeed = 0.65;
            globeInstance.controls().enableDamping = true;
            globeInstance.controls().dampingFactor = 0.08;

            globeContainer.addEventListener('pointerdown', () => {
                if (isGlobeAutoRotating && globeInstance) {
                    globeInstance.controls().autoRotate = false;
                }
            });

            globeContainer.addEventListener('pointerup', () => {
                if (isGlobeAutoRotating && globeInstance) {
                    setTimeout(() => {
                        if (isGlobeAutoRotating && globeInstance) {
                            globeInstance.controls().autoRotate = true;
                        }
                    }, 2500);
                }
            });

            // Clicking empty space on globe deselects active route
            globeInstance.onGlobeClick(() => {
                if (selectedShipmentId !== null) {
                    closeGlobeShipmentCard();
                }
            });

            updateGlobeData(currentFilterMode || 'ALL');

            window.addEventListener('resize', resizeGlobe);

            // Extra safety pass to ensure mount dimensions and arcs are applied cleanly
            setTimeout(() => {
                if (globeInstance) {
                    resizeGlobe();
                    updateGlobeData(currentFilterMode || 'ALL');
                }
            }, 300);
        }

        window.toggleGlobeAutoRotate = function() {
            if (!globeInstance) return;
            isGlobeAutoRotating = !isGlobeAutoRotating;
            globeInstance.controls().autoRotate = isGlobeAutoRotating;

            const icon = document.getElementById('globeAutoRotateIcon');
            const btn = document.getElementById('btnGlobeAutoRotate');
            if (isGlobeAutoRotating) {
                if (icon) icon.className = 'inline-block transition-transform duration-500 animate-spin';
                if (btn) btn.className = 'flex items-center gap-1.5 rounded-xl border border-white/20 bg-navy-950/85 px-3 py-1.5 text-xs font-bold text-cyan-300 shadow-lg backdrop-blur-md transition hover:bg-navy-900';
            } else {
                if (icon) icon.className = 'inline-block transition-transform duration-500';
                if (btn) btn.className = 'flex items-center gap-1.5 rounded-xl border border-white/20 bg-navy-950/50 px-3 py-1.5 text-xs font-bold text-slate-400 shadow-lg backdrop-blur-md transition hover:bg-navy-900 hover:text-white';
            }
        };

        let selectedShipmentId = null;

        window.selectShipmentRoute = function(point) {
            if (!point) return;
            selectedShipmentId = point.id;
            showGlobeShipmentCard(point);
            updateGlobeData(currentFilterMode || 'ALL');

            const destLat = parseFloat(point.destination_latitude);
            const destLng = parseFloat(point.destination_longitude);
            if (isValidCoord(destLat, destLng)) {
                // Focus camera smoothly on the route
                const midLat = (-6.1018 + destLat) / 2;
                const midLng = (106.8837 + destLng) / 2;
                globeInstance.pointOfView({ lat: midLat, lng: midLng, altitude: 1.8 }, 900);
            }
        };

        window.resetGlobeView = function() {
            if (!globeInstance) return;
            selectedShipmentId = null;
            closeGlobeShipmentCard();
            currentFilterMode = 'ALL';
            ['ALL', 'SEA', 'AIR', 'ROAD'].forEach(m => {
                const btn = document.getElementById(`dashModa-${m}`);
                if (!btn) return;
                if (m === 'ALL') {
                    btn.className = 'dash-moda-btn rounded-lg px-2.5 py-1 font-bold bg-white text-navy-900 shadow-xs ring-1 ring-slate-200';
                } else {
                    btn.className = 'dash-moda-btn rounded-lg px-2.5 py-1 font-medium text-slate-600 hover:text-slate-900';
                }
            });
            updateGlobeData('ALL');
            startVehicleAnimationLoop();
            globeInstance.pointOfView({ lat: -2, lng: 118, altitude: 2.2 }, 1200);
        };

        window.closeGlobeShipmentCard = function() {
            selectedShipmentId = null;
            const card = document.getElementById('globeShipmentCard');
            if (card) card.classList.add('hidden');
            if (globeInstance) {
                updateGlobeData(currentFilterMode || 'ALL');
            }
        };

        window.showGlobeShipmentCard = function(point) {
            if (!point) return;
            const card = document.getElementById('globeShipmentCard');
            if (!card) return;

            document.getElementById('globeCardModeIcon').textContent = point.transport_mode_icon || '🚢';
            document.getElementById('globeCardCarrier').textContent = point.carrier || 'CARRIER';
            document.getElementById('globeCardShipmentNo').textContent = point.shipment_number;
            document.getElementById('globeCardOrigin').textContent = point.origin_city || point.origin || 'Tangerang / Tanjung Priok (ID)';
            document.getElementById('globeCardDestination').textContent = point.destination_label || point.destination_city || 'Destination';
            
            const statusBadge = document.getElementById('globeCardStatus');
            statusBadge.textContent = statusTranslations[point.status] || point.status;
            statusBadge.className = `rounded-full px-2 py-0.5 text-[10px] font-bold ${point.status === 'DELIVERED' ? 'bg-emerald-500/20 text-emerald-300' : (point.delay_status !== 'ON_TIME' ? 'bg-rose-500/20 text-rose-300' : 'bg-cyan-500/20 text-cyan-300')}`;

            document.getElementById('globeCardVehicle').textContent = point.vehicle_name || point.vessel_name || 'Fleet Vehicle';
            document.getElementById('globeCardTrackLink').href = point.tracking_url;

            const progress = point.progress_percent !== undefined ? point.progress_percent : 0;
            const progText = document.getElementById('globeCardProgressText');
            if (progText) progText.textContent = `${progress}%`;
            const progBar = document.getElementById('globeCardProgressBar');
            if (progBar) progBar.style.width = `${progress}%`;
            const etaEl = document.getElementById('globeCardEta');
            if (etaEl) etaEl.textContent = point.eta || '—';

            // Hide any lingering hover tooltips so they don't peek behind the card
            document.querySelectorAll('.vehicle-hover-tooltip, .dest-hover-tooltip').forEach(el => {
                el.style.display = 'none';
            });

            card.classList.remove('hidden');
        };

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

        let vehicleAnimFrame = null;
        let activeMovingVehicles = [];

        function startVehicleAnimationLoop() {
            if (vehicleAnimFrame) {
                cancelAnimationFrame(vehicleAnimFrame);
                vehicleAnimFrame = null;
            }

            const startTime = performance.now();

            function renderFrame(now) {
                if (!globeInstance) return;

                const elapsed = now - startTime;
                const camera = globeInstance.camera ? globeInstance.camera() : null;
                const camPos = camera ? camera.position : null;

                activeMovingVehicles.forEach(veh => {
                    let pos;
                    if (veh.isDelivered) {
                        // Stationary right at destination port
                        pos = veh.trajectory.eval3D(1.0);
                    } else if (veh.isPending) {
                        // Stationary right at origin hub
                        pos = veh.trajectory.eval3D(0.0);
                    } else {
                        // Smooth forward cruising along active route window
                        const cruiseWindow = 0.04;
                        const progressDelta = ((elapsed * veh.speedRate) % cruiseWindow) - (cruiseWindow / 2);
                        const t = Math.max(0.01, Math.min(0.99, veh.baseProgress + progressDelta));
                        pos = veh.trajectory.eval3D(t);
                    }

                    veh.lat = pos.lat;
                    veh.lng = pos.lng;
                    veh.altitude = pos.alt;
                    veh.heading = pos.heading;

                    if (veh.__threeObjHtml) {
                        veh.__threeObjHtml.position.set(pos.x, pos.y, pos.z);

                        if (veh._iconEl) {
                            const rot = veh.mode === 'AIR' ? (pos.heading - 45) : pos.heading;
                            veh._iconEl.style.transform = `rotate(${rot.toFixed(1)}deg)`;
                        }

                        // Curvature test & Selection dimming
                        if (camPos) {
                            const dot = pos.x * camPos.x + pos.y * camPos.y + pos.z * camPos.z;
                            const isFront = dot > -2000;
                            if (selectedShipmentId !== null) {
                                if (veh.point && veh.point.id === selectedShipmentId) {
                                    veh.__threeObjHtml.element.style.opacity = isFront ? '1.0' : '0.25';
                                    veh.__threeObjHtml.element.style.zIndex = '50';
                                } else {
                                    veh.__threeObjHtml.element.style.opacity = isFront ? '0.2' : '0.04';
                                    veh.__threeObjHtml.element.style.zIndex = '10';
                                }
                            } else {
                                veh.__threeObjHtml.element.style.opacity = isFront ? '1' : '0.15';
                                veh.__threeObjHtml.element.style.zIndex = '20';
                            }
                            veh.__threeObjHtml.element.style.pointerEvents = isFront ? 'auto' : 'none';
                        }
                    }
                });

                vehicleAnimFrame = requestAnimationFrame(renderFrame);
            }

            vehicleAnimFrame = requestAnimationFrame(renderFrame);
        }

        function updateGlobeData(mode) {
            if (!globeInstance) return;

            const targetMode = mode || 'ALL';
            const filtered = routePoints.filter(p => targetMode === 'ALL' || p.transport_mode === targetMode);

            // 1. Realistic Corridors Arcs (Continuous Solid Track + Animated Energy Pulse with Active Selection)
            const arcs = [];
            filtered.forEach(p => {
                const waypoints = getRealisticCorridorWaypoints(p);
                if (!waypoints || waypoints.length < 2) return;

                const isAir = p.transport_mode === 'AIR';
                const isRoad = p.transport_mode === 'ROAD';
                const isSelected = (selectedShipmentId !== null && p.id === selectedShipmentId);
                const hasSelection = (selectedShipmentId !== null);

                for (let i = 0; i < waypoints.length - 1; i++) {
                    const w0 = waypoints[i];
                    const w1 = waypoints[i + 1];

                    const startLng = normalizeLng(w0[1]);
                    const endLng = normalizeLng(w1[1]);

                    const dist = haversineDistanceRad(w0[0], startLng, w1[0], endLng);
                    if (dist < 0.0005) continue;

                    let arcAlt = 0.012; // Maritime lane
                    if (isAir) {
                        arcAlt = (p.shipment_number && p.shipment_number.includes('AIR-02')) ? 0.38 : 0.28; // Stratosphere flight arch
                    } else if (isRoad) {
                        arcAlt = 0.003; // Land highway directly on surface
                    } else {
                        // Stagger sea lane altitudes so no two sea arcs collide or Z-fight in 3D
                        arcAlt = 0.010 + ((p.id % 7) * 0.002);
                    }

                    // Colors & strokes according to selection state
                    let solidColor;
                    let pulseColor;
                    let baseStroke;
                    let pulseStroke;
                    let animateTime;

                    if (hasSelection) {
                        if (isSelected) {
                            // Vibrant radiant highlight for active selected route
                            solidColor = isAir ? '#38bdf8' : (isRoad ? '#34d399' : '#2dd4bf');
                            pulseColor = ['#ffffff', isAir ? '#38bdf8' : (isRoad ? '#10b981' : '#00a884')];
                            baseStroke = isAir ? 3.2 : (isRoad ? 3.8 : 3.0);
                            pulseStroke = isAir ? 4.5 : (isRoad ? 4.8 : 4.0);
                            animateTime = 1400; // faster energetic pulse
                        } else {
                            // Dimmed non-selected routes to keep focus clean
                            solidColor = 'rgba(148, 163, 184, 0.08)';
                            pulseColor = 'rgba(148, 163, 184, 0.02)';
                            baseStroke = 0.6;
                            pulseStroke = 0.6;
                            animateTime = 0; // stop pulse for dimmed routes
                        }
                    } else {
                        // Standard balanced view
                        solidColor = isAir
                            ? 'rgba(56, 189, 248, 0.55)'
                            : (isRoad ? 'rgba(52, 211, 153, 0.85)' : 'rgba(45, 212, 191, 0.55)');

                        pulseColor = isAir
                            ? ['#e0f2fe', '#0284c7']
                            : (isRoad ? ['#d1fae5', '#059669'] : ['#ccfbf1', '#0f766e']);

                        baseStroke = isAir ? 1.6 : (isRoad ? 2.0 : 1.3);
                        pulseStroke = isAir ? 2.5 : (isRoad ? 2.8 : 2.2);
                        animateTime = 2200;
                    }

                    // Track 1: Solid continuous base track
                    arcs.push({
                        startLat: w0[0],
                        startLng: startLng,
                        endLat: w1[0],
                        endLng: endLng,
                        color: solidColor,
                        altitude: arcAlt,
                        stroke: baseStroke,
                        dashLength: 1.0,
                        dashGap: 0,
                        dashAnimateTime: 0,
                        point: p
                    });

                    // Track 2: Animated luminous pulse beam
                    if (!hasSelection || isSelected) {
                        arcs.push({
                            startLat: w0[0],
                            startLng: startLng,
                            endLat: w1[0],
                            endLng: endLng,
                            color: pulseColor,
                            altitude: arcAlt,
                            stroke: pulseStroke,
                            dashLength: 0.32,
                            dashGap: 0.68,
                            dashAnimateTime: animateTime,
                            point: p
                        });
                    }
                }
            });

            globeInstance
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
                .arcLabel(d => `
                    <div style="background: rgba(7, 26, 45, 0.95); border: 1px solid rgba(56, 189, 248, 0.4); padding: 10px 14px; border-radius: 12px; color: #fff; font-family: 'DM Sans', sans-serif; box-shadow: 0 10px 25px rgba(0,0,0,0.5); min-width: 220px; text-align: left;">
                        <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 4px; margin-bottom: 6px;">
                            <span style="font-size: 10px; font-weight: 800; text-transform: uppercase; color: #38bdf8;">${safeText(d.point.transport_mode)} · ${safeText(d.point.carrier)}</span>
                            <span style="font-size: 14px;">${d.point.transport_mode_icon || '🚢'}</span>
                        </div>
                        <div style="font-size: 14px; font-weight: 800; color: #fff; font-family: monospace;">${safeText(d.point.shipment_number)}</div>
                        <div style="font-size: 12px; color: #cbd5e1; margin-top: 4px;">📍 ${safeText(d.point.origin_city || 'Jakarta')} ➔ <strong style="color: #67e8f9;">${safeText(d.point.destination_label)}</strong></div>
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 6px; font-size: 11px;">
                            <span style="color: #94a3b8;">${safeText(d.point.vehicle_name)}</span>
                            <span style="color: #34d399; font-weight: 700;">${statusTranslations[d.point.status] || d.point.status}</span>
                        </div>
                    </div>
                `)
                .onArcClick(d => {
                    selectShipmentRoute(d.point);
                });

            // 2. Sonar Rings on Hubs (Jakarta Origin & Global Destination Ports)
            const rings = [
                { lat: -6.1018, lng: 106.8837, maxR: 4.8, propSpeed: 2.2, repeatPeriod: 1200, color: '#10b981' }
            ];
            const addedRingKeys = new Set(['-6.1018,106.8837']);

            filtered.forEach(p => {
                const destLat = parseFloat(p.destination_latitude);
                const destLng = parseFloat(p.destination_longitude);
                if (isValidCoord(destLat, destLng)) {
                    const key = `${destLat.toFixed(4)},${destLng.toFixed(4)}`;
                    if (!addedRingKeys.has(key)) {
                        addedRingKeys.add(key);
                        rings.push({
                            lat: destLat,
                            lng: destLng,
                            maxR: 3.2,
                            propSpeed: 1.6,
                            repeatPeriod: 1600,
                            color: p.transport_mode === 'AIR' ? '#38bdf8' : (p.transport_mode === 'ROAD' ? '#34d399' : '#00a884')
                        });
                    }
                }
            });

            globeInstance
                .ringsData(rings)
                .ringAltitude(0.001)
                .ringColor(d => d.color)
                .ringMaxRadius(d => d.maxR)
                .ringPropagationSpeed(d => d.propSpeed)
                .ringRepeatPeriod(d => d.repeatPeriod);

            // 2b. 3D Surface Beacon Dots on Globe Geometry
            const surfaceDots = [
                { lat: -6.1018, lng: 106.8837, color: '#10b981', radius: 0.45 }
            ];
            filtered.forEach(p => {
                const dLat = parseFloat(p.destination_latitude);
                const dLng = parseFloat(p.destination_longitude);
                if (isValidCoord(dLat, dLng)) {
                    surfaceDots.push({
                        lat: dLat,
                        lng: dLng,
                        color: p.transport_mode === 'AIR' ? '#38bdf8' : (p.transport_mode === 'ROAD' ? '#34d399' : '#00a884'),
                        radius: 0.35
                    });
                }
            });

            globeInstance
                .pointsData(surfaceDots)
                .pointLat('lat')
                .pointLng('lng')
                .pointAltitude(0.002)
                .pointColor('color')
                .pointRadius('radius')
                .pointResolution(24);

            // 3. HTML Surface Markers (Origin Hub, Global Destination Pins & Dynamic Moving Vehicles)
            const markers = [
                {
                    lat: -6.1018,
                    lng: 106.8837,
                    altitude: 0,
                    type: 'hub',
                    title: 'PT Mayora Indah Tbk Global Trade Hub'
                }
            ];

            const addedDestMarkers = new Set();
            activeMovingVehicles = [];

            filtered.forEach((p, idx) => {
                const eLat = parseFloat(p.destination_latitude);
                const eLng = parseFloat(p.destination_longitude);

                // Global Destination Surface Pin (Asia, Europe, Middle East, Americas, Australia, Africa)
                if (isValidCoord(eLat, eLng)) {
                    const key = `${eLat.toFixed(3)},${eLng.toFixed(3)}`;
                    if (!addedDestMarkers.has(key)) {
                        addedDestMarkers.add(key);
                        markers.push({
                            lat: eLat,
                            lng: eLng,
                            altitude: 0,
                            type: 'destination',
                            title: p.destination_label || p.destination || 'Destination Port',
                            point: p
                        });
                    }
                }

                // Active Dynamic Moving Vehicle along Realistic Trajectory
                const waypoints = getRealisticCorridorWaypoints(p);
                if (waypoints && waypoints.length >= 2) {
                    let shipArcAlt = 0.010 + ((p.id % 7) * 0.002);
                    if (p.transport_mode === 'AIR') {
                        shipArcAlt = (p.shipment_number && p.shipment_number.includes('AIR-02')) ? 0.38 : 0.28;
                    } else if (p.transport_mode === 'ROAD') {
                        shipArcAlt = 0.003;
                    }
                    const trajectory = createRouteTrajectory(waypoints, p.transport_mode, shipArcAlt);
                    const isAir = p.transport_mode === 'AIR';
                    const isRoad = p.transport_mode === 'ROAD';
                    const isDelivered = !!p.is_delivered || p.status === 'DELIVERED';
                    const isPending = !!p.is_pending;
                    const isTransit = !isDelivered && !isPending;
                    const baseProgress = isDelivered ? 1.0 : (isPending ? (0.025 + ((idx * 0.015) % 0.045)) : ((p.progress_percent || 50) / 100.0));

                    const speedRate = isAir ? 0.000075 : (isRoad ? 0.000055 : 0.000038);
                    const initialPos = trajectory.eval3D(baseProgress);
                    const vIcon = isAir ? '✈️' : (isRoad ? '🚛' : '🚢');

                    const vehicle = {
                        type: 'moving_vehicle',
                        mode: p.transport_mode,
                        icon: vIcon,
                        title: p.shipment_number,
                        carrier: p.carrier || 'Fleet',
                        point: p,
                        trajectory,
                        isDelivered,
                        isPending,
                        isTransit,
                        baseProgress,
                        speedRate,
                        phaseOffset: ((idx * 0.17 + 0.15) % 1.0),
                        lat: initialPos.lat,
                        lng: initialPos.lng,
                        altitude: initialPos.alt,
                        heading: initialPos.heading
                    };

                    activeMovingVehicles.push(vehicle);
                    markers.push(vehicle);
                }
            });

            globeInstance
                .htmlElementsData(markers)
                .htmlLat(d => d.lat)
                .htmlLng(d => d.lng)
                .htmlAltitude(d => d.altitude || 0)
                .htmlTransitionDuration(0)
                .htmlElement(d => {
                    const el = document.createElement('div');
                    el.style.pointerEvents = 'auto';
                    el.style.cursor = 'pointer';

                    if (d.type === 'hub') {
                        el.className = 'globe-origin-marker';
                        el.innerHTML = `
                            <div style="cursor: pointer; text-align: center; transform: translate(-50%, -100%); pointer-events: auto;">
                                <div style="display: inline-flex; align-items: center; gap: 4px; background: rgba(6, 78, 59, 0.95); border: 1.5px solid #10b981; padding: 2px 7px; border-radius: 20px; color: #6ee7b7; font-size: 10px; font-weight: 800; box-shadow: 0 4px 15px rgba(16, 185, 129, 0.4); backdrop-filter: blur(4px);">
                                    <span>🏭</span>
                                    <span>MAYORA HUB</span>
                                </div>
                                <div style="display: flex; flex-direction: column; align-items: center; margin-top: 1px;">
                                    <div style="width: 1.5px; height: 5px; background: #10b981;"></div>
                                    <div style="width: 5px; height: 5px; background: #fff; border: 1.5px solid #10b981; border-radius: 50%; box-shadow: 0 0 6px #10b981;"></div>
                                </div>
                            </div>
                        `;
                    } else if (d.type === 'destination') {
                        el.className = 'globe-dest-marker';
                        const isSelected = (selectedShipmentId !== null && d.point && d.point.id === selectedShipmentId);
                        const hasSelection = (selectedShipmentId !== null);

                        el.style.opacity = hasSelection ? (isSelected ? '1.0' : '0.35') : '1.0';
                        el.style.zIndex = isSelected ? '50' : '20';

                        el.innerHTML = `
                            <div class="dest-token-wrapper" style="position: relative; cursor: pointer; transform: translate(-50%, -100%); pointer-events: auto;">
                                <!-- Minimalist Beacon Pin -->
                                <div class="dest-beacon-dot" style="display: flex; align-items: center; justify-content: center; width: 14px; height: 14px; border-radius: 50%; background: rgba(15, 23, 42, 0.92); border: 2px solid #38bdf8; box-shadow: 0 0 10px #38bdf8; margin: 0 auto; transition: transform 0.2s ease;">
                                    <div style="width: 4px; height: 4px; border-radius: 50%; background: #fff;"></div>
                                </div>
                                <div style="width: 1.5px; height: 5px; background: #38bdf8; margin: 0 auto;"></div>

                                <!-- Tooltip only visible on hover or when selected -->
                                <div class="dest-hover-tooltip" style="display: ${isSelected ? 'block' : 'none'}; position: absolute; bottom: 24px; left: 50%; transform: translateX(-50%); background: rgba(15, 23, 42, 0.95); border: 1.5px solid #38bdf8; border-radius: 12px; padding: 4px 10px; color: #7dd3fc; font-size: 11px; font-weight: 700; box-shadow: 0 8px 24px rgba(0,0,0,0.7), 0 0 12px rgba(56, 189, 248, 0.4); backdrop-filter: blur(4px); white-space: nowrap; pointer-events: none; z-index: 60;">
                                    <span>📍 ${safeText(d.title)}</span>
                                </div>
                            </div>
                        `;

                        const tooltipEl = el.querySelector('.dest-hover-tooltip');
                        const beaconEl = el.querySelector('.dest-beacon-dot');

                        el.addEventListener('mouseenter', () => {
                            if (tooltipEl) tooltipEl.style.display = 'block';
                            if (beaconEl) beaconEl.style.transform = 'scale(1.35)';
                        });
                        el.addEventListener('mouseleave', () => {
                            if (!isSelected && tooltipEl) tooltipEl.style.display = 'none';
                            if (beaconEl) beaconEl.style.transform = 'scale(1)';
                        });

                        el.onclick = (e) => {
                            e.stopPropagation();
                            if (d.point) selectShipmentRoute(d.point);
                        };
                    } else if (d.type === 'moving_vehicle') {
                        el.className = 'globe-moving-vehicle';
                        const isAir = d.mode === 'AIR';
                        const isRoad = d.mode === 'ROAD';
                        const isDelivered = !!d.isDelivered;
                        const isPending = !!d.isPending;
                        const isTransit = !isDelivered && !isPending;
                        const progress = d.point.progress_percent !== undefined ? d.point.progress_percent : 50;

                        const bg = isAir ? 'rgba(2, 132, 199, 0.95)' : (isRoad ? 'rgba(5, 150, 105, 0.95)' : 'rgba(0, 168, 132, 0.95)');
                        const border = isAir ? '#7dd3fc' : (isRoad ? '#6ee7b7' : '#5eead4');
                        const glowColor = isAir ? '#38bdf8' : (isRoad ? '#34d399' : '#14b8a6');
                        const rot = isAir ? (d.heading - 45) : d.heading;
                        const isSelected = (selectedShipmentId !== null && d.point && d.point.id === selectedShipmentId);

                        let badgeText = `${progress}%`;
                        let badgeBg = 'background: rgba(14, 165, 233, 0.25); color: #7dd3fc; border: 1px solid rgba(56, 189, 248, 0.4);';
                        if (isDelivered) {
                            badgeText = '✓ Tiba';
                            badgeBg = 'background: rgba(16, 185, 129, 0.25); color: #6ee7b7; border: 1px solid rgba(16, 185, 129, 0.4);';
                        } else if (isPending) {
                            badgeText = '🏭 Siap';
                            badgeBg = 'background: rgba(148, 163, 184, 0.25); color: #cbd5e1; border: 1px solid rgba(148, 163, 184, 0.4);';
                        }

                        el.innerHTML = `
                            <div class="vehicle-token-wrapper" style="position: relative; cursor: pointer; transform: translate(-50%, -50%); pointer-events: auto; user-select: none; text-align: center;">
                                <!-- Compact Circular Token with Tangent Heading -->
                                <div class="vehicle-circle-pill" style="display: flex; align-items: center; justify-content: center; width: 28px; height: 28px; border-radius: 50%; background: ${bg}; border: 2px solid ${border}; box-shadow: 0 4px 14px rgba(0,0,0,0.6), 0 0 10px ${glowColor}; backdrop-filter: blur(4px); transition: transform 0.2s cubic-bezier(0.34, 1.56, 0.64, 1), box-shadow 0.2s ease; margin: 0 auto;">
                                    <span class="vehicle-heading-icon" style="display: inline-block; transform: rotate(${rot.toFixed(1)}deg); font-size: 14px; line-height: 1; transition: transform 0.1s linear;">${d.icon}</span>
                                </div>
                                <!-- Mini Lifecycle Status Badge -->
                                <div style="margin-top: 2px; display: ${isSelected || !isPending ? 'inline-block' : 'none'}; padding: 1px 4px; border-radius: 4px; font-size: 8px; font-weight: 800; font-family: monospace; white-space: nowrap; ${badgeBg}">
                                    ${badgeText}
                                </div>

                                <!-- Tooltip only visible on hover or when selected -->
                                <div class="vehicle-hover-tooltip" style="display: ${isSelected ? 'block' : 'none'}; position: absolute; bottom: 42px; left: 50%; transform: translateX(-50%); background: rgba(7, 26, 45, 0.96); border: 1.5px solid ${border}; border-radius: 12px; padding: 6px 12px; color: #fff; font-family: 'DM Sans', sans-serif; box-shadow: 0 10px 25px rgba(0,0,0,0.7), 0 0 12px ${glowColor}; backdrop-filter: blur(6px); white-space: nowrap; pointer-events: none; z-index: 60; text-align: left; min-width: 170px;">
                                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px; border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 3px; margin-bottom: 3px;">
                                        <span style="font-size: 9px; font-weight: 800; text-transform: uppercase; color: ${glowColor};">${safeText(d.mode)} · ${safeText(d.carrier)}</span>
                                        <span style="font-size: 11px;">${d.icon}</span>
                                    </div>
                                    <div style="font-size: 11px; font-weight: 800; font-family: monospace; color: #fff;">${safeText(d.title)}</div>
                                    <div style="font-size: 10px; color: #cbd5e1; margin-top: 2px;">📍 ➔ <strong style="color: #67e8f9;">${safeText(d.point.destination_label)}</strong></div>
                                    <div style="margin-top: 4px; padding-top: 3px; border-top: 1px solid rgba(255,255,255,0.1); display: flex; justify-content: space-between; font-size: 9px; color: #94a3b8;">
                                        <span>Progres: <strong style="color: #6ee7b7;">${progress}%</strong></span>
                                        <span>ETA: <strong style="color: #cbd5e1;">${safeText(d.point.eta || '—')}</strong></span>
                                    </div>
                                </div>
                            </div>
                        `;

                        // Cache icon element for high-performance heading rotation
                        d._iconEl = el.querySelector('.vehicle-heading-icon');
                        const tooltipEl = el.querySelector('.vehicle-hover-tooltip');
                        const pillEl = el.querySelector('.vehicle-circle-pill');

                        el.addEventListener('mouseenter', () => {
                            if (tooltipEl) tooltipEl.style.display = 'block';
                            if (pillEl) pillEl.style.transform = 'scale(1.25)';
                        });
                        el.addEventListener('mouseleave', () => {
                            if (!isSelected && tooltipEl) tooltipEl.style.display = 'none';
                            if (pillEl) pillEl.style.transform = 'scale(1)';
                        });

                        el.onclick = (e) => {
                            e.stopPropagation();
                            if (d.point) selectShipmentRoute(d.point);
                        };
                    }
                    return el;
                });

            // Start live animation loop for moving vehicles
            startVehicleAnimationLoop();
        }

        // Interactive highlight synchronization with table rows
        document.querySelectorAll('.shipment-table-row').forEach(row => {
            const sid = parseInt(row.getAttribute('data-shipment-id'), 10);
            if (!sid) return;

            row.addEventListener('mouseenter', () => {
                if (currentViewMode === '2D') {
                    highlight2DRoute(sid, true);
                } else if (currentViewMode === '3D') {
                    const pt = routePoints.find(p => p.id === sid);
                    if (pt) selectShipmentRoute(pt);
                }
            });

            row.addEventListener('mouseleave', () => {
                if (currentViewMode === '2D' && active2DShipmentId === sid) {
                    highlight2DRoute(sid, false);
                } else if (currentViewMode === '3D' && selectedShipmentId === sid) {
                    closeGlobeShipmentCard();
                }
            });

            row.addEventListener('click', (e) => {
                if (e.target.closest('a')) return; // Allow direct link navigation
                if (currentViewMode === '2D') {
                    highlight2DRoute(sid, true);
                } else if (currentViewMode === '3D') {
                    const pt = routePoints.find(p => p.id === sid);
                    if (pt) selectShipmentRoute(pt);
                }
            });
        });

        // Auto-restore saved view mode or default to 2D
        try {
            const savedView = localStorage.getItem('cargotrace_dashboard_view');
            if (savedView === '3D') {
                setTimeout(() => {
                    switchDashboardView('3D');
                }, 150);
            } else {
                start2DVehicleAnimationLoop();
            }
        } catch (e) {
            start2DVehicleAnimationLoop();
        }
    </script>
@endpush
