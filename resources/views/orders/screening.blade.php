@extends('layouts.app')

@section('title', __('messages.page_titles.order_screening'))
@section('page-title', __('messages.nav.order_screening'))

@section('content')
<div class="space-y-5 sm:space-y-6 p-3.5 sm:p-5 md:p-8">
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-[#430917] via-[#5B0E20] to-[#7D1530] border-b-2 border-[#C9A24B] p-4 sm:p-6 text-white shadow-lg">
        <div class="relative z-10 flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="inline-flex items-center gap-2 text-2xl font-bold text-white md:text-3xl">
                    <x-icon name="check-circle" class="h-6 w-6 text-[#DFC57B]" />
                    <span>{{ __('messages.screening_page.title') }}</span>
                </h2>
                <p class="mt-1 max-w-2xl text-sm text-rose-100/85">{{ __('messages.screening_page.sub') }}</p>
            </div>
            <span class="rounded-xl border border-[#C9A24B]/50 bg-[#430917]/60 px-4 py-2 text-center">
                <span class="block text-2xl font-black text-[#DFC57B]">{{ $pendingOrders->count() }}</span>
                <span class="text-[11px] uppercase tracking-wider text-rose-100">{{ __('messages.screening_page.pending_queue') }}</span>
            </span>
        </div>
    </div>

    @if(session('status'))
        <div class="flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">
            <x-icon name="check-circle" class="h-4 w-4 text-emerald-600" /> <span>{{ session('status') }}</span>
        </div>
    @endif
    @if(session('error'))
        <div class="flex items-center gap-2 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-800">
            <x-icon name="alert-triangle" class="h-4 w-4 text-rose-600" /> <span>{{ session('error') }}</span>
        </div>
    @endif

    <!-- Pending Screening Queue -->
    <section class="space-y-4">
        <h3 class="inline-flex items-center gap-2 text-base font-bold text-slate-900">
            <x-icon name="hourglass" class="h-4 w-4 text-amber-600" />
            <span>{{ __('messages.screening_page.pending_queue') }}</span>
        </h3>

        @forelse($pendingOrders as $order)
            <div class="rounded-2xl border border-amber-200 bg-white p-6 shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-100 pb-4">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-mono text-base font-extrabold text-slate-900">{{ $order->order_number }}</span>
                            <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-bold text-amber-800">{{ __('messages.orders_page.status_pending_review') }}</span>
                            @if($order->total_amount_idr > 0)
                                <span class="rounded-full bg-slate-100 px-2.5 py-0.5 font-mono text-xs font-bold text-slate-800">
                                    Rp {{ number_format((float) $order->total_amount_idr, 0, ',', '.') }}
                                </span>
                            @endif
                            @if($order->payment_status === 'paid')
                                <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-bold text-emerald-800">✓ {{ __('messages.orders_page.paid') }} (Escrow)</span>
                            @else
                                <span class="rounded-full bg-amber-50 border border-amber-200 px-2.5 py-0.5 text-xs font-bold text-amber-700">{{ __('messages.orders_page.unpaid') }}</span>
                            @endif
                        </div>
                        <p class="mt-1 text-sm font-semibold text-ocean-700">{{ $order->customer?->company_name ?? $order->customer?->name }}</p>
                        @if($order->customer)
                            <p class="mt-0.5 flex flex-wrap items-center gap-2 text-xs text-slate-500">
                                <span class="inline-flex items-center gap-1"><x-icon name="user" class="h-3.5 w-3.5" /> {{ $order->customer->name }}@if($order->customer->job_title) ({{ $order->customer->job_title }})@endif</span>
                                @if($order->customer->phone) <span class="inline-flex items-center gap-1">· <x-icon name="phone" class="h-3.5 w-3.5" /> {{ $order->customer->phone }}</span> @endif
                            </p>
                        @endif
                        <p class="mt-1 flex flex-wrap items-center gap-1.5 text-xs text-slate-600">
                            <span class="inline-flex items-center gap-1"><x-icon name="package" class="h-3.5 w-3.5 text-[#7D1530]" /> <strong>{{ $order->product_name }}</strong> ({{ number_format($order->quantity) }} Karton · {{ number_format($order->gross_weight_kg) }} Kg)</span>
                            <span>➔</span>
                            <span class="inline-flex items-center gap-1"><x-icon name="map-pin" class="h-3.5 w-3.5 text-teal-600" /> <strong>{{ $order->destination?->name }}</strong> ({{ $order->preferred_transport_mode }})</span>
                        </p>
                        @if($order->customer_notes)
                            <p class="mt-1.5 flex items-center gap-1.5 rounded-lg bg-slate-50 px-3 py-1.5 text-xs text-slate-600"><x-icon name="message-square" class="h-3.5 w-3.5 text-slate-400" /> "{{ $order->customer_notes }}"</p>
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
                                <option value="SEA" @selected($order->preferred_transport_mode === 'SEA')>SEA</option>
                                <option value="ROAD" @selected($order->preferred_transport_mode === 'ROAD')>ROAD</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-[11px] font-bold uppercase text-slate-600">ETA</label>
                            <input type="date" name="expected_arrival_at" value="{{ now()->addDays(10)->format('Y-m-d') }}" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs">
                        </div>
                        <div class="sm:col-span-2 flex flex-wrap items-center gap-2">
                            <input name="review_notes" placeholder="Catatan verifikasi (opsional)..." class="flex-1 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs">
                            <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-4 py-2 text-xs font-bold text-white hover:bg-emerald-700 cursor-pointer">
                                <x-icon name="check-circle" class="h-3.5 w-3.5" /> {{ __('messages.screening_page.btn_approve') }}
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
                        <button type="submit" class="inline-flex w-full items-center justify-center gap-1.5 rounded-lg bg-rose-600 px-4 py-2 text-xs font-bold text-white hover:bg-rose-700 cursor-pointer">
                            <x-icon name="x-circle" class="h-3.5 w-3.5" /> {{ __('messages.screening_page.btn_reject') }}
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
            <h3 class="inline-flex items-center gap-2 font-bold text-slate-900">
                <x-icon name="layers" class="h-4 w-4 text-[#7D1530]" />
                <span>{{ __('messages.screening_page.screened_history') }}</span>
            </h3>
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
                                @if($sc->payment_status === 'refunded')
                                    <span class="ml-1 rounded-full bg-sky-100 px-2 py-0.5 text-[10px] font-bold text-sky-800">↩ {{ __('messages.orders_page.refunded') }}</span>
                                @elseif($sc->payment_status === 'cancelled')
                                    <span class="ml-1 rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-600">{{ __('messages.orders_page.cancelled') }}</span>
                                @endif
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
