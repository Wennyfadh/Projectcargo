@extends('layouts.app')

@section('title', __('messages.page_titles.admin_oversight'))
@section('page-title', __('messages.nav.admin_oversight'))

@section('content')
<div class="space-y-6 p-5 md:p-8">
    <!-- Admin Oversight Header -->
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-navy-950 via-indigo-950 to-ocean-700 p-6 text-white shadow-lg">
        <div class="relative z-10 flex flex-wrap items-center justify-between gap-4">
            <div>
                <div class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-bold text-cyan-300">
                    <span>🛡️</span>
                    <span>{{ __('messages.rbac.admin_full_badge') }}</span>
                </div>
                <h2 class="mt-2 text-2xl font-bold md:text-3xl">{{ __('messages.rbac.oversight_title') }}</h2>
                <p class="mt-1 max-w-2xl text-sm text-slate-300">{{ __('messages.rbac.oversight_sub') }}</p>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('shipments.create') }}" class="rounded-xl bg-cyan-400 px-4 py-2.5 text-sm font-extrabold text-navy-950 shadow-md transition hover:bg-cyan-300">
                    {{ __('messages.rbac.btn_create_shipment') }}
                </a>
            </div>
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

    <!-- 1. Operator Activity Oversight -->
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 bg-slate-50/70 px-6 py-4">
            <h3 class="font-bold text-slate-900">📋 {{ __('messages.rbac.operator_activity') }}</h3>
            <form method="GET" action="{{ route('admin.oversight') }}" class="flex items-center gap-2">
                <select name="operator_id" onchange="this.form.submit()" class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700">
                    <option value="">{{ __('messages.rbac.filter_operator') }}</option>
                    @foreach($operators as $op)
                        <option value="{{ $op->id }}" @selected((string) request('operator_id') === (string) $op->id)>{{ $op->name }}</option>
                    @endforeach
                </select>
            </form>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Waktu</th>
                        <th class="px-5 py-3">Operator</th>
                        <th class="px-5 py-3">Aksi</th>
                        <th class="px-5 py-3">Shipment</th>
                        <th class="px-5 py-3">Detail Perubahan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($operatorLogs as $log)
                        @php $linkedShipment = $shipmentsMap->get($log->entity_id); @endphp
                        <tr class="hover:bg-slate-50">
                            <td class="whitespace-nowrap px-5 py-3 text-xs text-slate-500 font-mono">{{ $log->created_at?->format('d M Y H:i') }}</td>
                            <td class="px-5 py-3">
                                <div class="font-semibold text-slate-800">{{ $log->user?->name ?? 'Operator' }}</div>
                                <div class="text-[11px] text-slate-400">{{ $log->user?->email }}</div>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3">
                                <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-bold text-amber-800">{{ $log->action }}</span>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 font-semibold">
                                @if($linkedShipment && !$linkedShipment->trashed())
                                    <a href="{{ route('tracking.show', $linkedShipment) }}" class="text-ocean-600 hover:underline">{{ $linkedShipment->shipment_number }}</a>
                                @elseif($linkedShipment)
                                    <span class="text-slate-400 line-through">{{ $linkedShipment->shipment_number }}</span>
                                @else
                                    <span>#{{ $log->entity_id }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-xs text-slate-600">
                                {{ is_array($log->new_values) ? json_encode($log->new_values) : '—' }}
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-8 text-center text-slate-500">Belum ada aktivitas operator yang tercatat.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($operatorLogs->hasPages())
            <div class="border-t border-slate-100 bg-slate-50 px-6 py-3">{{ $operatorLogs->links() }}</div>
        @endif
    </section>

    <!-- 2. Customer Orders Monitoring -->
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 bg-slate-50/70 px-6 py-4">
            <h3 class="font-bold text-slate-900">🛒 {{ __('messages.rbac.customer_orders') }}</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Customer / Mitra Pembeli</th>
                        <th class="px-5 py-3">Total Pesanan</th>
                        <th class="px-5 py-3">Dalam Perjalanan</th>
                        <th class="px-5 py-3">Tiba</th>
                        <th class="px-5 py-3">Pengiriman & Produk Terbaru</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($customers as $cust)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3">
                                <div class="font-bold text-slate-900">{{ $cust->company_name ?? $cust->name }}</div>
                                <div class="text-xs text-slate-500">
                                    {{ $cust->name }}@if($cust->job_title) ({{ $cust->job_title }})@endif
                                    · {{ $cust->email }}@if($cust->phone) · {{ $cust->phone }}@endif
                                </div>
                            </td>
                            <td class="px-5 py-3 font-bold text-slate-800">{{ $cust->shipments_count }}</td>
                            <td class="px-5 py-3 font-semibold text-ocean-700">{{ $cust->in_transit_count }}</td>
                            <td class="px-5 py-3 font-semibold text-emerald-700">{{ $cust->delivered_count }}</td>
                            <td class="px-5 py-3 text-xs text-slate-600">
                                @forelse($cust->shipments as $sh)
                                    <div>
                                        <a href="{{ route('tracking.show', $sh) }}" class="font-bold text-ocean-600 hover:underline">{{ $sh->shipment_number }}</a>
                                        — {{ $sh->items->first()?->product_name ?? 'Produk Mayora' }}
                                    </div>
                                @empty
                                    <span class="text-slate-400">—</span>
                                @endforelse
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <!-- 3. User & Role Management -->
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 bg-slate-50/70 px-6 py-4">
            <h3 class="font-bold text-slate-900">👥 {{ __('messages.rbac.user_management') }}</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Nama & Perusahaan</th>
                        <th class="px-5 py-3">Email</th>
                        <th class="px-5 py-3">Peran</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Kontrol</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($users as $u)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3">
                                <div class="font-semibold text-slate-900">{{ $u->name }}</div>
                                <div class="text-xs text-slate-500">{{ $u->company_name }}</div>
                            </td>
                            <td class="px-5 py-3 font-mono text-xs text-slate-600">{{ $u->email }}</td>
                            <td class="px-5 py-3">
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-bold uppercase {{ $u->role === 'admin' ? 'bg-indigo-100 text-indigo-800' : ($u->role === 'operator' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800') }}">
                                    {{ __('messages.roles.' . $u->role) ?? $u->role }}
                                </span>
                            </td>
                            <td class="px-5 py-3">
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-bold {{ $u->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">
                                    {{ $u->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-right">
                                @if($u->id !== auth()->id())
                                    <form method="POST" action="{{ route('admin.users.toggle', $u) }}" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="rounded-lg border border-slate-200 bg-white px-3 py-1 text-xs font-bold text-slate-700 hover:bg-slate-100 cursor-pointer">
                                            {{ __('messages.rbac.btn_toggle_active') }}
                                        </button>
                                    </form>
                                @else
                                    <span class="text-xs text-slate-400">Akun Anda</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
