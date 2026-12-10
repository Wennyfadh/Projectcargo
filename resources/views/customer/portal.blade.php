@extends('layouts.app')

@section('title', __('messages.page_titles.customer_portal'))
@section('page-title', __('messages.nav.customer_portal'))

@push('head')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
    <script src="{{ asset('vendor/globe/globe.gl.min.js') }}"></script>
    <script>
        if (typeof Globe === 'undefined') {
            document.write('<script src="https://unpkg.com/globe.gl@2.46.2/dist/globe.gl.min.js"><\/script>');
        }
    </script>
    <style>
        .cust-globe-marker {
            pointer-events: none;
            user-select: none;
        }
    </style>
@endpush

@section('content')
<div class="space-y-5 sm:space-y-6 p-3.5 sm:p-5 md:p-8">
    <!-- Customer Welcome Banner (Burgundy Hero + Muted Gold Accent) -->
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-[#430917] via-[#5B0E20] to-[#7D1530] border-b-2 border-[#C9A24B] p-4 sm:p-6 text-white shadow-lg">
        <div class="relative z-10 flex flex-wrap items-center justify-between gap-4">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 border border-[#C9A24B]/35 px-3 py-1 text-xs font-semibold text-[#DFC57B] backdrop-blur">
                        <x-icon name="building" class="h-3.5 w-3.5" /> {{ auth()->user()->company_name ?? auth()->user()->name }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1 text-xs font-medium text-white/90 backdrop-blur">
                        <x-icon name="user" class="h-3.5 w-3.5" /> {{ auth()->user()->name }}@if(auth()->user()->job_title) · {{ auth()->user()->job_title }}@endif
                    </span>
                    @if(auth()->user()->phone)
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1 text-xs font-medium text-white/90 backdrop-blur">
                            <x-icon name="phone" class="h-3.5 w-3.5" /> {{ auth()->user()->phone }}
                        </span>
                    @endif
                </div>
                <h2 class="mt-2 text-xl sm:text-2xl font-bold tracking-tight text-white md:text-3xl">{{ __('messages.orders_page.portal_welcome') }}</h2>
                <p class="mt-1 max-w-2xl text-xs sm:text-sm text-rose-100/85">{{ __('messages.orders_page.portal_sub') }}</p>
            </div>
            <div class="flex w-full sm:w-auto flex-wrap items-center gap-2">
                <a href="{{ route('customer.orders.create') }}" class="flex-1 sm:flex-initial inline-flex items-center justify-center gap-1.5 rounded-xl bg-[#C9A24B] px-4 py-2.5 text-xs sm:text-sm font-extrabold text-[#430917] shadow-md transition hover:bg-[#B8963E]">
                    <x-icon name="shopping-cart" class="h-4 w-4" /> {{ __('messages.nav.customer_create_order') }}
                </a>
                <a href="{{ route('timeline.index') }}" class="flex-1 sm:flex-initial inline-flex items-center justify-center gap-1.5 rounded-xl border border-[#C9A24B]/50 bg-white/10 px-4 py-2.5 text-xs sm:text-sm font-bold text-white backdrop-blur transition hover:bg-white/20">
                    <x-icon name="clock" class="h-4 w-4" /> {{ __('messages.nav.customer_timeline') }}
                </a>
            </div>
        </div>
    </div>

    <!-- Customer KPI Summary (60% White Surface, Thin Gold/Burgundy Accent) -->
    <div class="grid grid-cols-2 gap-3 sm:gap-4 sm:grid-cols-2 lg:grid-cols-5">
        <div class="rounded-2xl border border-[#E8DFE1] border-t-2 border-t-[#B8963E] bg-white p-4 shadow-xs">
            <p class="text-xs font-bold uppercase tracking-wider text-[#5C5457]">{{ __('messages.orders_page.stat_pending') }}</p>
            <p class="mt-1 text-2xl font-black text-[#B8963E]">{{ $stats['pending_orders'] }}</p>
        </div>
        <div class="rounded-2xl border border-[#E8DFE1] border-t-2 border-t-[#7D1530] bg-white p-4 shadow-xs">
            <p class="text-xs font-bold uppercase tracking-wider text-[#5C5457]">{{ __('messages.orders_page.stat_approved') }}</p>
            <p class="mt-1 text-2xl font-black text-[#5B0E20]">{{ $stats['approved_orders'] }}</p>
        </div>
        <div class="rounded-2xl border border-[#E8DFE1] border-t-2 border-t-rose-700 bg-white p-4 shadow-xs">
            <p class="text-xs font-bold uppercase tracking-wider text-[#5C5457]">{{ __('messages.orders_page.stat_rejected') }}</p>
            <p class="mt-1 text-2xl font-black text-rose-800">{{ $stats['rejected_orders'] }}</p>
        </div>
        <div class="rounded-2xl border border-[#E8DFE1] border-t-2 border-t-[#7D1530] bg-white p-4 shadow-xs">
            <p class="text-xs font-bold uppercase tracking-wider text-[#5C5457]">{{ __('messages.orders_page.stat_in_transit') }}</p>
            <p class="mt-1 text-2xl font-black text-[#2A2A2A]">{{ $stats['active_shipments'] }}</p>
        </div>
        <div class="rounded-2xl border border-[#E8DFE1] border-t-2 border-t-emerald-600 bg-white p-4 shadow-xs">
            <p class="text-xs font-bold uppercase tracking-wider text-[#5C5457]">{{ __('messages.orders_page.stat_delivered') }}</p>
            <p class="mt-1 text-2xl font-black text-emerald-700">{{ $stats['delivered_shipments'] }}</p>
        </div>
    </div>

    <!-- Customer Scoped Real-Time 2D Map & 3D Globe -->
    <section class="rounded-2xl border border-slate-200 bg-white p-3.5 sm:p-5 shadow-sm">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="inline-flex items-center gap-2 font-bold text-slate-900">
                    <x-icon name="map" class="h-4 w-4 text-[#7D1530]" />
                    <span>{{ __('messages.orders_page.map_title') }}</span>
                </h3>
                <p class="text-xs text-slate-500">{{ __('messages.orders_page.map_sub') }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <!-- 2D vs Satellite HD vs 3D Switcher -->
                <div class="inline-flex flex-wrap items-center rounded-xl border border-slate-200 bg-slate-100 p-1 text-[11px] sm:text-xs shadow-inner">
                    <button type="button" id="btnCustMap2D" onclick="switchCustomerMapView('2D')" title="{{ __('messages.dashboard.map.view_2d_title') }}" class="inline-flex items-center gap-1 rounded-lg px-2.5 sm:px-3 py-1 font-bold bg-white text-navy-950 shadow-xs transition cursor-pointer">
                        <x-icon name="map" class="h-3.5 w-3.5" /> <span>{{ __('messages.dashboard.map.view_2d') }}</span>
                    </button>
                    <button type="button" id="btnCustMapSat" onclick="switchCustomerMapView('SATELLITE')" title="{{ __('messages.dashboard.map.view_satellite_title') }}" class="inline-flex items-center gap-1 rounded-lg px-2.5 sm:px-3 py-1 font-semibold text-slate-600 hover:text-slate-900 transition cursor-pointer">
                        <x-icon name="satellite" class="h-3.5 w-3.5" /> <span>{{ __('messages.dashboard.map.view_satellite') }}</span>
                    </button>
                    <button type="button" id="btnCustMap3D" onclick="switchCustomerMapView('3D')" title="{{ __('messages.dashboard.map.view_3d_title') }}" class="inline-flex items-center gap-1 rounded-lg px-2.5 sm:px-3 py-1 font-semibold text-slate-600 hover:text-slate-900 transition cursor-pointer">
                        <x-icon name="globe" class="h-3.5 w-3.5" /> <span>{{ __('messages.dashboard.map.view_3d') }}</span> <span class="ml-0.5 rounded bg-teal-500/20 px-1 py-0.5 text-[9px] font-black text-teal-700">3D</span>
                    </button>
                </div>

                <!-- Transport Mode Filter -->
                <div class="flex flex-wrap items-center gap-1 rounded-xl border border-slate-200 bg-slate-50 p-1 text-[11px] sm:text-xs">
                    <button type="button" onclick="filterCustMode('ALL')" id="custModa-ALL" class="inline-flex items-center gap-1 rounded-lg px-2 sm:px-2.5 py-1 font-bold bg-white text-navy-900 shadow-xs cursor-pointer"><x-icon name="globe" class="h-3.5 w-3.5" /> <span>{{ __('messages.dashboard.map.filter_all') }}</span></button>
                    <button type="button" onclick="filterCustMode('SEA')" id="custModa-SEA" class="inline-flex items-center gap-1 rounded-lg px-2 sm:px-2.5 py-1 font-medium text-slate-600 hover:text-slate-900 cursor-pointer"><x-icon name="ship" class="h-3.5 w-3.5" /> <span>{{ __('messages.dashboard.map.filter_sea') }}</span></button>
                    <button type="button" onclick="filterCustMode('ROAD')" id="custModa-ROAD" class="inline-flex items-center gap-1 rounded-lg px-2 sm:px-2.5 py-1 font-medium text-slate-600 hover:text-slate-900 cursor-pointer"><x-icon name="truck" class="h-3.5 w-3.5" /> <span>{{ __('messages.dashboard.map.filter_road') }}</span></button>
                </div>

                <!-- Real-time Sync Pill -->
                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] sm:text-xs font-semibold text-emerald-700 border border-emerald-200">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span>Live API · <span id="custMapLastSync">{{ now()->format('H:i:s') }}</span></span>
                </span>
            </div>
        </div>

        <div class="ct-map-stage h-[340px] sm:h-96 md:h-[440px] w-full rounded-xl">
            <!-- 2D Leaflet Map -->
            <div id="custMap2D" class="ct-map-layer ct-map-layer-active h-[340px] sm:h-96 md:h-[440px] w-full overflow-hidden rounded-xl border border-slate-200"></div>

            <!-- 3D Globe Container -->
            <div id="custGlobe3D" class="ct-map-layer ct-map-layer-inactive h-[340px] sm:h-96 md:h-[440px] w-full overflow-hidden rounded-xl border border-slate-800 bg-[#040d1a]">
                <div id="custGlobeMount" class="ct-globe-mount isolate z-0"></div>

                <!-- Top-right Globe Controls -->
                <div class="pointer-events-auto absolute top-2.5 right-2.5 sm:top-3 sm:right-3 z-30 flex items-center gap-1.5 sm:gap-2">
                    <button type="button" id="btnCustAutoRotate" onclick="toggleCustGlobeRotate()" class="flex items-center gap-1 sm:gap-1.5 rounded-xl border border-white/20 bg-navy-950/90 px-2.5 py-1 sm:px-3 sm:py-1.5 text-[11px] sm:text-xs font-bold text-cyan-300 shadow-xl backdrop-blur-md transition hover:bg-navy-900 cursor-pointer">
                        <span id="custAutoRotateIcon" class="inline-flex items-center animate-spin"><x-icon name="refresh-cw" class="h-3.5 w-3.5" /></span>
                        <span>{{ __('messages.dashboard.map.auto_rotate') }}</span>
                    </button>
                    <button type="button" onclick="resetCustGlobe()" class="flex items-center gap-1 sm:gap-1.5 rounded-xl border border-white/20 bg-navy-950/90 px-2.5 py-1 sm:px-3 sm:py-1.5 text-[11px] sm:text-xs font-bold text-slate-200 shadow-xl backdrop-blur-md transition hover:bg-navy-900 hover:text-white cursor-pointer">
                        <x-icon name="target" class="h-3.5 w-3.5 text-[#DFC57B]" />
                        <span>{{ __('messages.dashboard.map.reset_view') }}</span>
                    </button>
                </div>

                <!-- Bottom-left Legend -->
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
                </div>

                <!-- Floating Shipment Card on 3D Globe -->
                <div id="custGlobeCard" style="z-index: 9999;" class="hidden pointer-events-auto absolute top-12 left-2.5 right-2.5 sm:top-3 sm:left-3 sm:right-auto sm:w-[300px] max-h-[calc(100%-6.25rem)] sm:max-h-[calc(100%-4rem)] overflow-y-auto rounded-2xl border border-cyan-400/40 bg-navy-950/95 p-3 sm:p-4 text-white shadow-2xl backdrop-blur-md">
                    <div class="flex items-start justify-between gap-2 border-b border-white/10 pb-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <span id="cgModeIcon" class="inline-flex items-center text-cyan-300"><x-icon name="ship" class="h-5 w-5" /></span>
                            <div class="min-w-0 truncate">
                                <span id="cgCarrier" class="rounded bg-white/10 px-2 py-0.5 text-[10px] font-bold text-cyan-300 font-mono">CARRIER</span>
                                <h4 id="cgShipNo" class="text-sm font-black text-white truncate">CT-SHIPMENT</h4>
                            </div>
                        </div>
                        <button type="button" onclick="closeCustGlobeCard()" class="rounded-lg p-1 text-slate-400 hover:bg-white/10 hover:text-white cursor-pointer"><x-icon name="x" class="h-4 w-4" /></button>
                    </div>
                    <div class="mt-2.5 space-y-1.5 text-xs text-slate-300">
                        <div class="text-[11px] font-semibold text-cyan-200" id="cgProduct">Kopiko Candy</div>
                        <div class="flex justify-between gap-2"><span class="text-slate-400">{{ __('messages.dashboard.map.origin') }}:</span> <span id="cgOrigin" class="font-bold text-white">Jakarta</span></div>
                        <div class="flex justify-between gap-2"><span class="text-slate-400">{{ __('messages.dashboard.map.destination') }}:</span> <span id="cgDest" class="font-bold text-cyan-300 text-right">Manila</span></div>
                        <div class="flex justify-between gap-2"><span class="text-slate-400">{{ __('messages.dashboard.map.status') }}:</span> <span id="cgStatus" class="font-bold text-emerald-300">IN TRANSIT</span></div>
                        <div class="flex justify-between gap-2"><span class="text-slate-400">ETA:</span> <span id="cgEta" class="font-mono text-slate-200">—</span></div>
                    </div>
                    <div class="mt-3 pt-2.5 border-t border-white/10 flex items-center justify-between gap-2">
                        <a id="cgTimelineLink" href="#" class="inline-flex items-center gap-1 rounded-lg bg-[#C9A24B] px-3 py-1.5 text-xs font-extrabold text-[#430917] hover:bg-[#B8963E]"><x-icon name="clock" class="h-3.5 w-3.5" /> Timeline</a>
                        <a id="cgTrackLink" href="#" class="inline-flex items-center gap-1 rounded-lg bg-white/10 px-3 py-1.5 text-xs font-bold text-white hover:bg-white/20"><x-icon name="crosshair" class="h-3.5 w-3.5" /> {{ __('messages.shipments_page.btn_track') }}</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Recent Orders & Screening Status -->
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-slate-100 bg-slate-50/70 px-6 py-4">
            <h3 class="inline-flex items-center gap-2 font-bold text-slate-900">
                <x-icon name="package" class="h-4 w-4 text-[#7D1530]" />
                <span>{{ __('messages.nav.customer_orders') }}</span>
            </h3>
            <a href="{{ route('customer.orders.index') }}" class="text-xs font-bold text-ocean-700 hover:underline">{{ __('messages.dashboard.view_shipments') }}</a>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">{{ __('messages.orders_page.th_order_no') }}</th>
                        <th class="px-5 py-3">{{ __('messages.orders_page.th_product_qty') }}</th>
                        <th class="px-5 py-3">{{ __('messages.orders_page.th_destination') }}</th>
                        <th class="px-5 py-3">{{ __('messages.orders_page.th_screening_status') }}</th>
                        <th class="px-5 py-3 text-right">{{ __('messages.orders_page.th_tracking') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($recentOrders as $order)
                        <tr class="hover:bg-slate-50">
                            <td class="whitespace-nowrap px-5 py-3 font-mono font-bold text-slate-800">{{ $order->order_number }}</td>
                            <td class="px-5 py-3">
                                <div class="font-semibold text-slate-900">{{ $order->product_name }}</div>
                                <div class="text-xs text-slate-500">{{ number_format($order->quantity) }} Karton · {{ number_format($order->gross_weight_kg) }} Kg</div>
                            </td>
                            <td class="px-5 py-3 text-xs font-medium text-slate-700">{{ $order->destination?->name ?? '—' }}</td>
                            <td class="whitespace-nowrap px-5 py-3">
                                @if($order->status === 'pending_review')
                                    <span class="inline-flex items-center gap-1 whitespace-nowrap rounded-full bg-amber-100 px-2.5 py-1 text-xs font-bold text-amber-800"><x-icon name="hourglass" class="h-3.5 w-3.5" /> {{ __('messages.orders_page.status_pending_review') }}</span>
                                @elseif($order->status === 'approved')
                                    <span class="inline-flex items-center gap-1 whitespace-nowrap rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-bold text-emerald-800"><x-icon name="check-circle" class="h-3.5 w-3.5" /> {{ __('messages.orders_page.status_approved') }}</span>
                                @else
                                    <span class="inline-flex items-center gap-1 whitespace-nowrap rounded-full bg-rose-100 px-2.5 py-1 text-xs font-bold text-rose-800"><x-icon name="x-circle" class="h-3.5 w-3.5" /> {{ __('messages.orders_page.status_rejected') }}</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('customer.orders.nota', $order) }}" class="inline-flex items-center gap-1 rounded-lg border border-amber-300 bg-amber-50 px-2.5 py-1.5 text-xs font-bold text-amber-900 hover:bg-amber-100">
                                        🧾 {{ __('messages.orders_page.btn_nota') }}
                                    </a>
                                    @if($order->shipment)
                                        <a href="{{ route('timeline.show', $order->shipment) }}" class="inline-flex items-center gap-1 rounded-lg bg-ocean-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-ocean-700">
                                            <x-icon name="clock" class="h-3.5 w-3.5" /> {{ $order->shipment->shipment_number }}
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-10 text-center text-slate-500">{{ __('messages.orders_page.no_orders') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
@include('partials.registered-places-script')
<script>
    const custMapApiUrl = @json(route('customer.map_data'));
    let custRoutes = @json($routePoints);
    let custFilterMode = 'ALL';
    let custViewMode = '2D';
    let custSelectedId = null;

    const safeTxt = v => String(v ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));

    function getModePalette(mode) {
        if (mode === 'AIR') return { base: '#38bdf8', pulse: ['#e0f2fe', '#0284c7'], node: '#7dd3fc', iconName: 'plane', icon: window.ctSvgIcon('plane', 'h-3.5 w-3.5') };
        if (mode === 'ROAD') return { base: '#10b981', pulse: ['#d1fae5', '#059669'], node: '#34d399', iconName: 'truck', icon: window.ctSvgIcon('truck', 'h-3.5 w-3.5') };
        return { base: '#1d4ed8', pulse: ['#93c5fd', '#1e40af'], node: '#3b82f6', iconName: 'ship', icon: window.ctSvgIcon('ship', 'h-3.5 w-3.5') };
    }

    function toCartesian(lat, lng, alt = 0, R = 100) {
        const phi = (90 - lat) * Math.PI / 180;
        const theta = (90 - lng) * Math.PI / 180;
        const r = R * (1 + alt);
        return {
            x: r * Math.sin(phi) * Math.cos(theta),
            y: r * Math.cos(phi),
            z: r * Math.sin(phi) * Math.sin(theta)
        };
    }

    function toGeo(v) {
        const r = Math.sqrt(v.x * v.x + v.y * v.y + v.z * v.z) || 1;
        const phi = Math.acos(Math.max(-1, Math.min(1, v.y / r)));
        const theta = Math.atan2(v.z, v.x);
        let lat = 90 - phi * 180 / Math.PI;
        let lng = 90 - theta * 180 / Math.PI;
        while (lng > 180) lng -= 360;
        while (lng < -180) lng += 360;
        return { lat, lng };
    }

    function slerpVec(u0, u1, t) {
        const dot = Math.max(-0.9999, Math.min(0.9999, u0.x * u1.x + u0.y * u1.y + u0.z * u1.z));
        const theta = Math.acos(dot);
        if (Math.abs(theta) < 0.001) {
            return { x: (1 - t) * u0.x + t * u1.x, y: (1 - t) * u0.y + t * u1.y, z: (1 - t) * u0.z + t * u1.z };
        }
        const s0 = Math.sin((1 - t) * theta) / Math.sin(theta);
        const s1 = Math.sin(t * theta) / Math.sin(theta);
        return { x: u0.x * s0 + u1.x * s1, y: u0.y * s0 + u1.y * s1, z: u0.z * s0 + u1.z * s1 };
    }

    function calcBearing(lat1, lng1, lat2, lng2) {
        const r = Math.PI / 180;
        const p1 = lat1 * r, p2 = lat2 * r, dl = (lng2 - lng1) * r;
        const y = Math.sin(dl) * Math.cos(p2);
        const x = Math.cos(p1) * Math.sin(p2) - Math.sin(p1) * Math.cos(p2) * Math.cos(dl);
        return ((Math.atan2(y, x) * 180 / Math.PI) + 360) % 360;
    }

    function buildTrajectory(r) {
        const pA = toCartesian(r.origin_latitude, r.origin_longitude, 0, 1);
        const pB = toCartesian(r.destination_latitude, r.destination_longitude, 0, 1);
        const isTransPac = (r.origin_longitude > 90 && r.destination_longitude < -100);
        const dRad = Math.acos(Math.max(-1, Math.min(1, pA.x * pB.x + pA.y * pB.y + pA.z * pB.z)));
        const sagAlt = 0.06 + (1 - Math.cos(dRad / 2)) * 0.55;
        const arcAlt = r.transport_mode === 'AIR' ? Math.max(sagAlt + 0.06, 0.22) : (r.transport_mode === 'ROAD' ? Math.max(sagAlt, 0.04) : Math.min(0.40, sagAlt + 0.02));

        return {
            arcAlt,
            eval2D(t) {
                const u = slerpVec(pA, pB, t);
                const g = toGeo(u);
                let lng = g.lng;
                if (isTransPac && lng < 0) lng += 360;
                const gn = toGeo(slerpVec(pA, pB, Math.min(1, t + 0.015)));
                return { lat: g.lat, lng, heading: calcBearing(g.lat, g.lng, gn.lat, gn.lng) };
            },
            eval3D(t) {
                const u = slerpVec(pA, pB, t);
                const g = toGeo(u);
                const gn = toGeo(slerpVec(pA, pB, Math.min(1, t + 0.015)));
                const alt = 4 * arcAlt * t * (1 - t);
                const R = 100 * (1 + alt);
                return {
                    x: u.x * R, y: u.y * R, z: u.z * R,
                    lat: g.lat, lng: g.lng, alt,
                    heading: calcBearing(g.lat, g.lng, gn.lat, gn.lng)
                };
            },
            get2DPoints(steps = 50) {
                const pts = [];
                for (let i = 0; i <= steps; i++) {
                    const p = this.eval2D(i / steps);
                    pts.push([p.lat, p.lng]);
                }
                return pts;
            }
        };
    }

    // 1. 2D Leaflet Map Engine
    const custMaxZoom = {{ (int) config('services.maps.max_zoom', 20) }};
    const custSatNativeZoom = {{ (int) config('services.maps.satellite_native_max_zoom', 19) }};

    const custMap = L.map('custMap2D', {
        worldCopyJump: false,
        minZoom: 2,
        maxZoom: custMaxZoom,
        maxBounds: [[-82, -135], [84, 290]],
        maxBoundsViscosity: 0.95
    }).setView([-2, 115], 3);

    const custTileBounds = [[-85.0511, -540], [85.0511, 540]];

    const custStreetTiles = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}', {
        attribution: 'Tiles &copy; Esri',
        maxNativeZoom: 17,
        maxZoom: custMaxZoom,
        noWrap: false,
        bounds: custTileBounds
    }).addTo(custMap);

    const custOsmTiles = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors',
        maxNativeZoom: 19,
        maxZoom: custMaxZoom,
        noWrap: false,
        bounds: custTileBounds
    });

    const custSatelliteTiles = L.tileLayer(@json(config('services.maps.satellite_tile_url')), {
        attribution: 'Tiles &copy; Esri &mdash; Source: Esri, Maxar, Earthstar Geographics',
        maxNativeZoom: custSatNativeZoom,
        maxZoom: custMaxZoom,
        noWrap: false,
        bounds: custTileBounds
    });

    const custSatelliteLabels = L.tileLayer(@json(config('services.maps.satellite_labels_url')), {
        attribution: '&copy; CARTO',
        subdomains: 'abcd',
        maxNativeZoom: 19,
        maxZoom: custMaxZoom,
        noWrap: false,
        bounds: custTileBounds
    });

    let custSatErrCount = 0;
    custSatelliteTiles.on('tileerror', () => {
        custSatErrCount++;
        if (custSatErrCount >= 6 && custMap.hasLayer(custSatelliteTiles)) {
            custMap.removeLayer(custSatelliteTiles);
            if (custMap.hasLayer(custSatelliteLabels)) custMap.removeLayer(custSatelliteLabels);
            if (!custMap.hasLayer(custStreetTiles)) custStreetTiles.addTo(custMap);
            custSatErrCount = 0;
        }
    });

    const custPlacesLayer = renderCargoTracePlaces2D(custMap);
    const custSatLabel = @json(__('messages.dashboard.map.satellite_hybrid'));
    L.control.layers({
        'World Street Map': custStreetTiles,
        'OpenStreetMap': custOsmTiles,
        [custSatLabel]: custSatelliteTiles
    }, custPlacesLayer ? { 'Tempat & Toko Terdaftar': custPlacesLayer } : null, { position: 'topleft' }).addTo(custMap);

    custMap.on('baselayerchange', (e) => {
        if (e.layer === custSatelliteTiles) {
            if (!custMap.hasLayer(custSatelliteLabels)) custSatelliteLabels.addTo(custMap);
        } else if (custMap.hasLayer(custSatelliteLabels)) {
            custMap.removeLayer(custSatelliteLabels);
        }
    });

    const custLayerGroup = L.layerGroup().addTo(custMap);
    let cust2DItems = [];
    let cust2DAnim = null;

    function buildVehicleIconHtml(r, heading) {
        const pal = getModePalette(r.transport_mode);
        const rot = r.transport_mode === 'AIR' ? (heading - 45) : heading;
        const badge = r.is_delivered ? 'Tiba' : (r.is_pending ? 'Siap' : `${r.progress_percent}%`);
        const badgeCls = r.is_delivered ? 'bg-emerald-50 text-emerald-700 border-emerald-300' : 'bg-slate-50 text-slate-800 border-slate-300';
        return `
            <div class="relative flex flex-col items-center select-none cursor-pointer">
                <div class="flex items-center justify-center w-7 h-7 rounded-full shadow-md text-white" style="background:${pal.base}; border:1.5px solid ${pal.node};">
                    <span class="cust-v-icon inline-flex items-center justify-center leading-none" style="transform:rotate(${rot.toFixed(1)}deg);">${pal.icon}</span>
                </div>
                <div class="mt-0.5 rounded px-1 text-[9px] font-bold border ${badgeCls}">${badge}</div>
            </div>
        `;
    }

    function renderCustomer2DMap(fit = false) {
        custLayerGroup.clearLayers();
        cust2DItems = [];
        const filtered = custRoutes.filter(r => custFilterMode === 'ALL' || r.transport_mode === custFilterMode);
        const bounds = [[-6.1018, 106.8837]];

        // Mayora Origin Hub
        L.marker([-6.1018, 106.8837], {
            icon: L.divIcon({
                html: `<div class="flex items-center justify-center w-7 h-7 rounded-full bg-emerald-600 border-2 border-white shadow-lg text-white">${window.ctSvgIcon('factory', 'h-3.5 w-3.5')}</div>`,
                className: 'cust-hub-pin', iconSize: [28, 28], iconAnchor: [14, 14]
            })
        }).bindPopup(`<strong class="inline-flex items-center gap-1">${window.ctSvgIcon('factory', 'h-3.5 w-3.5 text-emerald-700')} PT Mayora Indah Tbk Hub</strong><br>Jakarta / Tanjung Priok`).addTo(custLayerGroup);

        filtered.forEach((r, idx) => {
            const pal = getModePalette(r.transport_mode);
            const traj = buildTrajectory(r);
            const pts = traj.get2DPoints(50);
            pts.forEach(p => bounds.push(p));

            const custRoutePane = ensureCargoTraceRoutePane(custMap);
            const custWeight = r.transport_mode === 'ROAD' ? 4.2 : (r.transport_mode === 'AIR' ? 3.2 : 3.8);
            L.polyline(pts, {
                pane: custRoutePane,
                color: '#ffffff',
                weight: custWeight + 3.2,
                dashArray: r.transport_mode === 'AIR' ? '6, 6' : null,
                opacity: 0.85,
                lineCap: 'round',
                lineJoin: 'round',
                interactive: false
            }).addTo(custLayerGroup);

            L.polyline(pts, {
                pane: custRoutePane,
                color: pal.base,
                weight: custWeight,
                dashArray: r.transport_mode === 'AIR' ? '6, 6' : null,
                opacity: 0.96,
                lineCap: 'round',
                lineJoin: 'round'
            }).addTo(custLayerGroup);

            const destPt = pts[pts.length - 1];
            L.circleMarker(destPt, { radius: 5.5, color: pal.node, fillColor: '#0f172a', fillOpacity: 1, weight: 2 })
                .bindPopup(`<strong>${safeTxt(r.destination_label)}</strong>`).addTo(custLayerGroup);

            const baseT = r.is_delivered ? 1.0 : (r.is_pending ? (0.04 + (idx * 0.02)) : ((r.progress_percent || 50) / 100));
            const initPos = traj.eval2D(baseT);
            const marker = L.marker([initPos.lat, initPos.lng], {
                icon: L.divIcon({
                    html: buildVehicleIconHtml(r, initPos.heading),
                    className: 'cust-moving-2d', iconSize: [32, 40], iconAnchor: [16, 16]
                }),
                zIndexOffset: 400
            }).bindPopup(`
                <div class="p-1 text-xs min-w-[200px]">
                    <div class="inline-flex items-center gap-1.5 font-bold text-slate-900">${pal.icon} <span>${safeTxt(r.shipment_number)}</span></div>
                    <div class="text-slate-600 mt-0.5">${safeTxt(r.product_summary)}</div>
                    <div class="inline-flex items-center gap-1 text-slate-500 mt-1">${window.ctSvgIcon('map-pin', 'h-3 w-3 text-[#7D1530]')} <span>${safeTxt(r.origin_city)} &rarr; <strong>${safeTxt(r.destination_label)}</strong></span></div>
                    <div class="mt-2 flex gap-3">
                        <a href="${r.timeline_url}" class="inline-flex items-center gap-1 font-bold text-ocean-700 hover:underline">${window.ctSvgIcon('clock', 'h-3 w-3')} Timeline</a>
                        <a href="${r.tracking_url}" class="inline-flex items-center gap-1 font-bold text-slate-600 hover:underline">${window.ctSvgIcon('crosshair', 'h-3 w-3')} Live Track</a>
                    </div>
                </div>
            `).on('click', () => { custSelectedId = r.id; }).addTo(custLayerGroup);

            if (custSelectedId === r.id) {
                setTimeout(() => marker.openPopup(), 120);
            }

            cust2DItems.push({ r, traj, marker, baseT, speed: r.transport_mode === 'AIR' ? 0.00004 : 0.00002 });
        });

        if (fit && bounds.length > 1) {
            custMap.fitBounds(bounds, { padding: [45, 45] });
        }

        if (cust2DAnim) cancelAnimationFrame(cust2DAnim);
        const t0 = performance.now();
        function tick2D(now) {
            if (custViewMode === '3D') return;
            const elapsed = now - t0;
            cust2DItems.forEach(item => {
                if (item.r.is_delivered || item.r.is_pending) return;
                const delta = ((elapsed * item.speed) % 0.04) - 0.02;
                const pos = item.traj.eval2D(Math.max(0.01, Math.min(0.99, item.baseT + delta)));
                item.marker.setLatLng([pos.lat, pos.lng]);
                const el = item.marker.getElement();
                if (el) {
                    const ico = el.querySelector('.cust-v-icon');
                    if (ico) ico.style.transform = `rotate(${(item.r.transport_mode === 'AIR' ? pos.heading - 45 : pos.heading).toFixed(1)}deg)`;
                }
            });
            cust2DAnim = requestAnimationFrame(tick2D);
        }
        cust2DAnim = requestAnimationFrame(tick2D);
    }

    // 2. 3D Globe Engine (Globe.gl)
    let custGlobe = null;
    let cust3DAnim = null;
    let cust3DVehicles = [];
    let custAutoRotate = true;

    function isOccluded(pos, camPos) {
        if (!camPos) return false;
        const camLen = Math.sqrt(camPos.x * camPos.x + camPos.y * camPos.y + camPos.z * camPos.z) || 1;
        const dot = pos.x * camPos.x + pos.y * camPos.y + pos.z * camPos.z;
        if (dot < 10500) return true;
        const vx = pos.x - camPos.x, vy = pos.y - camPos.y, vz = pos.z - camPos.z;
        const vLen = Math.sqrt(vx * vx + vy * vy + vz * vz) || 1;
        const vDotF = -(vx * camPos.x + vy * camPos.y + vz * camPos.z) / camLen;
        const cosB = Math.max(-1, Math.min(1, vDotF / vLen));
        return Math.sqrt(Math.max(0, 1 - cosB * cosB)) > (88 / camLen);
    }

    function renderCustomer3DGlobe() {
        if (!custGlobe) return;
        const filtered = custRoutes.filter(r => custFilterMode === 'ALL' || r.transport_mode === custFilterMode);
        const arcs = [];
        const markers = [{ type: 'hub', lat: -6.1018, lng: 106.8837, altitude: 0 }];
        cust3DVehicles = [];

        filtered.forEach((r, idx) => {
            const pal = getModePalette(r.transport_mode);
            const traj = buildTrajectory(r);

            arcs.push({
                startLat: r.origin_latitude, startLng: r.origin_longitude,
                endLat: r.destination_latitude, endLng: r.destination_longitude,
                color: pal.base, alt: traj.arcAlt, stroke: 2.0, dashLen: 1, dashGap: 0, anim: 0, r
            });
            arcs.push({
                startLat: r.origin_latitude, startLng: r.origin_longitude,
                endLat: r.destination_latitude, endLng: r.destination_longitude,
                color: pal.pulse, alt: traj.arcAlt, stroke: 3.0, dashLen: 0.35, dashGap: 0.65, anim: 1800, r
            });

            const baseT = r.is_delivered ? 1.0 : (r.is_pending ? (0.04 + (idx * 0.02)) : ((r.progress_percent || 50) / 100));
            const p0 = traj.eval3D(baseT);
            const veh = {
                type: 'vehicle',
                r, pal, traj, baseT,
                speed: r.transport_mode === 'AIR' ? 0.00007 : 0.00004,
                lat: p0.lat, lng: p0.lng, altitude: p0.alt, heading: p0.heading
            };
            cust3DVehicles.push(veh);
            markers.push(veh);
        });

        custGlobe
            .arcsData(arcs)
            .arcStartLat(d => d.startLat).arcStartLng(d => d.startLng)
            .arcEndLat(d => d.endLat).arcEndLng(d => d.endLng)
            .arcColor(d => d.color).arcAltitude(d => d.alt).arcStroke(d => d.stroke)
            .arcDashLength(d => d.dashLen).arcDashGap(d => d.dashGap).arcDashAnimateTime(d => d.anim)
            .onArcClick(d => openCustGlobeCard(d.r))
            .htmlElementsData(markers)
            .htmlLat(d => d.lat).htmlLng(d => d.lng).htmlAltitude(d => d.altitude || 0)
            .htmlTransitionDuration(0)
            .htmlElement(d => {
                const el = document.createElement('div');
                el.className = 'cust-globe-marker';
                d._el = el;
                if (d.type === 'hub') {
                    el.innerHTML = `<div style="transform:translate(-50%,-100%);pointer-events:none;text-align:center;"><div style="display:inline-flex;align-items:center;gap:4px;background:rgba(6,78,59,0.95);border:1.5px solid #10b981;padding:2px 7px;border-radius:16px;color:#6ee7b7;font-size:10px;font-weight:800;">${window.ctSvgIcon('factory', 'h-3 w-3')} MAYORA HUB</div></div>`;
                } else {
                    const rot = d.r.transport_mode === 'AIR' ? (d.heading - 45) : d.heading;
                    const badge = d.r.is_delivered ? 'Tiba' : (d.r.is_pending ? 'Siap' : `${d.r.progress_percent}%`);
                    el.innerHTML = `
                        <div class="cg-wrap" style="transform:translate(-50%,-50%);pointer-events:none;text-align:center;">
                            <div class="cg-pill" style="display:flex;align-items:center;justify-content:center;width:26px;height:26px;border-radius:50%;background:rgba(15,23,42,0.94);border:1.5px solid ${d.pal.node};box-shadow:0 0 10px ${d.pal.base};pointer-events:auto;cursor:pointer;margin:0 auto;color:#ffffff;">
                                <span class="cg-ico" style="display:inline-flex;align-items:center;justify-content:center;transform:rotate(${rot.toFixed(1)}deg);">${d.pal.icon}</span>
                            </div>
                            <div style="margin-top:2px;padding:0.5px 4px;border-radius:4px;font-size:8px;font-weight:800;font-family:monospace;background:rgba(15,23,42,0.9);color:${d.pal.node};border:1px solid ${d.pal.base};">${badge}</div>
                        </div>
                    `;
                    d._ico = el.querySelector('.cg-ico');
                    const pill = el.querySelector('.cg-pill');
                    pill.addEventListener('click', (e) => {
                        e.stopPropagation();
                        openCustGlobeCard(d.r);
                    });
                }
                return el;
            });

        if (cust3DAnim) cancelAnimationFrame(cust3DAnim);
        const t0 = performance.now();
        function tick3D(now) {
            if (custViewMode !== '3D' || !custGlobe) return;
            const elapsed = now - t0;
            const cam = custGlobe.camera ? custGlobe.camera() : null;
            const camPos = cam ? cam.position : null;

            cust3DVehicles.forEach(v => {
                const t = (v.r.is_delivered || v.r.is_pending) ? v.baseT : Math.max(0.01, Math.min(0.99, v.baseT + (((elapsed * v.speed) % 0.04) - 0.02)));
                const pos = v.traj.eval3D(t);
                const obj = v.__threeObj || v.__threeObjHtml;
                if (obj) {
                    obj.position.set(pos.x, pos.y, pos.z);
                    if (v._ico) v._ico.style.transform = `rotate(${(v.r.transport_mode === 'AIR' ? pos.heading - 45 : pos.heading).toFixed(1)}deg)`;
                    const dom = obj.element || v._el;
                    if (dom) {
                        const occ = isOccluded(pos, camPos);
                        dom.style.opacity = occ ? '0' : '1';
                        dom.style.visibility = occ ? 'hidden' : 'visible';
                    }
                }
            });
            cust3DAnim = requestAnimationFrame(tick3D);
        }
        cust3DAnim = requestAnimationFrame(tick3D);
    }

    window.openCustGlobeCard = function(r) {
        if (!r) return;
        custSelectedId = r.id;
        const pal = getModePalette(r.transport_mode);
        document.getElementById('cgModeIcon').innerHTML = window.ctSvgIcon(pal.iconName || 'ship', 'h-5 w-5');
        document.getElementById('cgCarrier').textContent = r.carrier;
        document.getElementById('cgShipNo').textContent = r.shipment_number;
        document.getElementById('cgProduct').textContent = r.product_summary;
        document.getElementById('cgOrigin').textContent = r.origin_city;
        document.getElementById('cgDest').textContent = r.destination_label;
        document.getElementById('cgStatus').textContent = r.status_label || r.status;
        document.getElementById('cgEta').textContent = r.eta;
        document.getElementById('cgTimelineLink').href = r.timeline_url;
        document.getElementById('cgTrackLink').href = r.tracking_url;
        document.getElementById('custGlobeCard').classList.remove('hidden');
    };

    window.closeCustGlobeCard = function() {
        custSelectedId = null;
        document.getElementById('custGlobeCard').classList.add('hidden');
    };

    window.filterCustMode = function(mode) {
        custFilterMode = mode;
        ['ALL', 'SEA', 'ROAD'].forEach(m => {
            const b = document.getElementById(`custModa-${m}`);
            if (b) b.className = m === mode ? 'inline-flex items-center gap-1 rounded-lg px-2 sm:px-2.5 py-1 font-bold bg-white text-navy-900 shadow-xs cursor-pointer' : 'inline-flex items-center gap-1 rounded-lg px-2 sm:px-2.5 py-1 font-medium text-slate-600 hover:text-slate-900 cursor-pointer';
        });
        renderCustomer2DMap(false);
        if (custViewMode === '3D') renderCustomer3DGlobe();
    };

    window.toggleCustGlobeRotate = function() {
        if (!custGlobe) return;
        custAutoRotate = !custAutoRotate;
        custGlobe.controls().autoRotate = custAutoRotate;
        const ico = document.getElementById('custAutoRotateIcon');
        if (ico) ico.className = custAutoRotate ? 'inline-block animate-spin' : 'inline-block';
    };

    window.resetCustGlobe = function() {
        if (custGlobe) custGlobe.pointOfView({ lat: 5, lng: 112, altitude: 2.1 }, 1000);
    };

    window.switchCustomerMapView = function(mode) {
        const was3D = (custViewMode === '3D');
        const going3D = (mode === '3D');
        if (was3D !== going3D && typeof window.ctAcquireViewLock === 'function' && !window.ctAcquireViewLock('cust_map', 520)) {
            return;
        }

        custViewMode = mode;
        const el2d = document.getElementById('custMap2D');
        const el3d = document.getElementById('custGlobe3D');
        const b2d = document.getElementById('btnCustMap2D');
        const bSat = document.getElementById('btnCustMapSat');
        const b3d = document.getElementById('btnCustMap3D');

        if (going3D) {
            b3d.className = 'rounded-lg px-3 py-1 font-bold bg-white text-navy-950 shadow-xs transition cursor-pointer';
            b2d.className = 'rounded-lg px-3 py-1 font-semibold text-slate-600 hover:text-slate-900 transition cursor-pointer';
            if (bSat) bSat.className = 'rounded-lg px-3 py-1 font-semibold text-slate-600 hover:text-slate-900 transition cursor-pointer';

            if (!custGlobe && typeof Globe !== 'undefined') {
                const mount = document.getElementById('custGlobeMount');
                custGlobe = Globe()(mount)
                    .globeImageUrl("{{ asset('vendor/globe/earth-blue-marble.jpg') }}")
                    .backgroundImageUrl("{{ asset('vendor/globe/night-sky.png') }}")
                    .showAtmosphere(true)
                    .atmosphereColor('#9A213F')
                    .atmosphereAltitude(0.25)
                    .width(mount.clientWidth || el3d.clientWidth || 800)
                    .height(mount.clientHeight || el3d.clientHeight || 440);
                custGlobe.pointOfView({ lat: 5, lng: 112, altitude: 2.1 }, 0);
                custGlobe.controls().autoRotate = true;
                custGlobe.controls().autoRotateSpeed = 0.6;
                custGlobe.controls().rotateSpeed = 1.25;
                custGlobe.controls().minDistance = 104;
                custGlobe.controls().maxDistance = 520;
                custGlobe.controls().zoomSpeed = 1.25;
                applyCargoTraceGlobeLabels(custGlobe);
                if (typeof window.ctBindGlobeResize === 'function') {
                    window.ctBindGlobeResize(mount, () => custGlobe);
                }
            }
            if (custGlobe) {
                custGlobe.resumeAnimation && custGlobe.resumeAnimation();
                if (!was3D) {
                    custGlobe.pointOfView({ lat: 5, lng: 112, altitude: 2.1 }, 450);
                }
            }
            renderCustomer3DGlobe();
            if (custSelectedId !== null) {
                const selR = custRoutes.find(r => r.id === custSelectedId);
                if (selR) openCustGlobeCard(selR);
            }

            window.ctCrossFadeMapLayers(el3d, el2d, () => {
                if (custGlobe) {
                    const mount = document.getElementById('custGlobeMount');
                    if (mount && typeof window.ctCenterAndResizeGlobe === 'function') {
                        window.ctCenterAndResizeGlobe(mount, custGlobe);
                    }
                }
            });
        } else {
            const isSat = mode === 'SATELLITE';
            if (isSat) {
                if (bSat) bSat.className = 'rounded-lg px-3 py-1 font-bold bg-indigo-950 text-cyan-300 shadow-xs transition cursor-pointer';
                b2d.className = 'rounded-lg px-3 py-1 font-semibold text-slate-600 hover:text-slate-900 transition cursor-pointer';
                if (custMap.hasLayer(custStreetTiles)) custMap.removeLayer(custStreetTiles);
                if (custMap.hasLayer(custOsmTiles)) custMap.removeLayer(custOsmTiles);
                if (!custMap.hasLayer(custSatelliteTiles)) custSatelliteTiles.addTo(custMap);
                if (!custMap.hasLayer(custSatelliteLabels)) custSatelliteLabels.addTo(custMap);
            } else {
                b2d.className = 'rounded-lg px-3 py-1 font-bold bg-white text-navy-950 shadow-xs transition cursor-pointer';
                if (bSat) bSat.className = 'rounded-lg px-3 py-1 font-semibold text-slate-600 hover:text-slate-900 transition cursor-pointer';
                if (custMap.hasLayer(custSatelliteTiles)) custMap.removeLayer(custSatelliteTiles);
                if (custMap.hasLayer(custSatelliteLabels)) custMap.removeLayer(custSatelliteLabels);
                if (!custMap.hasLayer(custStreetTiles) && !custMap.hasLayer(custOsmTiles)) custStreetTiles.addTo(custMap);
            }
            b3d.className = 'rounded-lg px-3 py-1 font-semibold text-slate-600 hover:text-slate-900 transition cursor-pointer';

            if (was3D && custGlobe && typeof window.ctSyncCamera3Dto2D === 'function') {
                window.ctSyncCamera3Dto2D(custGlobe, custMap);
            }

            window.ctCrossFadeMapLayers(el2d, el3d, () => {
                custMap.invalidateSize(true);
            });
            renderCustomer2DMap(false);
        }
    };

    // Initial render
    renderCustomer2DMap(true);

    // 3. Real-Time Customer Map API Polling (Every 10 seconds)
    async function pollCustomerMapData() {
        try {
            const res = await fetch(custMapApiUrl, { headers: { 'Accept': 'application/json' } });
            if (!res.ok) return;
            const data = await res.json();
            if (Array.isArray(data.route_points)) {
                custRoutes = data.route_points;
                const syncEl = document.getElementById('custMapLastSync');
                if (syncEl && data.synced_at) syncEl.textContent = data.synced_at;
                if (custViewMode === '2D') renderCustomer2DMap(false);
                if (custViewMode === '3D') renderCustomer3DGlobe();
            }
        } catch (err) {
            console.warn('Customer map poll error:', err);
        }
    }
    setInterval(pollCustomerMapData, 10000);
</script>
@endpush
