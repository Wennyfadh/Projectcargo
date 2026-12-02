@extends('layouts.app')

@section('title', __('messages.page_titles.shipment_create'))
@section('page-title', __('messages.page_titles.shipment_create'))

@section('content')
<div class="mx-auto max-w-4xl space-y-6 p-5 md:p-8">
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-2xl font-bold text-slate-900">{{ __('messages.page_titles.shipment_create') }}</h2>
            <p class="text-sm text-slate-500">PT Mayora Indah Tbk · Kopiko, Beng-Beng, Astor, Torabika & Danisa</p>
        </div>
        <a href="{{ route('shipments.index') }}" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">← {{ __('messages.nav.shipments') }}</a>
    </div>

    @if($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
            <ul class="list-disc pl-5 space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('shipments.store') }}" class="space-y-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        @csrf
        <div class="grid gap-5 md:grid-cols-2">
            <div>
                <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-600">{{ __('messages.dashboard.recent_shipments.th_customer') }}</label>
                <select name="customer_id" required class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm font-medium text-slate-800">
                    @foreach($customers as $customer)
                        <option value="{{ $customer->id }}" @selected(old('customer_id') == $customer->id)>
                            {{ $customer->company_name ?? $customer->name }} ({{ $customer->name }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-600">{{ __('messages.shipments_page.th_carrier') }}</label>
                <select name="carrier_id" required class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm font-medium text-slate-800">
                    @foreach($carriers as $carrier)
                        <option value="{{ $carrier->id }}" @selected(old('carrier_id') == $carrier->id)>
                            {{ $carrier->name }} ({{ $carrier->scac }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-600">{{ __('messages.dashboard.map.origin') }}</label>
                <select name="origin_location_id" required class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm font-medium text-slate-800">
                    @foreach($locations as $loc)
                        <option value="{{ $loc->id }}" @selected(old('origin_location_id') == $loc->id || (!old('origin_location_id') && $loc->unlocode === 'IDTPP'))>
                            [{{ $loc->country_code }}] {{ $loc->name }} ({{ $loc->unlocode }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-600">{{ __('messages.dashboard.map.destination') }}</label>
                <select name="destination_location_id" required class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm font-medium text-slate-800">
                    @foreach($locations as $loc)
                        <option value="{{ $loc->id }}" @selected(old('destination_location_id') == $loc->id || (!old('destination_location_id') && $loc->unlocode === 'PHMNL-DC1'))>
                            [{{ $loc->country_code }}] {{ $loc->name }} ({{ $loc->unlocode }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-600">Moda Transportasi</label>
                <select name="transport_mode" required class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm font-medium text-slate-800">
                    <option value="SEA" @selected(old('transport_mode') === 'SEA')>🚢 {{ __('messages.transport_modes.SEA') }}</option>
                    <option value="AIR" @selected(old('transport_mode') === 'AIR')>✈️ {{ __('messages.transport_modes.AIR') }}</option>
                    <option value="ROAD" @selected(old('transport_mode') === 'ROAD')>🚛 {{ __('messages.transport_modes.ROAD') }}</option>
                </select>
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-600">Vessel / Flight / Truck ID</label>
                <input name="vessel_name" value="{{ old('vessel_name') }}" placeholder="e.g. MV MAYORA EXPRESS / B-9120-MYR" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm font-medium text-slate-800">
            </div>
        </div>

        <div class="border-t border-slate-100 pt-5">
            <h3 class="mb-3 text-sm font-bold uppercase tracking-wider text-slate-700">Detail Produk PT Mayora Indah Tbk</h3>
            <div class="mb-3 flex flex-wrap gap-2">
                @foreach($productPresets as $preset)
                    <button type="button" onclick="applyProductPreset('{{ $preset['sku'] }}', '{{ $preset['name'] }}')" class="rounded-lg border border-cyan-200 bg-cyan-50 px-2.5 py-1 text-xs font-semibold text-cyan-800 hover:bg-cyan-100 cursor-pointer">
                        + {{ $preset['name'] }}
                    </button>
                @endforeach
            </div>
            <div class="grid gap-4 md:grid-cols-4">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-500">SKU</label>
                    <input id="product_sku" name="product_sku" value="{{ old('product_sku', 'KPK-100-POUCH') }}" required class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm font-mono">
                </div>
                <div class="md:col-span-2">
                    <label class="mb-1 block text-xs font-semibold text-slate-500">Nama Produk Mayora</label>
                    <input id="product_name" name="product_name" value="{{ old('product_name', 'Kopiko Real Coffee Candy 100g Pouch') }}" required class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-500">Jumlah Karton</label>
                    <input type="number" name="quantity" value="{{ old('quantity', 800) }}" min="1" required class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-500">Berat Kotor (Kg)</label>
                    <input type="number" step="0.1" name="gross_weight_kg" value="{{ old('gross_weight_kg', 4200) }}" min="1" required class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-500">Container / Seal No.</label>
                    <input name="container_number" value="{{ old('container_number') }}" placeholder="MYRU4091823" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm font-mono">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-500">ETA</label>
                    <input type="date" name="expected_arrival_at" value="{{ old('expected_arrival_at', now()->addDays(12)->format('Y-m-d')) }}" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-500">Catatan Khusus</label>
                    <input name="special_instructions" value="{{ old('special_instructions') }}" placeholder="Food grade container" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm">
                </div>
            </div>
        </div>

        <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
            <a href="{{ route('shipments.index') }}" class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50">{{ __('messages.shipments_page.btn_reset') }}</a>
            <button type="submit" class="rounded-xl bg-ocean-600 px-6 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-ocean-700 cursor-pointer">{{ __('messages.rbac.btn_create_shipment') }}</button>
        </div>
    </form>
</div>
<script>
    function applyProductPreset(sku, name) {
        document.getElementById('product_sku').value = sku;
        document.getElementById('product_name').value = name;
    }
</script>
@endsection
