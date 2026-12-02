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
@endpush

@section('content')
<div class="space-y-6 p-5 md:p-8">
    <!-- Customer Welcome Banner -->
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-navy-950 via-ocean-700 to-teal-700 p-6 text-white shadow-lg">
        <div class="relative z-10 flex flex-wrap items-center justify-between gap-4">
            <div>
                <div class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold text-cyan-200 backdrop-blur">
                    <span>🏢 {{ auth()->user()->company_name ?? auth()->user()->name }}</span>
                </div>
                <h2 class="mt-2 text-2xl font-bold tracking-tight md:text-3xl">{{ __('messages.orders_page.portal_welcome') }}</h2>
                <p class="mt-1 max-w-2xl text-sm text-slate-200">{{ __('messages.orders_page.portal_sub') }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('customer.orders.create') }}" class="rounded-xl bg-cyan-400 px-4 py-2.5 text-sm font-extrabold text-navy-950 shadow-md transition hover:bg-cyan-300">
                    🛒 {{ __('messages.nav.customer_create_order') }}
                </a>
                <a href="{{ route('timeline.index') }}" class="rounded-xl border border-white/25 bg-white/10 px-4 py-2.5 text-sm font-bold text-white backdrop-blur transition hover:bg-white/20">
                    ⏱️ {{ __('messages.nav.customer_timeline') }}
                </a>
            </div>
        </div>
    </div>

    <!-- Customer KPI Summary -->
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
        <div class="rounded-2xl border border-amber-200 bg-amber-50/70 p-4 shadow-xs">
            <p class="text-xs font-bold uppercase tracking-wider text-amber-700">{{ __('messages.orders_page.stat_pending') }}</p>
            <p class="mt-1 text-2xl font-black text-amber-900">{{ $stats['pending_orders'] }}</p>
        </div>
        <div class="rounded-2xl border border-cyan-200 bg-cyan-50/70 p-4 shadow-xs">
            <p class="text-xs font-bold uppercase tracking-wider text-cyan-700">{{ __('messages.orders_page.stat_approved') }}</p>
            <p class="mt-1 text-2xl font-black text-cyan-900">{{ $stats['approved_orders'] }}</p>
        </div>
        <div class="rounded-2xl border border-rose-200 bg-rose-50/70 p-4 shadow-xs">
            <p class="text-xs font-bold uppercase tracking-wider text-rose-700">{{ __('messages.orders_page.stat_rejected') }}</p>
            <p class="mt-1 text-2xl font-black text-rose-900">{{ $stats['rejected_orders'] }}</p>
        </div>
        <div class="rounded-2xl border border-blue-200 bg-blue-50/70 p-4 shadow-xs">
            <p class="text-xs font-bold uppercase tracking-wider text-blue-700">{{ __('messages.orders_page.stat_in_transit') }}</p>
            <p class="mt-1 text-2xl font-black text-blue-900">{{ $stats['active_shipments'] }}</p>
        </div>
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50/70 p-4 shadow-xs">
            <p class="text-xs font-bold uppercase tracking-wider text-emerald-700">{{ __('messages.orders_page.stat_delivered') }}</p>
            <p class="mt-1 text-2xl font-black text-emerald-900">{{ $stats['delivered_shipments'] }}</p>
        </div>
    </div>

    <!-- Customer Scoped 2D Map & 3D Globe -->
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="font-bold text-slate-900">🗺️ {{ __('messages.orders_page.map_title') }}</h3>
                <p class="text-xs text-slate-500">{{ __('messages.orders_page.map_sub') }}</p>
            </div>
            <div class="inline-flex items-center rounded-xl border border-slate-200 bg-slate-100 p-1 text-xs">
                <button type="button" id="btnCustMap2D" onclick="switchCustomerMapView('2D')" class="rounded-lg px-3 py-1 font-bold bg-white text-navy-950 shadow-xs transition cursor-pointer">
                    {{ __('messages.dashboard.map.view_2d') }}
                </button>
                <button type="button" id="btnCustMap3D" onclick="switchCustomerMapView('3D')" class="rounded-lg px-3 py-1 font-semibold text-slate-600 hover:text-slate-900 transition cursor-pointer">
                    {{ __('messages.dashboard.map.view_3d') }} <span class="ml-1 rounded bg-teal-500/20 px-1 py-0.5 text-[9px] font-black text-teal-700">3D</span>
                </button>
            </div>
        </div>
        <div id="custMap2D" class="h-80 md:h-96 w-full overflow-hidden rounded-xl border border-slate-200"></div>
        <div id="custGlobe3D" class="hidden h-80 md:h-96 w-full overflow-hidden rounded-xl border border-slate-800 bg-[#040d1a] relative">
            <div id="custGlobeMount" class="absolute inset-0 w-full h-full"></div>
        </div>
    </section>

    <!-- Recent Orders & Screening Status -->
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-slate-100 bg-slate-50/70 px-6 py-4">
            <h3 class="font-bold text-slate-900">📦 {{ __('messages.nav.customer_orders') }}</h3>
            <a href="{{ route('customer.orders.index') }}" class="text-xs font-bold text-ocean-700 hover:underline">{{ __('messages.dashboard.view_shipments') }}</a>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Order #</th>
                        <th class="px-5 py-3">Produk Mayora</th>
                        <th class="px-5 py-3">Tujuan</th>
                        <th class="px-5 py-3">Status Penyaringan</th>
                        <th class="px-5 py-3 text-right">Pelacakan</th>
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
                            <td class="px-5 py-3">
                                @if($order->status === 'pending_review')
                                    <span class="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-bold text-amber-800">⏳ {{ __('messages.orders_page.status_pending_review') }}</span>
                                @elseif($order->status === 'approved')
                                    <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-bold text-emerald-800">✅ {{ __('messages.orders_page.status_approved') }}</span>
                                @else
                                    <span class="rounded-full bg-rose-100 px-2.5 py-1 text-xs font-bold text-rose-800">✕ {{ __('messages.orders_page.status_rejected') }}</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 text-right">
                                @if($order->shipment)
                                    <a href="{{ route('timeline.show', $order->shipment) }}" class="rounded-lg bg-ocean-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-ocean-700">
                                        ⏱️ {{ $order->shipment->shipment_number }}
                                    </a>
                                @else
                                    <span class="text-xs text-slate-400">—</span>
                                @endif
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
<script>
    const custRoutes = @json($routePoints);
    const custMap = L.map('custMap2D', { worldCopyJump: false, minZoom: 2 }).setView([-2, 115], 3);
    L.tileLayer('https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png', {
        attribution: '&copy; CARTO',
        noWrap: true
    }).addTo(custMap);

    const custBounds = [];
    custRoutes.forEach(r => {
        const color = r.transport_mode === 'AIR' ? '#38bdf8' : (r.transport_mode === 'ROAD' ? '#10b981' : '#1d4ed8');
        let dLng = r.destination_longitude;
        if (r.origin_longitude > 90 && dLng < -100) dLng += 360;
        const orig = [r.origin_latitude, r.origin_longitude];
        const dest = [r.destination_latitude, dLng];
        custBounds.push(orig, dest);

        L.polyline([orig, dest], {
            color,
            weight: 3.5,
            dashArray: r.transport_mode === 'AIR' ? '6, 6' : null,
            opacity: 0.9
        }).addTo(custMap);

        L.circleMarker(orig, { radius: 5, color: '#10b981', fillColor: '#10b981', fillOpacity: 1 })
            .bindPopup('🏭 Mayora Hub (' + r.origin_city + ')').addTo(custMap);
        L.circleMarker(dest, { radius: 6, color, fillColor: color, fillOpacity: 1 })
            .bindPopup(`<strong>${r.shipment_number}</strong><br>${r.destination_label}<br><a href="${r.timeline_url}">⏱️ Lihat Timeline</a>`).addTo(custMap);
    });

    if (custBounds.length > 0) {
        custMap.fitBounds(custBounds, { padding: [40, 40] });
    }

    let custGlobe = null;
    window.switchCustomerMapView = function(mode) {
        const el2d = document.getElementById('custMap2D');
        const el3d = document.getElementById('custGlobe3D');
        const b2d = document.getElementById('btnCustMap2D');
        const b3d = document.getElementById('btnCustMap3D');

        if (mode === '3D') {
            el2d.classList.add('hidden');
            el3d.classList.remove('hidden');
            b3d.className = 'rounded-lg px-3 py-1 font-bold bg-white text-navy-950 shadow-xs transition cursor-pointer';
            b2d.className = 'rounded-lg px-3 py-1 font-semibold text-slate-600 hover:text-slate-900 transition cursor-pointer';

            if (!custGlobe && typeof Globe !== 'undefined') {
                const mount = document.getElementById('custGlobeMount');
                custGlobe = Globe()(mount)
                    .globeImageUrl("{{ asset('vendor/globe/earth-blue-marble.jpg') }}")
                    .backgroundImageUrl("{{ asset('vendor/globe/night-sky.png') }}")
                    .width(mount.clientWidth || 800)
                    .height(mount.clientHeight || 384)
                    .arcsData(custRoutes.map(r => ({
                        startLat: r.origin_latitude,
                        startLng: r.origin_longitude,
                        endLat: r.destination_latitude,
                        endLng: r.destination_longitude,
                        color: r.transport_mode === 'AIR' ? '#38bdf8' : (r.transport_mode === 'ROAD' ? '#10b981' : '#1d4ed8'),
                        alt: r.transport_mode === 'AIR' ? 0.25 : (r.transport_mode === 'ROAD' ? 0.04 : 0.16)
                    })))
                    .arcColor('color')
                    .arcAltitude('alt')
                    .arcStroke(2.2);
                custGlobe.pointOfView({ lat: 5, lng: 112, altitude: 2.1 }, 0);
            }
        } else {
            el3d.classList.add('hidden');
            el2d.classList.remove('hidden');
            b2d.className = 'rounded-lg px-3 py-1 font-bold bg-white text-navy-950 shadow-xs transition cursor-pointer';
            b3d.className = 'rounded-lg px-3 py-1 font-semibold text-slate-600 hover:text-slate-900 transition cursor-pointer';
            setTimeout(() => custMap.invalidateSize(), 100);
        }
    };
</script>
@endpush
