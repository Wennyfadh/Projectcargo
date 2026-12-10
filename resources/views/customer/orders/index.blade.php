@extends('layouts.app')

@section('title', __('messages.page_titles.customer_orders'))
@section('page-title', __('messages.nav.customer_orders'))

@section('content')
<div class="space-y-6 p-5 md:p-8">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-slate-900">{{ __('messages.nav.customer_orders') }}</h2>
            <p class="text-sm text-slate-500">Pantau status penyaringan pesanan dan pengiriman aktif milik {{ auth()->user()->company_name ?? auth()->user()->name }}.</p>
        </div>
        <a href="{{ route('customer.orders.create') }}" class="inline-flex items-center gap-1.5 rounded-xl bg-ocean-600 px-4 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-ocean-700">
            <x-icon name="shopping-cart" class="h-4 w-4" /> {{ __('messages.nav.customer_create_order') }}
        </a>
    </div>

    @if(session('status'))
        <div class="flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">
            <x-icon name="check-circle" class="h-4 w-4 text-emerald-600" /> <span>{{ session('status') }}</span>
        </div>
    @endif

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">{{ __('messages.orders_page.th_order_no') }}</th>
                        <th class="px-5 py-3.5">{{ __('messages.orders_page.th_product_qty') }}</th>
                        <th class="px-5 py-3.5">{{ __('messages.orders_page.th_destination_mode') }}</th>
                        <th class="px-5 py-3.5">{{ __('messages.orders_page.th_total_payment') }}</th>
                        <th class="px-5 py-3.5">{{ __('messages.orders_page.th_screening_status') }}</th>
                        <th class="px-5 py-3.5">{{ __('messages.orders_page.th_notes') }}</th>
                        <th class="px-5 py-3.5 text-right">{{ __('messages.orders_page.th_nota_track') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($orders as $order)
                        <tr class="hover:bg-slate-50">
                            <td class="whitespace-nowrap px-5 py-4 font-mono font-bold text-slate-900">
                                {{ $order->order_number }}
                                <div class="text-[11px] font-normal text-slate-400">{{ $order->created_at?->format('d M Y H:i') }}</div>
                            </td>
                            <td class="px-5 py-4">
                                <div class="font-semibold text-slate-900">{{ $order->product_name }}</div>
                                <div class="text-xs text-slate-500">{{ $order->product_sku }} · {{ number_format($order->quantity) }} Karton ({{ number_format($order->gross_weight_kg) }} Kg)</div>
                            </td>
                            <td class="px-5 py-4 text-xs">
                                <div class="font-semibold text-slate-800">{{ $order->destination?->name }}</div>
                                <div class="text-slate-500">{{ $order->preferred_transport_mode }}</div>
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 text-xs">
                                <div class="font-mono-numbers font-bold text-slate-900">
                                    Rp {{ number_format((float) $order->total_amount_idr, 0, ',', '.') }}
                                </div>
                                <div class="mt-0.5 flex items-center gap-1.5">
                                    <span class="text-[11px] font-semibold text-slate-500">
                                        {{ $order->payment_method === 'VIRTUAL_ACCOUNT' ? 'VA ' . ($order->payment_channel ?? 'BCA') : 'QRIS' }}
                                    </span>
                                    @if($order->payment_status === 'paid')
                                        <span class="rounded bg-emerald-100 px-1.5 py-0.5 text-[10px] font-bold text-emerald-800">{{ __('messages.orders_page.paid') }}</span>
                                    @elseif($order->payment_status === 'refunded')
                                        <span class="rounded bg-sky-100 px-1.5 py-0.5 text-[10px] font-bold text-sky-800">{{ __('messages.orders_page.refunded') }}</span>
                                    @elseif($order->payment_status === 'cancelled')
                                        <span class="rounded bg-rose-100 px-1.5 py-0.5 text-[10px] font-bold text-rose-800">{{ __('messages.orders_page.cancelled') }}</span>
                                    @else
                                        <span class="rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-bold text-amber-800">{{ __('messages.orders_page.unpaid') }}</span>
                                    @endif
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-5 py-4">
                                @if($order->status === 'pending_review')
                                    <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-amber-800"><x-icon name="hourglass" class="h-3.5 w-3.5" /> {{ __('messages.orders_page.status_pending_review') }}</span>
                                @elseif($order->status === 'approved')
                                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-800"><x-icon name="check-circle" class="h-3.5 w-3.5" /> {{ __('messages.orders_page.status_approved') }}</span>
                                @else
                                    <span class="inline-flex items-center gap-1 rounded-full bg-rose-100 px-3 py-1 text-xs font-bold text-rose-800"><x-icon name="x-circle" class="h-3.5 w-3.5" /> {{ __('messages.orders_page.status_rejected') }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-xs text-slate-600 max-w-xs">
                                {{ $order->review_notes ?? 'Menunggu verifikasi operator/admin.' }}
                                @if($order->reviewed_at)
                                    <div class="mt-0.5 text-[10px] text-slate-400">{{ $order->reviewer?->name }} · {{ $order->reviewed_at->format('d M Y H:i') }}</div>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('customer.orders.nota', $order) }}" class="inline-flex items-center gap-1 rounded-lg border border-amber-300 bg-amber-50 px-3 py-1.5 text-xs font-bold text-amber-900 hover:bg-amber-100">
                                        🧾 {{ __('messages.orders_page.btn_nota') }}
                                    </a>
                                    @if($order->shipment)
                                        <a href="{{ route('timeline.show', $order->shipment) }}" class="inline-flex items-center gap-1 rounded-lg bg-ocean-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-ocean-700">
                                            <x-icon name="clock" class="h-3.5 w-3.5" /> Timeline
                                        </a>
                                        <a href="{{ route('tracking.show', $order->shipment) }}" class="inline-flex items-center gap-1 rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-200">
                                            <x-icon name="crosshair" class="h-3.5 w-3.5" /> Peta
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-12 text-center text-slate-500">{{ __('messages.orders_page.no_orders') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($orders->hasPages())
            <div class="border-t border-slate-100 bg-slate-50 px-6 py-4">{{ $orders->links() }}</div>
        @endif
    </section>
</div>
@endsection
