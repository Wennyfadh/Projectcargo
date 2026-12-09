@extends('layouts.app')

@section('title', __('messages.page_titles.shipments'))
@section('page-title', __('messages.nav.shipments'))

@section('content')
<div class="space-y-5 sm:space-y-6 p-3.5 sm:p-5 md:p-8">
    <!-- Header Banner with Burgundy & Muted Gold Brand Theme -->
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-[#430917] via-[#5B0E20] to-[#7D1530] border-b-2 border-[#C9A24B] p-4 sm:p-6 text-white shadow-lg">
        <div class="relative z-10 flex flex-wrap items-center justify-between gap-4">
            <div>
                <div class="inline-flex items-center gap-2 rounded-full bg-white/10 border border-[#C9A24B]/35 px-3 py-1 text-xs font-semibold tracking-wide text-[#DFC57B] backdrop-blur">
                    <span class="inline-flex items-center gap-1.5"><x-icon name="building" class="h-3.5 w-3.5" /> PT Mayora Indah Tbk</span>
                    <span>•</span>
                    <span>{{ __('messages.shipments_page.badge') }}</span>
                </div>
                <h2 class="mt-2 text-2xl font-bold tracking-tight text-white md:text-3xl">{{ __('messages.shipments_page.banner_title') }}</h2>
                <p class="mt-1 max-w-2xl text-sm text-rose-100/85">
                    {{ __('messages.shipments_page.banner_sub') }}
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                @can('create', \App\Models\Shipment::class)
                    <a href="{{ route('shipments.create') }}" class="rounded-xl bg-[#C9A24B] px-4 py-2.5 text-sm font-extrabold text-[#430917] shadow-md transition hover:bg-[#B8963E]">
                        {{ __('messages.rbac.btn_create_shipment') }}
                    </a>
                @endcan
                <span class="rounded-xl border border-[#C9A24B]/40 bg-white/10 px-4 py-2 text-center backdrop-blur">
                    <span class="block text-2xl font-extrabold text-[#DFC57B]">{{ $shipments->total() }}</span>
                    <span class="text-xs uppercase tracking-wider text-rose-100/85">{{ __('messages.shipments_page.stat_active') }}</span>
                </span>
            </div>
        </div>
        <div class="absolute -right-10 -top-10 h-48 w-48 rounded-full bg-[#C9A24B]/15 blur-2xl"></div>
    </div>

    @if(session('status'))
        <div class="flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800 shadow-xs">
            <x-icon name="check-circle" class="h-4 w-4 text-emerald-600" /> <span>{{ session('status') }}</span>
        </div>
    @endif
    @if(session('error'))
        <div class="flex items-center gap-2 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-800 shadow-xs">
            <x-icon name="alert-triangle" class="h-4 w-4 text-rose-600" /> <span>{{ session('error') }}</span>
        </div>
    @endif

    <!-- Filter & Search Toolbar -->
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <form method="GET" action="{{ route('shipments.index') }}" class="grid gap-3 lg:grid-cols-[1.4fr_0.9fr_1fr_1fr_auto]">
            <div>
                <label class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('messages.shipments_page.quick_search') }}</label>
                <div class="relative">
                    <input name="search" value="{{ request('search') }}" placeholder="{{ __('messages.shipments_page.search_placeholder') }}"
                           class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 pl-10 text-sm font-medium text-slate-800 placeholder-slate-400 outline-none transition focus:border-ocean-500 focus:bg-white focus:ring-4 focus:ring-ocean-500/10">
                    <span class="pointer-events-none absolute left-3.5 top-3 text-slate-400"><x-icon name="search" class="h-4 w-4" /></span>
                </div>
            </div>

            <div>
                <label class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-500">Moda Jalur</label>
                <select name="mode" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm font-medium text-slate-800 outline-none transition focus:border-ocean-500 focus:bg-white focus:ring-4 focus:ring-ocean-500/10">
                    <option value="">{{ __('messages.dashboard.map.filter_all') }} ({{ $modeCounts['ALL'] ?? $shipments->total() }})</option>
                    <option value="SEA" @selected(strtoupper((string) request('mode')) === 'SEA')>{{ __('messages.dashboard.map.filter_sea') }} ({{ $modeCounts['SEA'] ?? 0 }})</option>
                    <option value="ROAD" @selected(strtoupper((string) request('mode')) === 'ROAD')>{{ __('messages.dashboard.map.filter_road') }} ({{ $modeCounts['ROAD'] ?? 0 }})</option>
                </select>
            </div>

            <div>
                <label class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('messages.shipments_page.filter_status') }}</label>
                <select name="status" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm font-medium text-slate-800 outline-none transition focus:border-ocean-500 focus:bg-white focus:ring-4 focus:ring-ocean-500/10">
                    <option value="">{{ __('messages.shipments_page.all_statuses') }}</option>
                    @foreach(['CREATED' => __('messages.statuses.CREATED'), 'BOOKED' => __('messages.statuses.BOOKED'), 'PICKED_UP' => __('messages.statuses.PICKED_UP'), 'IN_TRANSIT' => __('messages.statuses.IN_TRANSIT'), 'DELIVERED' => __('messages.statuses.DELIVERED'), 'CANCELLED' => __('messages.statuses.CANCELLED')] as $val => $lbl)
                        <option value="{{ $val }}" @selected(request('status') === $val)>{{ $lbl }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('messages.shipments_page.filter_carrier') }}</label>
                <select name="carrier_id" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm font-medium text-slate-800 outline-none transition focus:border-ocean-500 focus:bg-white focus:ring-4 focus:ring-ocean-500/10">
                    <option value="">{{ __('messages.shipments_page.all_carriers') }}</option>
                    @foreach($carriers as $c)
                        <option value="{{ $c->id }}" @selected((string) request('carrier_id') === (string) $c->id)>
                            {{ $c->name }} ({{ $c->scac }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 rounded-xl bg-ocean-600 px-5 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-ocean-700 focus:ring-4 focus:ring-ocean-500/20">
                    {{ __('messages.shipments_page.btn_filter') }}
                </button>
                <a href="{{ route('shipments.index') }}" class="rounded-xl border border-slate-200 bg-slate-100 px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-200">
                    {{ __('messages.shipments_page.btn_reset') }}
                </a>
            </div>
        </form>
    </section>

    <!-- Table of Shipments -->
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        @php $activeShipMode = strtoupper((string) request('mode', 'ALL')) ?: 'ALL'; @endphp
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-6 py-4 bg-slate-50/50">
            <div class="flex flex-wrap items-center gap-3">
                <div class="flex items-center gap-2">
                    <span class="inline-block h-2.5 w-2.5 rounded-full bg-emerald-500"></span>
                    <p class="text-sm font-bold text-slate-800">
                        {{ $shipments->count() }} / {{ $shipments->total() }} {{ __('messages.shipments_page.stat_active') }}
                    </p>
                </div>

                <!-- Quick Moda Switcher Pills (Jalur Laut & Jalur Darat) -->
                <div class="inline-flex items-center rounded-xl border border-slate-200 bg-white p-1 text-xs shadow-xs">
                    <a href="{{ route('shipments.index', request()->except(['mode', 'page'])) }}"
                       class="rounded-lg px-3 py-1 font-bold transition {{ $activeShipMode === 'ALL' ? 'bg-navy-900 text-cyan-300 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                        {{ __('messages.dashboard.map.filter_all') }} ({{ $modeCounts['ALL'] ?? $shipments->total() }})
                    </a>
                    <a href="{{ route('shipments.index', array_merge(request()->except('page'), ['mode' => 'SEA'])) }}"
                       class="rounded-lg px-3 py-1 font-bold transition {{ $activeShipMode === 'SEA' ? 'bg-navy-900 text-cyan-300 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                        {{ __('messages.dashboard.map.filter_sea') }} ({{ $modeCounts['SEA'] ?? 0 }})
                    </a>
                    <a href="{{ route('shipments.index', array_merge(request()->except('page'), ['mode' => 'ROAD'])) }}"
                       class="rounded-lg px-3 py-1 font-bold transition {{ $activeShipMode === 'ROAD' ? 'bg-emerald-700 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                        {{ __('messages.dashboard.map.filter_road') }} ({{ $modeCounts['ROAD'] ?? 0 }})
                    </a>
                </div>
            </div>
            <p class="text-xs font-semibold text-slate-500">
                @if(auth()->user()->isAdmin())
                    <span class="inline-flex items-center gap-1 rounded-full bg-indigo-50 px-2.5 py-1 text-indigo-700 border border-indigo-200"><x-icon name="shield" class="h-3.5 w-3.5" /> {{ __('messages.rbac.admin_full_badge') }}</span>
                @elseif(auth()->user()->isOperator())
                    <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2.5 py-1 text-amber-800 border border-amber-200"><x-icon name="package" class="h-3.5 w-3.5" /> {{ __('messages.rbac.operator_ops_badge') }}</span>
                @else
                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-1 text-emerald-800 border border-emerald-200"><x-icon name="eye" class="h-3.5 w-3.5" /> {{ __('messages.rbac.customer_readonly_badge') }}</span>
                @endif
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="px-6 py-3.5">{{ __('messages.shipments_page.th_shipment') }}</th>
                        <th class="px-6 py-3.5">{{ __('messages.dashboard.recent_shipments.th_customer') }}</th>
                        <th class="px-6 py-3.5">{{ __('messages.shipments_page.th_carrier') }}</th>
                        <th class="px-6 py-3.5">{{ __('messages.shipments_page.th_route') }}</th>
                        <th class="px-6 py-3.5">{{ __('messages.shipments_page.th_eta') }}</th>
                        <th class="px-6 py-3.5">{{ __('messages.shipments_page.th_status') }}</th>
                        <th class="px-6 py-3.5 text-right">{{ __('messages.shipments_page.th_actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-normal">
                    @forelse($shipments as $shipment)
                        @php
                            $mode = strtoupper((string) ($shipment->transport_mode ?? 'SEA'));
                            $modeIconName = $mode === 'ROAD' ? 'truck' : ($mode === 'AIR' ? 'plane' : 'ship');
                        @endphp
                        <tr class="transition hover:bg-slate-50/80">
                            <!-- Shipment & Container -->
                            <td class="whitespace-nowrap px-6 py-4">
                                <div class="flex items-center gap-2">
                                    <a href="{{ route('tracking.show', $shipment) }}" class="font-bold text-ocean-600 hover:text-ocean-700 hover:underline">
                                        {{ $shipment->shipment_number }}
                                    </a>
                                    @if($shipment->transport_mode === 'ROAD')
                                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-500/15 border border-emerald-400/40 px-2 py-0.5 text-[10px] font-extrabold text-emerald-500">
                                            <x-icon name="truck" class="h-3 w-3" /> {{ __('messages.dashboard.map.filter_road') }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 rounded-full bg-cyan-500/15 border border-cyan-400/40 px-2 py-0.5 text-[10px] font-extrabold text-cyan-500">
                                            <x-icon name="ship" class="h-3 w-3" /> {{ __('messages.dashboard.map.filter_sea') }}
                                        </span>
                                    @endif
                                </div>
                                <div class="mt-1 flex items-center gap-1.5 font-mono text-xs text-slate-600">
                                    <span class="rounded bg-slate-100 px-1.5 py-0.5 font-semibold text-slate-700 border border-slate-200">{{ $shipment->container_number }}</span>
                                    <span class="text-[10px] text-slate-400">({{ $shipment->container_type }})</span>
                                </div>
                                <div class="mt-0.5 text-[11px] text-slate-400">{{ $shipment->transport_mode === 'ROAD' ? 'DO/SJ' : 'B/L' }}: {{ $shipment->bill_of_lading_number }}</div>
                            </td>

                            <!-- Customer / Consignee -->
                            <td class="px-6 py-4">
                                <div class="font-semibold text-slate-900 line-clamp-1">
                                    {{ $shipment->customer?->company_name ?? $shipment->customer?->name ?? '—' }}
                                </div>
                                <div class="text-xs text-slate-500">
                                    {{ $shipment->customer?->name ?? '' }}
                                </div>
                            </td>

                            <!-- Carrier & Vessel -->
                            <td class="whitespace-nowrap px-6 py-4">
                                <div class="inline-flex items-center gap-1.5">
                                    <span class="rounded bg-navy-900 px-2 py-0.5 font-mono text-xs font-bold text-cyan-300">
                                        {{ $shipment->carrier?->scac ?? 'CARRIER' }}
                                    </span>
                                    <span class="font-semibold text-slate-700">{{ $shipment->carrier?->name }}</span>
                                </div>
                                <div class="mt-1 flex items-center gap-1.5 text-xs text-slate-500 italic">
                                    <x-icon :name="$modeIconName" class="h-3.5 w-3.5 text-[#7D1530]" />
                                    <span>{{ $shipment->vehicle_identifier ?? $shipment->vessel_name ?? 'Fleet' }} ({{ $shipment->voyage_number ?? '—' }})</span>
                                </div>
                            </td>

                            <!-- Trade Route -->
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center gap-2">
                                    <div class="text-right">
                                        <div class="text-xs font-bold text-slate-800"><span class="rounded bg-[#5B0E20]/10 px-1 py-0.5 font-mono text-[9px] text-[#5B0E20]">ID</span> {{ $shipment->origin?->city ?? 'Jakarta' }}</div>
                                        <div class="text-[10px] font-mono text-slate-400">{{ $shipment->origin?->unlocode }}</div>
                                    </div>
                                    <span class="text-slate-300">➔</span>
                                    <div>
                                        <div class="text-xs font-bold text-slate-800">
                                            {{ $shipment->destination?->city ?? 'Destination' }}
                                        </div>
                                        <div class="text-[10px] font-mono text-slate-400">{{ $shipment->destination?->unlocode }}</div>
                                    </div>
                                </div>
                            </td>

                            <!-- ETA & Delay Status -->
                            <td class="whitespace-nowrap px-6 py-4">
                                <div class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-800">
                                    <x-icon name="calendar" class="h-3.5 w-3.5 text-slate-400" />
                                    <span>{{ $shipment->estimated_arrival_at?->format('d M Y, H:i') ?? '—' }}</span>
                                </div>
                                <div class="mt-1">
                                    <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-bold border {{ $shipment->delay_status === 'HIGH_DELAY' ? 'bg-rose-100 text-rose-700 border-rose-300' : ($shipment->delay_status === 'MEDIUM_DELAY' ? 'bg-amber-100 text-amber-800 border-amber-300' : ($shipment->delay_status === 'LOW_DELAY' ? 'bg-yellow-100 text-yellow-800 border-yellow-300' : 'bg-emerald-100 text-emerald-800 border-emerald-300')) }}">
                                        {{ __('messages.delays.' . $shipment->delay_status) ?? str_replace('_', ' ', $shipment->delay_status) }}
                                    </span>
                                </div>
                            </td>

                            <!-- Lifecycle Status -->
                            <td class="whitespace-nowrap px-6 py-4">
                                <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-bold text-white shadow-sm {{ $shipment->status === 'DELIVERED' ? 'bg-emerald-500' : ($shipment->status === 'IN_TRANSIT' ? 'bg-ocean-500' : ($shipment->status === 'PICKED_UP' ? 'bg-amber-500' : ($shipment->status === 'BOOKED' ? 'bg-indigo-500' : 'bg-slate-500'))) }}">
                                    {{ __('messages.statuses.' . $shipment->status) ?? str_replace('_', ' ', $shipment->status) }}
                                </span>
                            </td>

                            <!-- Actions -->
                            <td class="whitespace-nowrap px-6 py-4 text-right">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <a href="{{ route('tracking.show', $shipment) }}" class="inline-flex items-center gap-1 rounded-xl bg-slate-100 px-3 py-1.5 text-xs font-bold text-ocean-700 transition hover:bg-ocean-600 hover:text-white">
                                        <span>{{ __('messages.shipments_page.btn_track') }}</span>
                                    </a>
                                    @can('update', $shipment)
                                        <a href="{{ route('shipments.edit', $shipment) }}" class="inline-flex items-center gap-1 rounded-xl bg-amber-50 border border-amber-200 px-3 py-1.5 text-xs font-bold text-amber-800 transition hover:bg-amber-500 hover:text-white">
                                            <span>{{ __('messages.rbac.btn_update_status') }}</span>
                                        </a>
                                    @endcan
                                    @can('delete', $shipment)
                                        <form method="POST" action="{{ route('shipments.destroy', $shipment) }}" onsubmit="return confirm('{{ __('messages.rbac.confirm_delete') }}')" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="inline-flex items-center gap-1 rounded-xl bg-rose-50 border border-rose-200 px-3 py-1.5 text-xs font-bold text-rose-700 transition hover:bg-rose-600 hover:text-white cursor-pointer">
                                                <span>{{ __('messages.rbac.btn_delete') }}</span>
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-16 text-center text-slate-500">
                                {{ __('messages.shipments_page.no_results') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($shipments->hasPages())
            <div class="border-t border-slate-200 bg-slate-50 px-6 py-4">
                {{ $shipments->links() }}
            </div>
        @endif
    </section>
</div>
@endsection
