@extends('layouts.app')

@section('title', __('messages.page_titles.order_screening'))
@section('page-title', __('messages.nav.order_screening'))

@section('content')
<div class="space-y-6 p-5 md:p-8">
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-navy-950 via-navy-900 to-ocean-600 p-6 text-white shadow-lg">
        <div class="relative z-10 flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-2xl font-bold md:text-3xl">✅ {{ __('messages.screening_page.title') }}</h2>
                <p class="mt-1 max-w-2xl text-sm text-slate-300">{{ __('messages.screening_page.sub') }}</p>
            </div>
            <span class="rounded-xl border border-amber-300/30 bg-amber-400/20 px-4 py-2 text-center">
                <span class="block text-2xl font-black text-amber-300">{{ $pendingOrders->count() }}</span>
                <span class="text-[11px] uppercase tracking-wider text-amber-100">{{ __('messages.screening_page.pending_queue') }}</span>
            </span>
        </div>
    </div>

    @if(session('status'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">
            ✓ {{ session('status') }}
        </div>
    @endif
    @if(session('error'))
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-800">
            ⚠ {{ session('error') }}
        </div>
    @endif

    <!-- Pending Screening Queue -->
    <section class="space-y-4">
        <h3 class="text-base font-bold text-slate-900">⏳ {{ __('messages.screening_page.pending_queue') }}</h3>

        @forelse($pendingOrders as $order)
            <div class="rounded-2xl border border-amber-200 bg-white p-6 shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-100 pb-4">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="font-mono text-base font-extrabold text-slate-900">{{ $order->order_number }}</span>
                            <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-bold text-amber-800">{{ __('messages.orders_page.status_pending_review') }}</span>
                        </div>
                        <p class="mt-1 text-sm font-semibold text-ocean-700">{{ $order->customer?->company_name ?? $order->customer?->name }}</p>
                        @if($order->customer)
                            <p class="text-xs text-slate-500">
                                👤 {{ $order->customer->name }}@if($order->customer->job_title) ({{ $order->customer->job_title }})@endif
                                @if($order->customer->phone) · 📞 {{ $order->customer->phone }}@endif
                            </p>
                        @endif
                        <p class="mt-0.5 text-xs text-slate-600">
                            📦 <strong>{{ $order->product_name }}</strong> ({{ number_format($order->quantity) }} Karton · {{ number_format($order->gross_weight_kg) }} Kg)
                            ➔ 📍 <strong>{{ $order->destination?->name }}</strong> ({{ $order->preferred_transport_mode }})
                        </p>
                        @if($order->customer_notes)
                            <p class="mt-1.5 rounded-lg bg-slate-50 px-3 py-1.5 text-xs text-slate-600">💬 "{{ $order->customer_notes }}"</p>
                        @endif
                    </div>
                    <span class="text-xs text-slate-400">{{ $order->created_at?->format('d M Y H:i') }}</span>
                </div>

                <div class="mt-4 grid gap-6 lg:grid-cols-12">
                    <!-- Approve Form -->
                    <form method="POST" action="{{ route('orders.screening.approve', $order) }}" class="lg:col-span-8 grid gap-3 sm:grid-cols-2 rounded-xl bg-emerald-50/50 border border-emerald-200 p-4">
                        @csrf
                        <div>
                            <label class="mb-1 block text-[11px] font-bold uppercase text-slate-600">Hub Asal Mayora</label>
                            <select name="origin_location_id" required class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-medium">
                                @foreach($originHubs as $hub)
                                    <option value="{{ $hub->id }}" @selected($hub->unlocode === 'IDTPP')>{{ $hub->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-[11px] font-bold uppercase text-slate-600">Carrier</label>
                            <select name="carrier_id" required class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-medium">
                                @foreach($carriers as $carrier)
                                    <option value="{{ $carrier->id }}">{{ $carrier->name }} ({{ $carrier->scac }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-[11px] font-bold uppercase text-slate-600">Moda</label>
                            <select name="transport_mode" required class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold">
                                <option value="SEA" @selected($order->preferred_transport_mode === 'SEA')>🚢 SEA</option>
                                <option value="AIR" @selected($order->preferred_transport_mode === 'AIR')>✈️ AIR</option>
                                <option value="ROAD" @selected($order->preferred_transport_mode === 'ROAD')>🚛 ROAD</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-[11px] font-bold uppercase text-slate-600">ETA</label>
                            <input type="date" name="expected_arrival_at" value="{{ now()->addDays(10)->format('Y-m-d') }}" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs">
                        </div>
                        <div class="sm:col-span-2 flex flex-wrap items-center gap-2">
                            <input name="review_notes" placeholder="Catatan verifikasi (opsional)..." class="flex-1 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs">
                            <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-xs font-bold text-white hover:bg-emerald-700 cursor-pointer">
                                ✅ {{ __('messages.screening_page.btn_approve') }}
                            </button>
                        </div>
                    </form>

                    <!-- Reject Form -->
                    <form method="POST" action="{{ route('orders.screening.reject', $order) }}" class="lg:col-span-4 flex flex-col justify-between rounded-xl bg-rose-50/50 border border-rose-200 p-4 space-y-3">
                        @csrf
                        <div>
                            <label class="mb-1 block text-[11px] font-bold uppercase text-rose-800">{{ __('messages.screening_page.btn_reject') }}</label>
                            <textarea name="review_notes" rows="3" required placeholder="{{ __('messages.screening_page.reject_placeholder') }}" class="w-full rounded-lg border border-rose-200 bg-white px-3 py-2 text-xs"></textarea>
                        </div>
                        <button type="submit" class="w-full rounded-lg bg-rose-600 px-4 py-2 text-xs font-bold text-white hover:bg-rose-700 cursor-pointer">
                            ✕ {{ __('messages.screening_page.btn_reject') }}
                        </button>
                    </form>
                </div>
            </div>
        @empty
            <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500">
                {{ __('messages.screening_page.empty_pending') }}
            </div>
        @endforelse
    </section>

    <!-- Screened History -->
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 bg-slate-50/70 px-6 py-4">
            <h3 class="font-bold text-slate-900">📋 {{ __('messages.screening_page.screened_history') }}</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Order #</th>
                        <th class="px-5 py-3">Customer & Produk</th>
                        <th class="px-5 py-3">Hasil Penyaringan</th>
                        <th class="px-5 py-3">Disaring Oleh</th>
                        <th class="px-5 py-3">Shipment Terhubung</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($screenedOrders as $sc)
                        <tr class="hover:bg-slate-50">
                            <td class="whitespace-nowrap px-5 py-3 font-mono font-bold text-slate-800">{{ $sc->order_number }}</td>
                            <td class="px-5 py-3">
                                <div class="font-semibold text-slate-900">{{ $sc->customer?->company_name ?? $sc->customer?->name }}</div>
                                <div class="text-xs text-slate-500">{{ $sc->product_name }} ({{ number_format($sc->quantity) }} Karton)</div>
                            </td>
                            <td class="px-5 py-3">
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-bold {{ $sc->status === 'approved' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                    {{ $sc->status === 'approved' ? __('messages.orders_page.status_approved') : __('messages.orders_page.status_rejected') }}
                                </span>
                                <div class="mt-1 text-xs text-slate-500">{{ $sc->review_notes }}</div>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 text-xs text-slate-600">
                                <div class="font-semibold">{{ $sc->reviewer?->name ?? '—' }}</div>
                                <div class="text-slate-400">{{ $sc->reviewed_at?->format('d M Y H:i') }}</div>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3">
                                @if($sc->shipment)
                                    <a href="{{ route('timeline.show', $sc->shipment) }}" class="font-bold text-ocean-600 hover:underline">{{ $sc->shipment->shipment_number }}</a>
                                @else
                                    <span class="text-xs text-slate-400">—</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if($screenedOrders->hasPages())
            <div class="border-t border-slate-100 bg-slate-50 px-6 py-3">{{ $screenedOrders->links() }}</div>
        @endif
    </section>
</div>
@endsection
