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
        .globe-moving-vehicle,
        .globe-vehicle-marker,
        .globe-dest-marker,
        .globe-origin-marker {
            pointer-events: none;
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
<div class="space-y-4 sm:space-y-5 p-3.5 sm:p-5 md:p-8">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h2 class="text-xl sm:text-2xl font-bold text-[#2A2A2A]">{{ __('messages.dashboard.overview_title') }}</h2>
            <p class="mt-1 text-xs sm:text-sm text-[#5C5457]">{{ __('messages.dashboard.overview_subtitle') }}</p>
        </div>
        <a href="{{ route('shipments.index') }}" class="w-full sm:w-auto text-center rounded-lg bg-[#7D1530] px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-[#5B0E20] border-b-2 border-[#C9A24B] transition">{{ __('messages.dashboard.view_shipments') }}</a>
    </div>

    <section class="grid grid-cols-2 gap-3 xl:grid-cols-5">
        @foreach([
            [__('messages.dashboard.stats.total_shipments'), $dashboard['total_shipments'], 'package', 'bg-[#FAF2F4] text-[#5B0E20] border border-[#C9A24B]/40'],
            [__('messages.dashboard.stats.in_transit'), $dashboard['in_transit'], 'truck', 'bg-[#FBF6EA] text-[#5B0E20] border border-[#B8963E]/40'],
            [__('messages.dashboard.stats.delivered'), $dashboard['delivered'], 'check-circle', 'bg-emerald-50 text-emerald-800 border border-emerald-200'],
            [__('messages.dashboard.stats.delayed'), $dashboard['delayed'], 'clock', 'bg-amber-50 text-amber-800 border border-amber-200'],
            [__('messages.dashboard.stats.open_exceptions'), $dashboard['open_exceptions'], 'alert-triangle', 'bg-rose-50 text-rose-800 border border-rose-200']
        ] as [$label, $value, $icon, $color])
            <article class="rounded-xl border border-[#E8DFE1] border-t-2 border-t-[#B8963E]/70 bg-white p-4 shadow-sm md:p-5">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-semibold text-[#5C5457] md:text-sm">{{ $label }}</p>
                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full {{ $color }}">
                        <x-icon :name="$icon" class="h-4 w-4" />
                    </span>
                </div>
                <p class="mt-3 text-2xl font-bold text-[#2A2A2A] md:text-3xl">{{ number_format($value) }}</p>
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
        <article class="relative rounded-xl border border-slate-200 bg-white p-3.5 sm:p-5 shadow-sm xl:col-span-8">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="font-bold text-slate-900">{{ __('messages.dashboard.map.title') }}</h3>
                    <p class="text-xs text-slate-500">{{ __('messages.dashboard.map.sub') }}</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <!-- 2D vs Satellite HD vs 3D Globe Toggle Switcher -->
                    <div class="inline-flex flex-wrap items-center rounded-xl border border-slate-200 bg-slate-100 p-1 text-[11px] sm:text-xs shadow-inner">
                        <button type="button" id="btnDashMap2D" onclick="switchDashboardView('2D')"
                                title="{{ __('messages.dashboard.map.view_2d_title') }}"
                                class="map-view-btn flex items-center gap-1.5 rounded-lg px-2.5 sm:px-3 py-1 font-bold bg-white text-navy-950 shadow-xs transition cursor-pointer">
                            <x-icon name="map" class="h-3.5 w-3.5" />
                            <span>{{ __('messages.dashboard.map.view_2d') }}</span>
                        </button>
                        <button type="button" id="btnDashMapSat" onclick="switchDashboardView('SATELLITE')"
                                title="{{ __('messages.dashboard.map.view_satellite_title') }}"
                                class="map-view-btn flex items-center gap-1.5 rounded-lg px-2.5 sm:px-3 py-1 font-semibold text-slate-600 hover:text-slate-900 transition cursor-pointer">
                            <x-icon name="satellite" class="h-3.5 w-3.5" />
                            <span>{{ __('messages.dashboard.map.view_satellite') }}</span>
                        </button>
                        <button type="button" id="btnDashMap3D" onclick="switchDashboardView('3D')"
                                title="{{ __('messages.dashboard.map.view_3d_title') }}"
                                class="map-view-btn flex items-center gap-1.5 rounded-lg px-2.5 sm:px-3 py-1 font-semibold text-slate-600 hover:text-slate-900 transition cursor-pointer">
                            <x-icon name="globe" class="h-3.5 w-3.5" />
                            <span>{{ __('messages.dashboard.map.view_3d') }}</span>
                            <span class="rounded bg-teal-500/20 px-1.5 py-0.5 text-[9px] font-black text-teal-700 uppercase">3D</span>
                        </button>
                    </div>

                    <!-- Filter Moda Bar -->
                    <div class="flex flex-wrap items-center gap-1 rounded-xl border border-slate-200 bg-slate-50 p-1 text-[11px] sm:text-xs">
                        <button type="button" onclick="filterDashboardModa('ALL')" id="dashModa-ALL"
                                class="dash-moda-btn inline-flex items-center gap-1 rounded-lg px-2 sm:px-2.5 py-1 font-bold bg-white text-navy-900 shadow-xs">
                            <x-icon name="globe" class="h-3.5 w-3.5" />
                            <span>{{ __('messages.dashboard.map.filter_all') }}</span>
                        </button>
                        <button type="button" onclick="filterDashboardModa('SEA')" id="dashModa-SEA"
                                class="dash-moda-btn inline-flex items-center gap-1 rounded-lg px-2 sm:px-2.5 py-1 font-medium text-slate-600 hover:text-slate-900">
                            <x-icon name="ship" class="h-3.5 w-3.5" />
                            <span>{{ __('messages.dashboard.map.filter_sea') }}</span>
                        </button>
                        <button type="button" onclick="filterDashboardModa('ROAD')" id="dashModa-ROAD"
                            class="dash-moda-btn inline-flex items-center gap-1 rounded-lg px-2 sm:px-2.5 py-1 font-medium text-slate-600 hover:text-slate-900">
                            <x-icon name="truck" class="h-3.5 w-3.5" />
                            <span>{{ __('messages.dashboard.map.filter_road') }}</span>
                        </button>
                    </div>

                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                        Live
                    </span>
                </div>
            </div>
            <div class="ct-map-stage h-[340px] sm:h-96 md:h-[440px] w-full rounded-xl">
                <!-- 2D Leaflet Flat Map -->
                <div id="shipmentMap" class="ct-map-layer ct-map-layer-active h-[340px] sm:h-96 md:h-[440px] w-full overflow-hidden rounded-xl border border-slate-200"></div>

                <!-- 3D Globe Container (Globe.gl) -->
                <div id="globe3dContainer" class="ct-map-layer ct-map-layer-inactive h-[340px] sm:h-96 md:h-[440px] w-full overflow-hidden rounded-xl border border-slate-800 bg-[#040d1a]">
                    <!-- Dedicated WebGL Canvas Mount (Globe.gl renders strictly inside here) -->
                    <div id="globeCanvasMount" class="ct-globe-mount isolate z-0"></div>

                    <!-- Globe Controls in Top-Right (z-30 ensures permanently visible & clickable above 3D canvas) -->
                    <div class="pointer-events-auto absolute top-2.5 right-2.5 sm:top-3 sm:right-3 z-30 flex items-center gap-1.5 sm:gap-2">
                        <div class="hidden sm:flex items-center gap-1.5 rounded-full border border-white/20 bg-black/65 px-3.5 py-1.5 text-xs text-white/90 shadow-xl backdrop-blur-md select-none font-medium">
                            <x-icon name="mouse-pointer" class="h-3.5 w-3.5 text-cyan-300" />
                            <span>Drag untuk putar bola dunia • Scroll untuk zoom</span>
                        </div>
                        <button type="button" id="btnGlobeAutoRotate" onclick="toggleGlobeAutoRotate()"
                                title="{{ __('messages.dashboard.map.auto_rotate') }}"
                                class="flex items-center gap-1 sm:gap-1.5 rounded-xl border border-white/20 bg-navy-950/90 px-2.5 py-1 sm:px-3 sm:py-1.5 text-[11px] sm:text-xs font-bold text-cyan-300 shadow-xl backdrop-blur-md transition hover:bg-navy-900 cursor-pointer">
                            <span id="globeAutoRotateIcon" class="inline-flex items-center transition-transform duration-500 animate-spin"><x-icon name="refresh-cw" class="h-3.5 w-3.5" /></span>
                            <span id="globeAutoRotateText">{{ __('messages.dashboard.map.auto_rotate') }}</span>
                        </button>
                        <button type="button" id="btnGlobeResetView" onclick="resetGlobeView()"
                                title="{{ __('messages.dashboard.map.reset_view') }}"
                                class="flex items-center gap-1 sm:gap-1.5 rounded-xl border border-white/20 bg-navy-950/90 px-2.5 py-1 sm:px-3 sm:py-1.5 text-[11px] sm:text-xs font-bold text-slate-200 shadow-xl backdrop-blur-md transition hover:bg-navy-900 hover:text-white cursor-pointer">
                            <x-icon name="target" class="h-3.5 w-3.5 text-[#DFC57B]" />
                            <span>{{ __('messages.dashboard.map.reset_view') }}</span>
                        </button>
                    </div>

                    <!-- Globe Legend in Bottom-Left -->
                    <div class="pointer-events-none absolute bottom-2.5 left-2.5 sm:bottom-3 sm:left-3 z-20 flex flex-wrap items-center gap-2 rounded-xl border border-white/10 bg-navy-950/85 px-2.5 py-1 sm:px-3 sm:py-1.5 text-[11px] sm:text-xs text-slate-300 shadow-xl backdrop-blur-md">
                        <span class="flex items-center gap-1 font-bold text-emerald-300">
                            <span class="h-2 w-2 rounded-full bg-emerald-400 animate-ping"></span>
                            <span>Mayora Hub (ID)</span>
                        </span>
                        <span class="text-white/20">|</span>
                        <span class="flex items-center gap-2 text-[11px]">
                            <span class="inline-flex items-center gap-1"><span class="h-2 w-2.5 rounded-xs bg-[#1d4ed8]"></span> <x-icon name="ship" class="h-3.5 w-3.5 text-blue-300" /></span>
                            <span class="inline-flex items-center gap-1"><span class="h-2 w-2.5 rounded-xs bg-[#10b981]"></span> <x-icon name="truck" class="h-3.5 w-3.5 text-emerald-300" /></span>
                        </span>
                        <span class="text-white/20 hidden md:inline">|</span>
                        <span class="text-[11px] text-slate-400 hidden md:inline">{{ __('messages.dashboard.map.globe_hint') }}</span>
                    </div>

                    <!-- Floating Interactive Shipment Card on 3D Globe -->
                    <div id="globeShipmentCard" style="z-index: 9999;" class="hidden pointer-events-auto absolute top-12 left-2.5 right-2.5 sm:top-3 sm:left-3 sm:right-auto sm:w-[300px] sm:max-w-[320px] max-h-[calc(100%-6.25rem)] sm:max-h-[calc(100%-4rem)] overflow-y-auto rounded-2xl border border-cyan-400/40 bg-navy-950/95 p-3 sm:p-4 text-white shadow-2xl backdrop-blur-md transition-all">
                        <div class="flex items-start justify-between gap-3 border-b border-white/10 pb-2">
                            <div class="flex items-center gap-2 min-w-0">
                                <span id="globeCardModeIcon" class="inline-flex items-center justify-center text-cyan-300 shrink-0"><x-icon name="ship" class="h-5 w-5" /></span>
                                <div class="min-w-0 truncate">
                                    <span id="globeCardCarrier" class="rounded bg-white/10 px-2 py-0.5 text-[10px] font-bold text-cyan-300 font-mono">CARRIER</span>
                                    <h4 id="globeCardShipmentNo" class="text-sm font-black text-white truncate">CT-SHIPMENT</h4>
                                </div>
                            </div>
                            <button type="button" onclick="closeGlobeShipmentCard()" class="rounded-lg p-1 text-slate-400 hover:bg-white/10 hover:text-white cursor-pointer shrink-0">
                                <x-icon name="x" class="h-4 w-4" />
                            </button>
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
                        <a href="{{ $item['url'] ?? '#' }}" target="_blank" rel="noopener noreferrer"
                           class="group flex items-start gap-3 rounded-xl border border-slate-200/80 bg-slate-50 p-2.5 hover:border-[#7D1530]/40 hover:bg-[#FAF2F4]/60 transition">
                            <img src="{{ $item['image'] ?? asset('images/news-fallback.svg') }}"
                                 referrerpolicy="no-referrer"
                                 onerror="this.onerror=null;this.src='{{ asset('images/news-fallback.svg') }}'"
                                 alt="{{ $item['title'] ?? 'Shipping news' }}"
                                 class="h-16 w-24 shrink-0 rounded-lg object-cover border border-slate-200 bg-slate-200 transition duration-300 group-hover:scale-[1.03]">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-1.5 text-[10px]">
                                    <span class="rounded bg-[#7D1530]/10 px-1.5 py-0.5 font-bold text-[#7D1530]">
                                        {{ $item['source']['name'] ?? 'Industry source' }}
                                    </span>
                                    @if(!empty($item['published_at']))
                                        <span class="text-slate-400">{{ $item['published_at'] }}</span>
                                    @endif
                                </div>
                                <span class="mt-1 line-clamp-2 block text-xs font-semibold leading-snug text-slate-800 group-hover:text-[#7D1530]">
                                    {{ $item['title'] ?? 'Shipping industry update' }}
                                </span>
                                <span class="mt-1 inline-flex items-center gap-1 text-[10px] font-semibold text-[#7D1530]">
                                    {{ parse_url($item['url'] ?? '', PHP_URL_HOST) ?: 'Official Site' }} ↗
                                </span>
                            </div>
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

    @if(auth()->user()->isAdmin() && isset($recentOperatorActivities))
        <section class="overflow-hidden rounded-xl border border-indigo-200/80 bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 bg-indigo-50/40 px-5 py-4">
                <div>
                    <h3 class="inline-flex items-center gap-2 font-bold text-slate-900">
                        <x-icon name="shield" class="h-4 w-4 text-[#7D1530]" />
                        <span>Pantauan Aktivitas Operator Terbaru</span>
                    </h3>
                    <p class="text-xs text-slate-500">Menampilkan aksi konfirmasi pesanan, pembaruan shipment, dan input timeline terbaru yang dikerjakan Operator.</p>
                </div>
                <a href="{{ route('admin.oversight') }}" class="rounded-lg bg-navy-900 px-3.5 py-2 text-xs font-bold text-white border-b-2 border-[#C9A24B] shadow-xs transition hover:bg-navy-800">
                    Buka Pusat Pengawasan →
                </a>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse($recentOperatorActivities as $act)
                    <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-3 text-xs hover:bg-slate-50">
                        <div class="flex items-start gap-3 min-w-0 flex-1">
                            <span class="inline-flex items-center gap-1 shrink-0 rounded-full border px-2.5 py-0.5 text-[11px] font-bold {{ $act['action_badge'] }}">
                                <x-icon :name="$act['action_icon'] ?? 'edit'" class="h-3 w-3" />
                                <span>{{ $act['action_label'] }}</span>
                            </span>
                            <div class="min-w-0">
                                <p class="font-semibold text-slate-800">{{ $act['operator_name'] }}</p>
                                <p class="text-slate-600">{{ $act['summary'] }}</p>
                            </div>
                        </div>
                        <div class="shrink-0 text-right font-mono text-[11px] text-slate-400">
                            <div>{{ $act['created_at'] }}</div>
                            @if($act['target_url'])
                                <a href="{{ $act['target_url'] }}" class="font-bold text-ocean-600 hover:underline">{{ $act['target_label'] }}</a>
                            @else
                                <span class="font-bold text-slate-600">{{ $act['target_label'] }}</span>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="px-5 py-6 text-center text-xs text-slate-500">Belum ada aktivitas operator tercatat.</div>
                @endforelse
            </div>
        </section>
    @endif
</div>
@endsection

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    @include('partials.registered-places-script')
    <script>
        const statusData = @json($statusBreakdown);
        const carrierData = @json($carrierBreakdown);
        const routePoints = @json($routePoints);
        const statusTranslations = @json(__('messages.statuses'));
        const transportCallouts = @json(__('messages.transport_modes.callouts'));
        const palette = ['#7D1530', '#B8963E', '#5B0E20', '#9A213F', '#C9A24B', '#736568'];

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

        const mapMaxZoom = {{ (int) config('services.maps.max_zoom', 20) }};
        const satNativeZoom = {{ (int) config('services.maps.satellite_native_max_zoom', 19) }};

        const map = L.map('shipmentMap', {
            zoomControl: true,
            minZoom: 2,
            maxZoom: mapMaxZoom,
            worldCopyJump: false,
            maxBounds: [[-82, -135], [84, 290]],
            maxBoundsViscosity: 0.95
        }).setView([10, 85], 2);
        
        const tileWorldBounds = [[-85.0511, -540], [85.0511, 540]];

        // Clean Basemap (Esri World Street Map - Seamless Pacific Wrapping)
        const streetTiles = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}', {
            attribution: 'Tiles &copy; Esri',
            maxNativeZoom: 17,
            maxZoom: mapMaxZoom,
            noWrap: false,
            bounds: tileWorldBounds
        }).addTo(map);

        const voyagerTiles = L.tileLayer('https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png', {
            attribution: '&copy; CARTO &copy; OpenStreetMap',
            subdomains: 'abcd',
            maxNativeZoom: 19,
            maxZoom: mapMaxZoom,
            noWrap: false,
            bounds: tileWorldBounds
        });

        const osmTiles = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors',
            maxNativeZoom: 19,
            maxZoom: mapMaxZoom,
            noWrap: false,
            bounds: tileWorldBounds
        });

        const satelliteTiles = L.tileLayer(@json(config('services.maps.satellite_tile_url')), {
            attribution: 'Tiles &copy; Esri &mdash; Source: Esri, Maxar, Earthstar Geographics',
            maxNativeZoom: satNativeZoom,
            maxZoom: mapMaxZoom,
            noWrap: false,
            bounds: tileWorldBounds
        });

        const satelliteLabels = L.tileLayer(@json(config('services.maps.satellite_labels_url')), {
            attribution: '&copy; CARTO',
            subdomains: 'abcd',
            maxNativeZoom: 19,
            maxZoom: mapMaxZoom,
            noWrap: false,
            bounds: tileWorldBounds
        });

        let satTileErrorCount = 0;
        satelliteTiles.on('tileerror', () => {
            satTileErrorCount++;
            if (satTileErrorCount >= 6 && map.hasLayer(satelliteTiles)) {
                map.removeLayer(satelliteTiles);
                if (map.hasLayer(satelliteLabels)) map.removeLayer(satelliteLabels);
                if (!map.hasLayer(streetTiles)) streetTiles.addTo(map);
                satTileErrorCount = 0;
            }
        });

        const places2DLayer = renderCargoTracePlaces2D(map);
        const satLayerLabel = @json(__('messages.dashboard.map.satellite_hybrid'));
        L.control.layers({
            'World Street Map': streetTiles,
            'Voyager (Carto)': voyagerTiles,
            'OpenStreetMap': osmTiles,
            [satLayerLabel]: satelliteTiles
        }, places2DLayer ? { 'Tempat & Toko Terdaftar': places2DLayer } : null, { position: 'topleft' }).addTo(map);

        map.on('baselayerchange', (e) => {
            if (e.layer === satelliteTiles) {
                if (!map.hasLayer(satelliteLabels)) satelliteLabels.addTo(map);
            } else if (map.hasLayer(satelliteLabels)) {
                map.removeLayer(satelliteLabels);
            }
        });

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

            const bg = isAir ? 'linear-gradient(135deg, #0284c7, #0369a1)' : (isRoad ? 'linear-gradient(135deg, #059669, #047857)' : 'linear-gradient(135deg, #1d4ed8, #1e3a8a)');
            const border = isAir ? '#7dd3fc' : (isRoad ? '#6ee7b7' : '#93c5fd');
            const glow = isAir ? 'rgba(56, 189, 248, 0.45)' : (isRoad ? 'rgba(52, 211, 153, 0.45)' : 'rgba(29, 78, 216, 0.45)');
            const icon = isAir ? window.ctSvgIcon('plane', 'h-3.5 w-3.5') : (isRoad ? window.ctSvgIcon('truck', 'h-3.5 w-3.5') : window.ctSvgIcon('ship', 'h-3.5 w-3.5'));
            const iconRot = isAir ? (heading - 45) : heading;

            let badgeText = `${progress}%`;
            let badgeBg = 'bg-blue-50 text-blue-900 border-blue-300';
            if (isAir) {
                badgeBg = 'bg-sky-50 text-sky-900 border-sky-300';
            } else if (isRoad) {
                badgeBg = 'bg-emerald-50 text-emerald-900 border-emerald-300';
            }
            if (isDelivered) {
                badgeText = 'Tiba';
                badgeBg = 'bg-emerald-50 text-emerald-700 border-emerald-300';
            } else if (isPending) {
                badgeText = 'Siap';
                badgeBg = 'bg-slate-50 text-slate-600 border-slate-300';
            }

            const pulseHtml = isTransit ? `<span class="absolute -inset-1 rounded-full animate-ping opacity-30" style="background-color: ${border}"></span>` : '';

            return `
                <div class="relative flex flex-col items-center select-none cursor-pointer transition-transform duration-200 ${isSelected ? 'scale-115 z-50' : 'hover:scale-110 z-20'}">
                    ${pulseHtml}
                    <div class="relative flex items-center justify-center w-7 h-7 rounded-full shadow-md text-white transition-all duration-300"
                         style="background: ${bg}; border: 1.5px solid ${border}; box-shadow: 0 4px 10px ${glow};">
                        <span class="dash-v-icon inline-flex items-center justify-center transform transition-transform duration-100 leading-none" style="transform: rotate(${iconRot.toFixed(1)}deg);">${icon}</span>
                    </div>
                    <div class="mt-0.5 whitespace-nowrap rounded-md px-1 py-0.2 text-[9px] font-bold border shadow-xs transition-all ${badgeBg}">
                        ${badgeText}
                    </div>
                </div>
            `;
        }

        // Strict Logistics Route Color Palette:
        // Sea / Laut: Biru Tua / Dongker (#1d4ed8)
        // Air / Udara: Biru Muda (#38bdf8)
        // Road / Darat / Truk: Hijau (#10b981)
        function getRouteThemeColor(p) {
            const isAir = p.transport_mode === 'AIR';
            const isRoad = p.transport_mode === 'ROAD';

            if (isAir) {
                return {
                    base: '#38bdf8',           // Biru Muda (Sky Blue)
                    pulse: ['#e0f2fe', '#0284c7'],
                    nodeColor: '#7dd3fc',
                    accent: '#0284c7'
                };
            }
            if (isRoad) {
                return {
                    base: '#10b981',           // Hijau (Emerald Green)
                    pulse: ['#d1fae5', '#059669'],
                    nodeColor: '#34d399',
                    accent: '#059669'
                };
            }

            // SEA (Jalur Laut): Biru Tua / Dongker (Navy Blue)
            return {
                base: '#1d4ed8',               // Biru Tua / Dongker (#1d4ed8)
                pulse: ['#93c5fd', '#1e40af'],
                nodeColor: '#3b82f6',
                accent: '#1e40af'
            };
        }

        // Multi-Layered 3D Arch Heights (Compensates Bezier Chord Sag so No Route Ever Dips Underground)
        function getRouteArcAltitude(p) {
            const sLat = (p.origin_latitude !== null && p.origin_latitude !== undefined) ? parseFloat(p.origin_latitude) : -6.1018;
            const sLng = (p.origin_longitude !== null && p.origin_longitude !== undefined) ? parseFloat(p.origin_longitude) : 106.8837;
            const eLat = parseFloat(p.destination_latitude);
            const eLng = parseFloat(p.destination_longitude);

            if (isNaN(sLat) || isNaN(sLng) || isNaN(eLat) || isNaN(eLng)) return 0.18;

            const distRad = haversineDistanceRad(sLat, sLng, eLat, eLng); // 0 to PI
            // Bezier chord sag compensation: 1 - cos(theta/2) grows on long intercontinental arcs
            const sagCompensation = (1 - Math.cos(distRad / 2)) * 0.55;
            const minSafeAlt = 0.055 + sagCompensation;

            if (p.transport_mode === 'AIR') {
                return Math.max(minSafeAlt + 0.06, (p.shipment_number && p.shipment_number.includes('AIR-02')) ? 0.34 : 0.18);
            }
            if (p.transport_mode === 'ROAD') {
                return Math.max(minSafeAlt, 0.035 + ((p.id % 2) * 0.012));
            }

            // SEA: Staggered layers safely above Earth's surface
            const staggerOffsets = [-0.015, 0.018, -0.008, 0.025, -0.012, 0.012, -0.005, 0.020];
            const offset = staggerOffsets[(p.id || 0) % staggerOffsets.length];

            return Math.max(minSafeAlt, Math.min(0.42, minSafeAlt + 0.02 + offset));
        }

        function isNewYorkRoute(point, eLat, eLng) {
            if (point && point.shipment_number && point.shipment_number.includes('014')) return true;
            if (point && ((point.destination_unlocode === 'USNYC') || (point.destination_label && point.destination_label.includes('New York')))) return true;
            const destLat = (eLat !== undefined && eLat !== null) ? Number(eLat) : (point ? Number(point.destination_latitude) : NaN);
            const destLng = (eLng !== undefined && eLng !== null) ? Number(eLng) : (point ? Number(point.destination_longitude) : NaN);
            if (!isNaN(destLat) && !isNaN(destLng) && destLat > 35 && destLat < 45 && destLng < -65 && destLng > -80) return true;
            return false;
        }

        // Pure Great-Circle Spherical Trajectory Engine (Single Smooth 3D & 2D Arcs)
        function createGreatCircleTrajectory(sLat, sLng, dLat, dLng, arcAlt, mode) {
            const pA = UY_cartesian(sLat, sLng, 0);
            const pB = UY_cartesian(dLat, dLng, 0);
            const isTransPacific = (sLng > 90 && dLng < -100);

            return {
                mode,
                sLat, sLng, dLat, dLng, arcAlt,
                eval3D: function(t) {
                    const tc = Math.max(0, Math.min(1.0, t));
                    const unitPos = slerpCartesian(pA, pB, tc);

                    // Parabolic apex matching Globe.gl's exact arc curve:
                    const alt = 4 * arcAlt * tc * (1 - tc);
                    const R = 100 * (1 + alt);
                    const len = Math.sqrt(unitPos.x * unitPos.x + unitPos.y * unitPos.y + unitPos.z * unitPos.z) || 1;
                    const x = (unitPos.x / len) * R;
                    const y = (unitPos.y / len) * R;
                    const z = (unitPos.z / len) * R;

                    const nextT = Math.min(1.0, tc + 0.012);
                    const nextUnit = slerpCartesian(pA, pB, nextT);
                    const geoCurr = BY_geo(unitPos);
                    const geoNext = BY_geo(nextUnit);
                    const heading = calculateBearing(geoCurr.lat, geoCurr.lng, geoNext.lat, geoNext.lng);

                    return { x, y, z, lat: geoCurr.lat, lng: geoCurr.lng, alt, heading };
                },
                eval2D: function(t) {
                    const tc = Math.max(0, Math.min(1.0, t));
                    const unitPos = slerpCartesian(pA, pB, tc);
                    const geo = BY_geo(unitPos);
                    let lng = geo.lng;
                    if (isTransPacific && lng < 0) {
                        lng += 360;
                    }
                    const nextT = Math.min(1.0, tc + 0.012);
                    const nextUnit = slerpCartesian(pA, pB, nextT);
                    const nextGeo = BY_geo(nextUnit);
                    const heading = calculateBearing(geo.lat, geo.lng, nextGeo.lat, nextGeo.lng);

                    return { lat: geo.lat, lng, wrappedLng: geo.lng, heading };
                },
                get2DPoints: function(numPoints = 60) {
                    const pts = [];
                    for (let i = 0; i <= numPoints; i++) {
                        const pos = this.eval2D(i / numPoints);
                        pts.push([pos.lat, pos.lng]);
                    }
                    return pts;
                }
            };
        }

        // Unified Trajectory Engine: Routes standard global routes via Great Circle,
        // and US East Coast (New York) via realistic Transatlantic / Gibraltar maritime corridor
        function getShipmentTrajectory(point, sLat, sLng, eLat, eLng, arcAlt, mode) {
            if (isNewYorkRoute(point, eLat, eLng)) {
                // Realistic transatlantic shipping corridor: Jakarta -> Gulf of Aden -> Gibraltar -> Port of New York
                // Never crosses Arctic pole; connects cleanly to Port of New York & New Jersey in both 2D and 3D
                const nyWaypoints = [
                    [sLat, sLng],
                    [12.5000, 45.0000],  // Gulf of Aden / Bab-el-Mandeb
                    [36.0000, -5.5000],   // Strait of Gibraltar
                    [eLat, eLng]          // Maher Terminals, Port of New York & New Jersey
                ];
                return createRouteTrajectory(nyWaypoints, mode, arcAlt);
            }
            return createGreatCircleTrajectory(sLat, sLng, eLat, eLng, arcAlt, mode);
        }

        function getRealisticCorridorWaypoints(point) {
            const sLat = (point.origin_latitude !== null && point.origin_latitude !== undefined) ? parseFloat(point.origin_latitude) : -6.1018;
            const sLng = (point.origin_longitude !== null && point.origin_longitude !== undefined) ? parseFloat(point.origin_longitude) : 106.8837;
            const eLat = parseFloat(point.destination_latitude);
            let eLng = parseFloat(point.destination_longitude);
            if (sLng > 90 && eLng < -100) eLng += 360;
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
                x: r * sinPhi * Math.cos(theta),
                y: r * Math.cos(phi),
                z: r * sinPhi * Math.sin(theta)
            };
        }

        function BY_geo(v, LY = 100) {
            const r = Math.sqrt(v.x * v.x + v.y * v.y + v.z * v.z);
            const phi = Math.acos(Math.max(-1.0, Math.min(1.0, v.y / r)));
            const theta = Math.atan2(v.z, v.x);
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
                },
                get2DPoints: function(numPoints = 60) {
                    const pts = [];
                    for (let i = 0; i <= numPoints; i++) {
                        const pos = this.eval2D(i / numPoints);
                        pts.push([pos.lat, pos.lng]);
                    }
                    return pts;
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
                selectedShipmentId = null;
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
            selectedShipmentId = pointId;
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
                    <span class="inline-flex items-center justify-center select-none">${window.ctSvgIcon('factory', 'h-4 w-4')}</span>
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
                    <span class="grid h-7 w-7 place-items-center rounded-lg bg-emerald-50 text-emerald-700">${window.ctSvgIcon('factory', 'h-4 w-4')}</span>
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
            const destLat = parseFloat(p.destination_latitude);
            let destLng = parseFloat(p.destination_longitude);
            if (!isValidCoord(destLat, destLng)) return;
            const sLng = (p.origin_longitude !== null && p.origin_longitude !== undefined) ? parseFloat(p.origin_longitude) : 106.8837;
            if (sLng > 90 && destLng < -100) destLng += 360;

            const destKey = `${destLat.toFixed(3)},${destLng.toFixed(3)}`;
            if (added2DDestKeys.has(destKey)) return;
            added2DDestKeys.add(destKey);

            const theme = getRouteThemeColor(p);
            const destHtml = `
                <div class="relative group cursor-pointer flex items-center justify-center">
                    <span class="absolute inline-flex h-3.5 w-3.5 rounded-full opacity-40 group-hover:animate-ping" style="background-color: ${theme.nodeColor}"></span>
                    <div class="w-2.5 h-2.5 rounded-full bg-slate-900 border-2 shadow-md group-hover:scale-125 transition-transform duration-200" style="border-color: ${theme.nodeColor}"></div>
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
                    <div class="font-bold text-[10px] uppercase tracking-wider" style="color: ${theme.accent}">Destination Port / Hub</div>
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
            const theme = getRouteThemeColor(point);
            const arcAlt = getRouteArcAltitude(point);
            const calloutPrefix = transportCallouts[mode] || point.callout_prefix || 'En route to';

            // Smooth Geodesic / Corridored Curve for 2D Map
            const trajectory = getShipmentTrajectory(point, origin[0], origin[1], destination[0], destination[1], arcAlt, mode);
            const gcPoints = trajectory.get2DPoints(60);

            const routePane = ensureCargoTraceRoutePane(map);
            const baseWeight = mode === 'ROAD' ? 4.2 : (mode === 'AIR' ? 3.2 : 3.8);
            const routeCasing = L.polyline(gcPoints, {
                pane: routePane,
                color: '#ffffff',
                weight: baseWeight + 3.2,
                dashArray: mode === 'AIR' ? '6, 6' : null,
                opacity: 0.85,
                lineCap: 'round',
                lineJoin: 'round',
                interactive: false
            }).addTo(map);
            pointLayers.push(routeCasing);

            const polylineOptions = {
                pane: routePane,
                color: theme.base,
                weight: baseWeight,
                dashArray: mode === 'AIR' ? '6, 6' : null,
                opacity: 0.96,
                lineCap: 'round',
                lineJoin: 'round'
            };

            const routeLine = L.polyline(gcPoints, polylineOptions).addTo(map);
            routeLine.on('click', (e) => {
                L.DomEvent.stopPropagation(e);
                highlight2DRoute(point.id);
            });

            pointLayers.push(routeLine);
            polyLines.push(routeLine);
            gcPoints.forEach(wp => bounds.push(wp));

            // Determine accurate lifecycle progress & position ON TOP of polyline
            // Pending vehicles are slightly fanned out along their departure corridors so they don't pile up at origin
            const isDelivered = !!point.is_delivered || point.status === 'DELIVERED';
            const isPending = !!point.is_pending;
            const isTransit = !isDelivered && !isPending;
            const baseProgress = isDelivered ? 1.0 : (isPending ? (0.025 + ((index * 0.015) % 0.045)) : ((point.progress_percent || 50) / 100.0));

            // Initial 2D position calculated along great circle trajectory
            const initialPos = trajectory.eval2D(baseProgress);
            const markerCoord = [initialPos.lat, initialPos.lng];
            bounds.push(markerCoord);

            const calloutContent = `
                <div class="custom-dash-callout" onclick="window.location.href='${point.tracking_url}'">
                    <div class="callout-sub">
                        <span>${safeText(calloutPrefix)}</span>
                    </div>
                    <div class="callout-dest" style="color: ${theme.accent}">${safeText(point.destination_label)}</div>
                    <div class="mt-1 flex items-center justify-between gap-3 text-[11px] text-slate-500 border-t border-slate-100 pt-1">
                        <span class="font-bold text-slate-700">${safeText(point.shipment_number)}</span>
                        <span class="font-semibold" style="color: ${theme.accent}">{{ __('messages.shipments_page.btn_track') }}</span>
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
            ['ALL', 'SEA', 'ROAD'].forEach(m => {
                const btn = document.getElementById(`dashModa-${m}`);
                if (!btn) return;
                if (m === selectedMode) {
                    btn.className = 'dash-moda-btn inline-flex items-center gap-1 rounded-lg px-2 sm:px-2.5 py-1 font-bold bg-white text-navy-900 shadow-xs ring-1 ring-slate-200';
                } else {
                    btn.className = 'dash-moda-btn inline-flex items-center gap-1 rounded-lg px-2 sm:px-2.5 py-1 font-medium text-slate-600 hover:text-slate-900';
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
            const was3D = (currentViewMode === '3D');
            const going3D = (view === '3D');
            if (was3D !== going3D && typeof window.ctAcquireViewLock === 'function' && !window.ctAcquireViewLock('dash_map', 520)) {
                return;
            }

            currentViewMode = view;
            try {
                localStorage.setItem('cargotrace_dashboard_view', view);
            } catch (e) {}

            const btn2D = document.getElementById('btnDashMap2D');
            const btnSat = document.getElementById('btnDashMapSat');
            const btn3D = document.getElementById('btnDashMap3D');

            if (going3D) {
                btn3D.className = 'map-view-btn flex items-center gap-1.5 rounded-lg px-3 py-1 font-bold bg-navy-950 text-cyan-300 shadow-xs transition cursor-pointer';
                btn2D.className = 'map-view-btn flex items-center gap-1.5 rounded-lg px-3 py-1 font-semibold text-slate-600 hover:text-slate-900 transition cursor-pointer';
                if (btnSat) btnSat.className = 'map-view-btn flex items-center gap-1.5 rounded-lg px-3 py-1 font-semibold text-slate-600 hover:text-slate-900 transition cursor-pointer';
                if (recenter2DBtn) recenter2DBtn.classList.add('hidden');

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

                // Center cleanly on Mayora Hub by default; sync 2D viewport only when user manually moved 2D map
                if (typeof window.ctSyncCamera2Dto3D === 'function' && !was3D && window.__dashUserMoved2D) {
                    window.ctSyncCamera2Dto3D(map, globeInstance, 550);
                } else if (globeInstance && !was3D) {
                    globeInstance.pointOfView({ lat: -2, lng: 118, altitude: 2.2 }, 450);
                }
                if (selectedShipmentId !== null) {
                    const selPt = routePoints.find(p => p.id === selectedShipmentId);
                    if (selPt) {
                        showGlobeShipmentCard(selPt);
                        updateGlobeData(currentFilterMode || 'ALL');
                    }
                }

                window.ctCrossFadeMapLayers(globeContainer, map2DContainer, () => resizeGlobe());
            } else {
                const isSat = view === 'SATELLITE';
                if (isSat) {
                    if (btnSat) btnSat.className = 'map-view-btn flex items-center gap-1.5 rounded-lg px-3 py-1 font-bold bg-indigo-950 text-cyan-300 shadow-xs transition cursor-pointer';
                    btn2D.className = 'map-view-btn flex items-center gap-1.5 rounded-lg px-3 py-1 font-semibold text-slate-600 hover:text-slate-900 transition cursor-pointer';
                } else {
                    btn2D.className = 'map-view-btn flex items-center gap-1.5 rounded-lg px-3 py-1 font-bold bg-white text-navy-950 shadow-xs transition cursor-pointer';
                    if (btnSat) btnSat.className = 'map-view-btn flex items-center gap-1.5 rounded-lg px-3 py-1 font-semibold text-slate-600 hover:text-slate-900 transition cursor-pointer';
                }
                btn3D.className = 'map-view-btn flex items-center gap-1.5 rounded-lg px-3 py-1 font-semibold text-slate-600 hover:text-slate-900 transition cursor-pointer';

                // Sync Leaflet baselayer
                if (isSat) {
                    if (map.hasLayer(streetTiles)) map.removeLayer(streetTiles);
                    if (map.hasLayer(voyagerTiles)) map.removeLayer(voyagerTiles);
                    if (map.hasLayer(osmTiles)) map.removeLayer(osmTiles);
                    if (!map.hasLayer(satelliteTiles)) satelliteTiles.addTo(map);
                    if (!map.hasLayer(satelliteLabels)) satelliteLabels.addTo(map);
                } else {
                    if (map.hasLayer(satelliteTiles)) map.removeLayer(satelliteTiles);
                    if (map.hasLayer(satelliteLabels)) map.removeLayer(satelliteLabels);
                    if (!map.hasLayer(streetTiles) && !map.hasLayer(voyagerTiles) && !map.hasLayer(osmTiles)) {
                        streetTiles.addTo(map);
                    }
                }

                if (was3D && globeInstance && typeof window.ctSyncCamera3Dto2D === 'function') {
                    window.ctSyncCamera3Dto2D(globeInstance, map);
                }

                if (recenter2DBtn) recenter2DBtn.classList.remove('hidden');

                window.ctCrossFadeMapLayers(map2DContainer, globeContainer, () => {
                    map.invalidateSize(true);
                });

                setTimeout(() => {
                    if (globeInstance && currentViewMode !== '3D') {
                        globeInstance.pauseAnimation();
                    }
                }, 540);

                if (vehicleAnimFrame) {
                    cancelAnimationFrame(vehicleAnimFrame);
                    vehicleAnimFrame = null;
                }
                start2DVehicleAnimationLoop();

                if (selectedShipmentId !== null && was3D) {
                    const keepId = selectedShipmentId;
                    setTimeout(() => highlight2DRoute(keepId, true), 120);
                }
            }
        };

        function resizeGlobe() {
            if (!globeInstance) return;
            const mount = document.getElementById('globeCanvasMount');
            if (!mount) return;
            if (typeof window.ctCenterAndResizeGlobe === 'function') {
                window.ctCenterAndResizeGlobe(mount, globeInstance);
            } else {
                const width = mount.clientWidth || 800;
                const height = mount.clientHeight || 440;
                globeInstance.width(width).height(height);
            }
        }

        if (typeof map !== 'undefined' && map && typeof map.on === 'function') {
            map.on('dragstart', () => { window.__dashUserMoved2D = true; });
        }

        function initGlobe3D() {
            if (typeof Globe === 'undefined') {
                console.error('Globe.gl library is not loaded');
                return;
            }

            const mount = document.getElementById('globeCanvasMount');
            if (!mount) return;

            const width = mount.clientWidth || globeContainer.clientWidth || 800;
            const height = mount.clientHeight || globeContainer.clientHeight || 440;

            const blueMarbleUrl = "{{ asset('vendor/globe/earth-blue-marble.jpg') }}";
            const nightSkyUrl = "{{ asset('vendor/globe/night-sky.png') }}";
            const bumpUrl = "{{ asset('vendor/globe/earth-night.jpg') }}";

            globeInstance = Globe()(mount)
                .globeImageUrl(blueMarbleUrl)
                .backgroundImageUrl(nightSkyUrl)
                .bumpImageUrl(bumpUrl)
                .showAtmosphere(true)
                .atmosphereColor('#9A213F')
                .atmosphereAltitude(0.25)
                .width(width)
                .height(height);

            // Centered on Indonesia / Southeast Asia global trade hub
            globeInstance.pointOfView({ lat: -2, lng: 118, altitude: 2.2 }, 0);

            // Responsive & fluid controls config (Deep Zoom enabled)
            globeInstance.controls().autoRotate = true;
            globeInstance.controls().autoRotateSpeed = 0.65;
            globeInstance.controls().enableDamping = true;
            globeInstance.controls().dampingFactor = 0.12;
            globeInstance.controls().rotateSpeed = 1.35;
            globeInstance.controls().minDistance = 104;
            globeInstance.controls().maxDistance = 520;
            globeInstance.controls().zoomSpeed = 1.25;
            applyCargoTraceGlobeLabels(globeInstance);

            let autoRotateTimeout = null;
            globeContainer.addEventListener('pointerdown', () => {
                if (autoRotateTimeout) {
                    clearTimeout(autoRotateTimeout);
                    autoRotateTimeout = null;
                }
                if (isGlobeAutoRotating && globeInstance) {
                    globeInstance.controls().autoRotate = false;
                }
            });

            globeContainer.addEventListener('pointerup', () => {
                if (autoRotateTimeout) clearTimeout(autoRotateTimeout);
                if (isGlobeAutoRotating && globeInstance) {
                    autoRotateTimeout = setTimeout(() => {
                        if (isGlobeAutoRotating && globeInstance) {
                            globeInstance.controls().autoRotate = true;
                        }
                    }, 5000);
                }
            });

            // Clicking empty space on globe deselects active route
            globeInstance.onGlobeClick(() => {
                if (selectedShipmentId !== null) {
                    closeGlobeShipmentCard();
                }
            });

            updateGlobeData(currentFilterMode || 'ALL');

            if (typeof window.ctBindGlobeResize === 'function') {
                window.ctBindGlobeResize(mount, () => globeInstance);
            } else {
                window.addEventListener('resize', resizeGlobe);
            }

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
            ['ALL', 'SEA', 'ROAD'].forEach(m => {
                const btn = document.getElementById(`dashModa-${m}`);
                if (!btn) return;
                if (m === 'ALL') {
                    btn.className = 'dash-moda-btn inline-flex items-center gap-1 rounded-lg px-2 sm:px-2.5 py-1 font-bold bg-white text-navy-900 shadow-xs ring-1 ring-slate-200';
                } else {
                    btn.className = 'dash-moda-btn inline-flex items-center gap-1 rounded-lg px-2 sm:px-2.5 py-1 font-medium text-slate-600 hover:text-slate-900';
                }
            });
            updateGlobeData('ALL');
            startVehicleAnimationLoop();
            globeInstance.pointOfView({ lat: -2, lng: 118, altitude: 2.2 }, 1200);
        };

        window.closeGlobeShipmentCard = function() {
            selectedShipmentId = null;
            if (active2DShipmentId !== null) {
                highlight2DRoute(active2DShipmentId, false);
            }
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

            const modeName = point.transport_mode === 'AIR' ? 'plane' : (point.transport_mode === 'ROAD' ? 'truck' : 'ship');
            document.getElementById('globeCardModeIcon').innerHTML = window.ctSvgIcon(modeName, 'h-5 w-5');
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
        let activeStaticGlobeMarkers = [];

        function isOccludedByGlobe(pos, camPos) {
            if (!camPos) return false;
            const camSq = camPos.x * camPos.x + camPos.y * camPos.y + camPos.z * camPos.z;
            const camLen = Math.sqrt(camSq) || 1;
            const dot = pos.x * camPos.x + pos.y * camPos.y + pos.z * camPos.z;

            // Back-hemisphere / surface horizon check (Earth radius = 100)
            if (dot < 10500) return true;

            // Exact screen-silhouette cone check: hide any marker (even on high arcs) that projects outside 94% of Earth's disc
            const vx = pos.x - camPos.x;
            const vy = pos.y - camPos.y;
            const vz = pos.z - camPos.z;
            const vLen = Math.sqrt(vx * vx + vy * vy + vz * vz) || 1;
            // Camera forward unit vector is -camPos / camLen
            const vDotF = -(vx * camPos.x + vy * camPos.y + vz * camPos.z) / camLen;
            const cosBeta = Math.max(-1, Math.min(1, vDotF / vLen));
            const sinBeta = Math.sqrt(Math.max(0, 1 - cosBeta * cosBeta));
            if (sinBeta > (86 / camLen)) return true;

            // Ray-sphere intersection from camera to marker against Earth radius 100
            const d2 = vx * vx + vy * vy + vz * vz;
            if (d2 < 0.0001) return false;

            const u = -(camPos.x * vx + camPos.y * vy + camPos.z * vz) / d2;
            if (u <= 0 || u >= 1) return false;

            const cx = camPos.x + u * vx;
            const cy = camPos.y + u * vy;
            const cz = camPos.z + u * vz;
            return (cx * cx + cy * cy + cz * cz) < 9950;
        }

        function projectToScreen(pos, lat, lng, alt, camera, viewW, viewH) {
            if (globeInstance && typeof globeInstance.getScreenCoords === 'function') {
                const sc = globeInstance.getScreenCoords(lat, lng, alt || 0);
                if (sc && Number.isFinite(sc.x) && Number.isFinite(sc.y)) {
                    return { sx: sc.x, sy: sc.y };
                }
            }
            if (camera) {
                const v = new THREE.Vector3(pos.x, pos.y, pos.z).project(camera);
                return {
                    sx: (v.x * 0.5 + 0.5) * viewW,
                    sy: (-v.y * 0.5 + 0.5) * viewH
                };
            }
            return { sx: 0, sy: 0 };
        }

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
                const renderer = globeInstance.renderer ? globeInstance.renderer() : null;
                const viewW = renderer ? renderer.domElement.clientWidth : 800;
                const viewH = renderer ? renderer.domElement.clientHeight : 440;

                // 1. Update moving vehicle positions, occlusion & 2D screen-space projection first
                const visibleItems = [];

                activeMovingVehicles.forEach(veh => {
                    let pos;
                    if (veh.isDelivered) {
                        pos = veh.trajectory.eval3D(1.0);
                    } else if (veh.isPending) {
                        pos = veh.trajectory.eval3D(veh.baseProgress || 0.04);
                    } else {
                        const cruiseWindow = 0.04;
                        const progressDelta = ((elapsed * veh.speedRate) % cruiseWindow) - (cruiseWindow / 2);
                        const t = Math.max(0.01, Math.min(0.99, veh.baseProgress + progressDelta));
                        pos = veh.trajectory.eval3D(t);
                    }

                    veh.lat = pos.lat;
                    veh.lng = pos.lng;
                    veh.altitude = pos.alt;
                    veh.heading = pos.heading;

                    const threeObj = veh.__threeObj || veh.__threeObjHtml;
                    if (!threeObj) return;

                    threeObj.position.set(pos.x, pos.y, pos.z);

                    if (veh._iconEl) {
                        const rot = veh.mode === 'AIR' ? (pos.heading - 45) : pos.heading;
                        veh._iconEl.style.transform = `rotate(${rot.toFixed(1)}deg)`;
                    }

                    const elToStyle = threeObj.element || veh._domEl;
                    if (!elToStyle) return;

                    const occluded = isOccludedByGlobe(pos, camPos);
                    if (occluded) {
                        elToStyle.style.opacity = '0';
                        elToStyle.style.visibility = 'hidden';
                        elToStyle.style.pointerEvents = 'none';
                        return;
                    }

                    elToStyle.style.visibility = 'visible';
                    const isSelected = (selectedShipmentId !== null && veh.point && veh.point.id === selectedShipmentId);
                    if (selectedShipmentId !== null) {
                        elToStyle.style.opacity = isSelected ? '1.0' : '0.22';
                        elToStyle.style.zIndex = isSelected ? '45' : '12';
                    } else {
                        elToStyle.style.opacity = '1.0';
                        elToStyle.style.zIndex = veh.isTransit ? '30' : '20';
                    }
                    elToStyle.style.pointerEvents = 'none';

                    const sc = projectToScreen(pos, veh.lat, veh.lng, veh.altitude, camera, viewW, viewH);
                    visibleItems.push({
                        veh,
                        sx: sc.sx,
                        sy: sc.sy,
                        dx: 0,
                        dy: 0,
                        priority: isSelected ? 3 : (veh.isTransit ? 2 : (veh.isDelivered ? 1 : 0))
                    });
                });

                // 2. Check static hub & destination markers occlusion + screen coords
                let hubObstacle = null;
                const visibleStaticDests = [];

                activeStaticGlobeMarkers.forEach(m => {
                    const threeObj = m.__threeObj || m.__threeObjHtml;
                    const elToStyle = (threeObj && threeObj.element) || m._domEl;
                    if (!elToStyle) return;

                    const pos = UY_cartesian(m.lat, m.lng, m.altitude || 0);
                    const occluded = isOccludedByGlobe(pos, camPos);
                    if (occluded) {
                        elToStyle.style.opacity = '0';
                        elToStyle.style.visibility = 'hidden';
                        elToStyle.style.pointerEvents = 'none';
                        return;
                    }

                    const sc = projectToScreen(pos, m.lat, m.lng, m.altitude || 0, camera, viewW, viewH);
                    if (m.type === 'hub') {
                        elToStyle.style.visibility = 'visible';
                        elToStyle.style.opacity = '1.0';
                        elToStyle.style.zIndex = '40';
                        hubObstacle = { sx: sc.sx, sy: sc.sy - 12 };
                    } else if (m.type === 'destination') {
                        // Hide destination beacon if a vehicle is sitting right on top of it or another beacon is < 16px away
                        const nearVehicle = visibleItems.some(v => Math.hypot(v.sx - sc.sx, v.sy - sc.sy) < 18);
                        const nearDest = visibleStaticDests.some(d => Math.hypot(d.sx - sc.sx, d.sy - sc.sy) < 16);
                        if (nearVehicle || nearDest) {
                            elToStyle.style.opacity = '0';
                            elToStyle.style.visibility = 'hidden';
                        } else {
                            elToStyle.style.visibility = 'visible';
                            if (selectedShipmentId !== null) {
                                const isSel = m.point && m.point.id === selectedShipmentId;
                                elToStyle.style.opacity = isSel ? '1.0' : '0.35';
                            } else {
                                elToStyle.style.opacity = '1.0';
                            }
                            visibleStaticDests.push({ sx: sc.sx, sy: sc.sy });
                        }
                    }
                    elToStyle.style.pointerEvents = 'none';
                });

                // 3. Multi-pass screen-space repulsion & MAYORA HUB obstacle avoidance
                visibleItems.sort((a, b) => b.priority - a.priority);
                const minIconDist = 36;
                for (let pass = 0; pass < 4; pass++) {
                    // Push vehicles away from each other
                    for (let i = 0; i < visibleItems.length; i++) {
                        for (let j = i + 1; j < visibleItems.length; j++) {
                            const a = visibleItems[i];
                            const b = visibleItems[j];
                            const vx = (b.sx + b.dx) - (a.sx + a.dx);
                            const vy = (b.sy + b.dy) - (a.sy + a.dy);
                            const dist = Math.hypot(vx, vy);
                            if (dist < minIconDist) {
                                const overlap = (minIconDist - dist);
                                const angle = dist > 0.5 ? Math.atan2(vy, vx) : ((j * 1.15) % (Math.PI * 2));
                                b.dx += Math.cos(angle) * overlap * 0.75;
                                b.dy += Math.sin(angle) * overlap * 0.75;
                                a.dx -= Math.cos(angle) * overlap * 0.25;
                                a.dy -= Math.sin(angle) * overlap * 0.25;
                            }
                        }
                    }

                    // Enforce MAYORA HUB exclusion AFTER vehicle repulsion so nothing gets pushed back onto the hub pill
                    if (hubObstacle) {
                        for (let i = 0; i < visibleItems.length; i++) {
                            const item = visibleItems[i];
                            const vx = (item.sx + item.dx) - hubObstacle.sx;
                            const vy = (item.sy + item.dy) - hubObstacle.sy;
                            const normDist = Math.hypot(vx / 84, vy / 54);
                            if (normDist < 1.0) {
                                const angle = normDist > 0.05 ? Math.atan2(vy, vx) : ((i * 1.35 + 0.4) % (Math.PI * 2));
                                const push = (1.0 - normDist);
                                item.dx += Math.cos(angle) * push * 84;
                                item.dy += Math.sin(angle) * push * 54;
                            }
                        }
                    }
                }

                // 4. Apply screen-space offset and hide crowded micro-badges
                for (let i = 0; i < visibleItems.length; i++) {
                    const item = visibleItems[i];
                    const wrapper = item.veh._wrapperEl;
                    const badge = item.veh._badgeEl;
                    if (wrapper) {
                        wrapper.style.transform = `translate(calc(-50% + ${item.dx.toFixed(1)}px), calc(-50% + ${item.dy.toFixed(1)}px))`;
                    }
                    if (badge) {
                        const isSel = (selectedShipmentId !== null && item.veh.point && item.veh.point.id === selectedShipmentId);
                        let crowded = false;
                        if (!isSel && !item.veh._isHovered) {
                            for (let k = 0; k < i; k++) {
                                const higher = visibleItems[k];
                                const d = Math.hypot((item.sx + item.dx) - (higher.sx + higher.dx), (item.sy + item.dy) - (higher.sy + higher.dy));
                                if (d < 44) {
                                    crowded = true;
                                    break;
                                }
                            }
                        }
                        badge.style.display = (crowded && !isSel && !item.veh._isHovered) ? 'none' : ((isSel || !item.veh.isPending) ? 'inline-block' : 'none');
                    }
                }

                vehicleAnimFrame = requestAnimationFrame(renderFrame);
            }

            vehicleAnimFrame = requestAnimationFrame(renderFrame);
        }

        function updateGlobeData(mode) {
            if (!globeInstance) return;

            const targetMode = mode || 'ALL';
            const filtered = routePoints.filter(p => targetMode === 'ALL' || p.transport_mode === targetMode);

            // 1. Single Smooth 3D Great-Circle Arcs with Curated Neon Theme & Stratified Altitudes
            const arcs = [];
            filtered.forEach(p => {
                const sLat = (p.origin_latitude !== null && p.origin_latitude !== undefined && p.origin_latitude !== '') ? parseFloat(p.origin_latitude) : -6.1018;
                const sLng = (p.origin_longitude !== null && p.origin_longitude !== undefined && p.origin_longitude !== '') ? parseFloat(p.origin_longitude) : 106.8837;
                const eLat = parseFloat(p.destination_latitude);
                const eLng = parseFloat(p.destination_longitude);

                if (!isValidCoord(sLat, sLng) || !isValidCoord(eLat, eLng)) return;

                const startLng = normalizeLng(sLng);
                const endLng = normalizeLng(eLng);
                const dist = haversineDistanceRad(sLat, startLng, eLat, endLng);
                if (dist < 0.0005) return;

                const theme = getRouteThemeColor(p);
                const arcAlt = getRouteArcAltitude(p);
                const isSelected = (selectedShipmentId !== null && p.id === selectedShipmentId);
                const hasSelection = (selectedShipmentId !== null);

                let solidColor;
                let pulseColor;
                let baseStroke;
                let pulseStroke;
                let animateTime;

                if (hasSelection) {
                    if (isSelected) {
                        solidColor = '#ffffff';
                        pulseColor = ['#ffffff', theme.base];
                        baseStroke = 3.6;
                        pulseStroke = 4.8;
                        animateTime = 1200;
                    } else {
                        solidColor = 'rgba(148, 163, 184, 0.08)';
                        pulseColor = 'rgba(148, 163, 184, 0.02)';
                        baseStroke = 0.6;
                        pulseStroke = 0.6;
                        animateTime = 0;
                    }
                } else {
                    solidColor = theme.base;
                    pulseColor = theme.pulse;
                    baseStroke = p.transport_mode === 'AIR' ? 2.0 : (p.transport_mode === 'ROAD' ? 2.2 : 1.8);
                    pulseStroke = p.transport_mode === 'AIR' ? 3.0 : (p.transport_mode === 'ROAD' ? 3.2 : 2.8);
                    animateTime = 2000;
                }

                // If New York route, split into two realistic transatlantic arches (Jakarta -> Gibraltar -> New York)
                if (isNewYorkRoute(p, eLat, eLng)) {
                    const midLat = 36.0000;
                    const midLng = -5.5000; // Strait of Gibraltar
                    const alt1 = arcAlt;
                    const alt2 = Math.max(0.12, arcAlt * 0.75);

                    // Track 1: Solid base arches (Jakarta -> Gibraltar & Gibraltar -> Port of New York)
                    arcs.push({
                        startLat: sLat, startLng: startLng, endLat: midLat, endLng: midLng,
                        color: solidColor, altitude: alt1, stroke: baseStroke,
                        dashLength: 1.0, dashGap: 0, dashAnimateTime: 0, point: p
                    });
                    arcs.push({
                        startLat: midLat, startLng: midLng, endLat: eLat, endLng: endLng,
                        color: solidColor, altitude: alt2, stroke: baseStroke,
                        dashLength: 1.0, dashGap: 0, dashAnimateTime: 0, point: p
                    });

                    // Track 2: Animated luminous pulse beams along the arches
                    if (!hasSelection || isSelected) {
                        arcs.push({
                            startLat: sLat, startLng: startLng, endLat: midLat, endLng: midLng,
                            color: pulseColor, altitude: alt1, stroke: pulseStroke,
                            dashLength: 0.35, dashGap: 0.65, dashAnimateTime: animateTime, point: p
                        });
                        arcs.push({
                            startLat: midLat, startLng: midLng, endLat: eLat, endLng: endLng,
                            color: pulseColor, altitude: alt2, stroke: pulseStroke,
                            dashLength: 0.35, dashGap: 0.65, dashAnimateTime: animateTime, point: p
                        });
                    }
                } else {
                    // Standard direct spherical arch
                    // Track 1: Solid continuous base arch
                    arcs.push({
                        startLat: sLat,
                        startLng: startLng,
                        endLat: eLat,
                        endLng: endLng,
                        color: solidColor,
                        altitude: arcAlt,
                        stroke: baseStroke,
                        dashLength: 1.0,
                        dashGap: 0,
                        dashAnimateTime: 0,
                        point: p
                    });

                    // Track 2: Animated luminous pulse beam along the arch
                    if (!hasSelection || isSelected) {
                        arcs.push({
                            startLat: sLat,
                            startLng: startLng,
                            endLat: eLat,
                            endLng: endLng,
                            color: pulseColor,
                            altitude: arcAlt,
                            stroke: pulseStroke,
                            dashLength: 0.35,
                            dashGap: 0.65,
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
                .arcLabel(d => {
                    const mName = d.point.transport_mode === 'AIR' ? 'plane' : (d.point.transport_mode === 'ROAD' ? 'truck' : 'ship');
                    return `
                    <div style="background: rgba(7, 26, 45, 0.95); border: 1px solid rgba(56, 189, 248, 0.4); padding: 10px 14px; border-radius: 12px; color: #fff; font-family: 'DM Sans', sans-serif; box-shadow: 0 10px 25px rgba(0,0,0,0.5); min-width: 220px; text-align: left;">
                        <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 4px; margin-bottom: 6px;">
                            <span style="font-size: 10px; font-weight: 800; text-transform: uppercase; color: #38bdf8;">${safeText(d.point.transport_mode)} · ${safeText(d.point.carrier)}</span>
                            <span style="color: #7dd3fc; display: inline-flex; align-items: center;">${window.ctSvgIcon(mName, 'h-4 w-4')}</span>
                        </div>
                        <div style="font-size: 14px; font-weight: 800; color: #fff; font-family: monospace;">${safeText(d.point.shipment_number)}</div>
                        <div style="font-size: 12px; color: #cbd5e1; margin-top: 4px; display: flex; align-items: center; gap: 4px;">${window.ctSvgIcon('map-pin', 'h-3.5 w-3.5 text-cyan-300')} <span>${safeText(d.point.origin_city || 'Jakarta')} &rarr; <strong style="color: #67e8f9;">${safeText(d.point.destination_label)}</strong></span></div>
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 6px; font-size: 11px;">
                            <span style="color: #94a3b8;">${safeText(d.point.vehicle_name)}</span>
                            <span style="color: #34d399; font-weight: 700;">${statusTranslations[d.point.status] || d.point.status}</span>
                        </div>
                    </div>
                `;
                })
                .onArcClick(d => {
                    selectShipmentRoute(d.point);
                });

            // 2. Sonar Rings on Hubs (Jakarta Origin & Global Destination Ports)
            const rings = [
                { lat: -6.1018, lng: 106.8837, maxR: 5.5, propSpeed: 2.2, repeatPeriod: 1200, color: '#10b981' }
            ];
            const addedRingKeys = new Set(['-6.1018,106.8837']);

            filtered.forEach(p => {
                const destLat = parseFloat(p.destination_latitude);
                const destLng = parseFloat(p.destination_longitude);
                if (isValidCoord(destLat, destLng)) {
                    const key = `${destLat.toFixed(4)},${destLng.toFixed(4)}`;
                    if (!addedRingKeys.has(key)) {
                        addedRingKeys.add(key);
                        const theme = getRouteThemeColor(p);
                        rings.push({
                            lat: destLat,
                            lng: destLng,
                            maxR: 3.8,
                            propSpeed: 1.8,
                            repeatPeriod: 1500,
                            color: theme.nodeColor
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
                { lat: -6.1018, lng: 106.8837, color: '#34d399', radius: 0.65 }
            ];
            const addedDotKeys = new Set(['-6.1018,106.8837']);
            filtered.forEach(p => {
                const dLat = parseFloat(p.destination_latitude);
                const dLng = parseFloat(p.destination_longitude);
                if (isValidCoord(dLat, dLng)) {
                    const key = `${dLat.toFixed(4)},${dLng.toFixed(4)}`;
                    if (!addedDotKeys.has(key)) {
                        addedDotKeys.add(key);
                        const theme = getRouteThemeColor(p);
                        surfaceDots.push({
                            lat: dLat,
                            lng: dLng,
                            color: theme.nodeColor,
                            radius: 0.42
                        });
                    }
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
            const hubMarker = {
                lat: -6.1018,
                lng: 106.8837,
                altitude: 0,
                type: 'hub',
                title: 'PT Mayora Indah Tbk Global Trade Hub'
            };
            const markers = [hubMarker];

            const addedDestMarkers = new Set();
            activeMovingVehicles = [];
            activeStaticGlobeMarkers = [hubMarker];

            filtered.forEach((p, idx) => {
                const sLat = (p.origin_latitude !== null && p.origin_latitude !== undefined && p.origin_latitude !== '') ? parseFloat(p.origin_latitude) : -6.1018;
                const sLng = (p.origin_longitude !== null && p.origin_longitude !== undefined && p.origin_longitude !== '') ? parseFloat(p.origin_longitude) : 106.8837;
                const eLat = parseFloat(p.destination_latitude);
                const eLng = parseFloat(p.destination_longitude);

                if (!isValidCoord(sLat, sLng) || !isValidCoord(eLat, eLng)) return;

                const theme = getRouteThemeColor(p);
                const arcAlt = getRouteArcAltitude(p);

                // Global Destination Surface Pin (Asia, Europe, Middle East, Americas, Australia, Africa)
                const key = `${eLat.toFixed(3)},${eLng.toFixed(3)}`;
                if (!addedDestMarkers.has(key)) {
                    addedDestMarkers.add(key);
                    const destMarker = {
                        lat: eLat,
                        lng: eLng,
                        altitude: 0,
                        type: 'destination',
                        title: p.destination_label || p.destination || 'Destination Port',
                        point: p,
                        theme: theme
                    };
                    markers.push(destMarker);
                    activeStaticGlobeMarkers.push(destMarker);
                }

                // Active Dynamic Moving Vehicle along Spherical Trajectory Arch
                const trajectory = getShipmentTrajectory(p, sLat, sLng, eLat, eLng, arcAlt, p.transport_mode);
                const isAir = p.transport_mode === 'AIR';
                const isRoad = p.transport_mode === 'ROAD';
                const isDelivered = !!p.is_delivered || p.status === 'DELIVERED';
                const isPending = !!p.is_pending;
                const isTransit = !isDelivered && !isPending;
                const baseProgress = isDelivered ? 1.0 : (isPending ? (0.04 + ((idx * 0.025) % 0.09)) : ((p.progress_percent || 50) / 100.0));

                const speedRate = isAir ? 0.000075 : (isRoad ? 0.000055 : 0.000038);
                const initialPos = trajectory.eval3D(baseProgress);
                const vIcon = isAir ? window.ctSvgIcon('plane', 'h-3 w-3') : (isRoad ? window.ctSvgIcon('truck', 'h-3 w-3') : window.ctSvgIcon('ship', 'h-3 w-3'));

                const vehicle = {
                    type: 'moving_vehicle',
                    mode: p.transport_mode,
                    icon: vIcon,
                    title: p.shipment_number,
                    carrier: p.carrier || 'Fleet',
                    point: p,
                    theme: theme,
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
            });

            globeInstance
                .htmlElementsData(markers)
                .htmlLat(d => d.lat)
                .htmlLng(d => d.lng)
                .htmlAltitude(d => d.altitude || 0)
                .htmlTransitionDuration(0)
                .htmlElement(d => {
                    const el = document.createElement('div');
                    el.style.pointerEvents = 'none';

                    if (d.type === 'hub') {
                        el.className = 'globe-origin-marker';
                        d._domEl = el;
                        el.innerHTML = `
                            <div style="text-align: center; transform: translate(-50%, -100%); pointer-events: none;">
                                <div style="display: inline-flex; align-items: center; gap: 4px; background: rgba(6, 78, 59, 0.95); border: 1.5px solid #10b981; padding: 2px 7px; border-radius: 20px; color: #6ee7b7; font-size: 10px; font-weight: 800; box-shadow: 0 4px 15px rgba(16, 185, 129, 0.4); backdrop-filter: blur(4px); pointer-events: auto; cursor: pointer;">
                                    <span style="display:inline-flex;align-items:center;">${window.ctSvgIcon('factory', 'h-3 w-3')}</span>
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
                        d._domEl = el;
                        const isSelected = (selectedShipmentId !== null && d.point && d.point.id === selectedShipmentId);
                        const hasSelection = (selectedShipmentId !== null);
                        const destTheme = d.theme || (d.point ? getRouteThemeColor(d.point) : { base: '#38bdf8', nodeColor: '#38bdf8' });
                        const pinColor = destTheme.nodeColor || '#38bdf8';

                        el.style.opacity = hasSelection ? (isSelected ? '1.0' : '0.35') : '1.0';
                        el.style.zIndex = isSelected ? '50' : '20';

                        el.innerHTML = `
                            <div class="dest-token-wrapper" style="position: relative; pointer-events: none; transform: translate(-50%, -100%);">
                                <!-- Minimalist Beacon Pin -->
                                <div class="dest-beacon-dot" style="display: flex; align-items: center; justify-content: center; width: 14px; height: 14px; border-radius: 50%; background: rgba(15, 23, 42, 0.92); border: 2px solid ${pinColor}; box-shadow: 0 0 10px ${pinColor}; margin: 0 auto; transition: transform 0.2s ease; pointer-events: auto; cursor: pointer;">
                                    <div style="width: 4px; height: 4px; border-radius: 50%; background: #fff;"></div>
                                </div>
                                <div style="width: 1.5px; height: 5px; background: ${pinColor}; margin: 0 auto;"></div>

                                <!-- Tooltip only visible on hover -->
                                <div class="dest-hover-tooltip" style="display: none; position: absolute; bottom: 24px; left: 50%; transform: translateX(-50%); background: rgba(15, 23, 42, 0.95); border: 1.5px solid ${pinColor}; border-radius: 12px; padding: 4px 10px; color: ${pinColor}; font-size: 11px; font-weight: 700; box-shadow: 0 8px 24px rgba(0,0,0,0.7), 0 0 12px ${pinColor}; backdrop-filter: blur(4px); white-space: nowrap; pointer-events: none; z-index: 60;">
                                    <span style="display:inline-flex;align-items:center;gap:4px;">${window.ctSvgIcon('map-pin', 'h-3 w-3')} ${safeText(d.title)}</span>
                                </div>
                            </div>
                        `;

                        const tooltipEl = el.querySelector('.dest-hover-tooltip');
                        const beaconEl = el.querySelector('.dest-beacon-dot');

                        let beaconDownPos = null;
                        beaconEl.addEventListener('pointerdown', (e) => {
                            beaconDownPos = { x: e.clientX, y: e.clientY };
                            const canvas = document.querySelector('#globeCanvasMount canvas');
                            if (canvas) {
                                canvas.dispatchEvent(new PointerEvent('pointerdown', {
                                    bubbles: true, cancelable: true,
                                    clientX: e.clientX, clientY: e.clientY,
                                    screenX: e.screenX, screenY: e.screenY,
                                    button: e.button, buttons: e.buttons,
                                    pointerId: e.pointerId, pointerType: e.pointerType
                                }));
                            }
                        });

                        beaconEl.addEventListener('mouseenter', () => {
                            if (tooltipEl) tooltipEl.style.display = 'block';
                            beaconEl.style.transform = 'scale(1.35)';
                        });
                        beaconEl.addEventListener('mouseleave', () => {
                            if (!isSelected && tooltipEl) tooltipEl.style.display = 'none';
                            beaconEl.style.transform = 'scale(1)';
                        });

                        beaconEl.addEventListener('click', (e) => {
                            if (beaconDownPos) {
                                const dist = Math.hypot(e.clientX - beaconDownPos.x, e.clientY - beaconDownPos.y);
                                if (dist > 6) {
                                    e.stopPropagation();
                                    return;
                                }
                            }
                            e.stopPropagation();
                            if (d.point) selectShipmentRoute(d.point);
                        });
                    } else if (d.type === 'moving_vehicle') {
                        el.className = 'globe-moving-vehicle';
                        d._domEl = el;
                        const isAir = d.mode === 'AIR';
                        const isRoad = d.mode === 'ROAD';
                        const isDelivered = !!d.isDelivered;
                        const isPending = !!d.isPending;
                        const isTransit = !isDelivered && !isPending;
                        const progress = d.point.progress_percent !== undefined ? d.point.progress_percent : 50;

                        const vehTheme = d.theme || (d.point ? getRouteThemeColor(d.point) : { base: '#38bdf8', nodeColor: '#7dd3fc', accent: '#0284c7' });
                        const border = vehTheme.nodeColor || '#7dd3fc';
                        const glowColor = vehTheme.base || '#38bdf8';
                        const bg = 'rgba(15, 23, 42, 0.94)';
                        const rot = isAir ? (d.heading - 45) : d.heading;
                        const isSelected = (selectedShipmentId !== null && d.point && d.point.id === selectedShipmentId);

                        let badgeText = `${progress}%`;
                        let badgeBg = 'background: rgba(29, 78, 216, 0.25); color: #93c5fd; border: 1px solid rgba(29, 78, 216, 0.4);';
                        if (isAir) {
                            badgeBg = 'background: rgba(14, 165, 233, 0.25); color: #7dd3fc; border: 1px solid rgba(56, 189, 248, 0.4);';
                        } else if (isRoad) {
                            badgeBg = 'background: rgba(16, 185, 129, 0.25); color: #6ee7b7; border: 1px solid rgba(16, 185, 129, 0.4);';
                        }
                        if (isDelivered) {
                            badgeText = 'Tiba';
                            badgeBg = 'background: rgba(16, 185, 129, 0.25); color: #6ee7b7; border: 1px solid rgba(16, 185, 129, 0.4);';
                        } else if (isPending) {
                            badgeText = 'Siap';
                            badgeBg = 'background: rgba(148, 163, 184, 0.25); color: #cbd5e1; border: 1px solid rgba(148, 163, 184, 0.4);';
                        }

                        el.innerHTML = `
                            <div class="vehicle-token-wrapper" style="position: relative; transform: translate(-50%, -50%); pointer-events: none; user-select: none; text-align: center; transition: transform 0.12s ease-out;">
                                <!-- Compact Circular Token with Tangent Heading -->
                                <div class="vehicle-circle-pill" style="display: flex; align-items: center; justify-content: center; width: 24px; height: 24px; border-radius: 50%; background: ${bg}; border: 1.5px solid ${border}; box-shadow: 0 3px 10px rgba(0,0,0,0.65), 0 0 8px ${glowColor}; backdrop-filter: blur(4px); transition: transform 0.2s cubic-bezier(0.34, 1.56, 0.64, 1), box-shadow 0.2s ease; margin: 0 auto; pointer-events: auto; cursor: pointer; color: #ffffff;">
                                    <span class="vehicle-heading-icon" style="display: inline-flex; align-items: center; justify-content: center; transform: rotate(${rot.toFixed(1)}deg); line-height: 1; transition: transform 0.1s linear;">${d.icon}</span>
                                </div>
                                <!-- Mini Lifecycle Status Badge -->
                                <div class="vehicle-mini-badge" style="margin-top: 2px; display: ${isSelected || !isPending ? 'inline-block' : 'none'}; padding: 0.5px 4px; border-radius: 4px; font-size: 8px; font-weight: 800; font-family: monospace; white-space: nowrap; ${badgeBg}">
                                    ${badgeText}
                                </div>

                                <!-- Tooltip only visible on hover -->
                                <div class="vehicle-hover-tooltip" style="display: none; position: absolute; bottom: 38px; left: 50%; transform: translateX(-50%); background: rgba(7, 26, 45, 0.96); border: 1.5px solid ${border}; border-radius: 12px; padding: 6px 12px; color: #fff; font-family: 'DM Sans', sans-serif; box-shadow: 0 10px 25px rgba(0,0,0,0.7), 0 0 12px ${glowColor}; backdrop-filter: blur(6px); white-space: nowrap; pointer-events: none; z-index: 60; text-align: left; min-width: 170px;">
                                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px; border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 3px; margin-bottom: 3px;">
                                        <span style="font-size: 9px; font-weight: 800; text-transform: uppercase; color: ${glowColor};">${safeText(d.mode)} · ${safeText(d.carrier)}</span>
                                        <span style="color:#ffffff;display:inline-flex;align-items:center;">${d.icon}</span>
                                    </div>
                                    <div style="font-size: 11px; font-weight: 800; font-family: monospace; color: #fff;">${safeText(d.title)}</div>
                                    <div style="font-size: 10px; color: #cbd5e1; margin-top: 2px; display:flex; align-items:center; gap:4px;">${window.ctSvgIcon('map-pin', 'h-3 w-3')} &rarr; <strong style="color: #67e8f9;">${safeText(d.point.destination_label)}</strong></div>
                                    <div style="margin-top: 4px; padding-top: 3px; border-top: 1px solid rgba(255,255,255,0.1); display: flex; justify-content: space-between; font-size: 9px; color: #94a3b8;">
                                        <span>Progres: <strong style="color: #6ee7b7;">${progress}%</strong></span>
                                        <span>ETA: <strong style="color: #cbd5e1;">${safeText(d.point.eta || '—')}</strong></span>
                                    </div>
                                </div>
                            </div>
                        `;

                        // Cache DOM elements for high-performance animation & decluttering
                        d._iconEl = el.querySelector('.vehicle-heading-icon');
                        d._wrapperEl = el.querySelector('.vehicle-token-wrapper');
                        d._badgeEl = el.querySelector('.vehicle-mini-badge');
                        d._isHovered = false;
                        const tooltipEl = el.querySelector('.vehicle-hover-tooltip');
                        const pillEl = el.querySelector('.vehicle-circle-pill');

                        let pillDownPos = null;
                        pillEl.addEventListener('pointerdown', (e) => {
                            pillDownPos = { x: e.clientX, y: e.clientY };
                            const canvas = document.querySelector('#globeCanvasMount canvas');
                            if (canvas) {
                                canvas.dispatchEvent(new PointerEvent('pointerdown', {
                                    bubbles: true, cancelable: true,
                                    clientX: e.clientX, clientY: e.clientY,
                                    screenX: e.screenX, screenY: e.screenY,
                                    button: e.button, buttons: e.buttons,
                                    pointerId: e.pointerId, pointerType: e.pointerType
                                }));
                            }
                        });

                        pillEl.addEventListener('click', (e) => {
                            if (pillDownPos) {
                                const dist = Math.hypot(e.clientX - pillDownPos.x, e.clientY - pillDownPos.y);
                                if (dist > 10) {
                                    e.stopPropagation();
                                    return;
                                }
                            }
                            e.stopPropagation();
                            if (d.point) selectShipmentRoute(d.point);
                        });

                        pillEl.addEventListener('mouseenter', () => {
                            d._isHovered = true;
                            el.style.zIndex = '65';
                            if (tooltipEl) tooltipEl.style.display = 'block';
                            pillEl.style.transform = 'scale(1.25)';
                        });
                        pillEl.addEventListener('mouseleave', () => {
                            d._isHovered = false;
                            el.style.zIndex = isSelected ? '55' : '25';
                            if (!isSelected && tooltipEl) tooltipEl.style.display = 'none';
                            pillEl.style.transform = 'scale(1)';
                        });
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
