@extends('layouts.app')

@section('title', __('messages.page_titles.shipment_edit'))
@section('page-title', __('messages.page_titles.shipment_edit'))

@section('content')
<div class="mx-auto max-w-3xl space-y-6 p-5 md:p-8">
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-2xl font-bold text-slate-900">{{ $shipment->shipment_number }}</h2>
            <p class="text-sm text-slate-500">
                {{ $shipment->customer?->company_name ?? $shipment->customer?->name }} · {{ $shipment->origin?->city }} ➔ {{ $shipment->destination?->city }}
            </p>
        </div>
        <a href="{{ route('shipments.index') }}" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">← {{ __('messages.nav.shipments') }}</a>
    </div>

    @if($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('shipments.update', $shipment) }}" class="space-y-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        @csrf
        @method('PUT')

        <div class="grid gap-5 md:grid-cols-2">
            <div>
                <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-600">{{ __('messages.shipments_page.th_status') }}</label>
                <select name="status" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm font-semibold text-slate-800">
                    @foreach($statusOptions as $statusOpt)
                        <option value="{{ $statusOpt }}" @selected(old('status', $shipment->status) === $statusOpt)>
                            {{ __('messages.statuses.' . $statusOpt) ?? $statusOpt }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-600">Delay Status</label>
                <select name="delay_status" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm font-semibold text-slate-800">
                    @foreach(['ON_TIME', 'LOW_DELAY', 'MEDIUM_DELAY', 'HIGH_DELAY'] as $delayOpt)
                        <option value="{{ $delayOpt }}" @selected(old('delay_status', $shipment->delay_status) === $delayOpt)>
                            {{ __('messages.delays.' . $delayOpt) ?? $delayOpt }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-600">Lokasi Terkini (Current Location)</label>
                <select name="current_location_id" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm font-medium text-slate-800">
                    @foreach($locations as $loc)
                        <option value="{{ $loc->id }}" @selected(old('current_location_id', $shipment->current_location_id) == $loc->id)>
                            [{{ $loc->country_code }}] {{ $loc->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-600">Vessel / Flight / Truck</label>
                <input name="vessel_name" value="{{ old('vessel_name', $shipment->vessel_name) }}" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm font-medium text-slate-800">
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-600">Estimated Arrival (ETA)</label>
                <input type="datetime-local" name="estimated_arrival_at" value="{{ old('estimated_arrival_at', $shipment->estimated_arrival_at?->format('Y-m-d\TH:i')) }}" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm font-medium text-slate-800">
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-600">Catatan Progres Perjalanan</label>
                <input name="tracking_note" value="{{ old('tracking_note') }}" placeholder="Contoh: Kontainer Kopiko lolos bea cukai pelabuhan." class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm font-medium text-slate-800">
            </div>
        </div>

        <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
            <a href="{{ route('shipments.index') }}" class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50">Batal</a>
            <button type="submit" class="rounded-xl bg-amber-500 px-6 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-amber-600 cursor-pointer">{{ __('messages.rbac.btn_update_status') }}</button>
        </div>
    </form>
</div>
@endsection
