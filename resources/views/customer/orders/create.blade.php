@extends('layouts.app')

@section('title', __('messages.page_titles.customer_create_order'))
@section('page-title', __('messages.nav.customer_create_order'))

@section('content')
<div class="mx-auto max-w-3xl space-y-6 p-5 md:p-8">
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-2xl font-bold text-slate-900">{{ __('messages.page_titles.customer_create_order') }}</h2>
            <p class="text-sm text-slate-500">Pesanan baru akan masuk antrean penyaringan tim logistik PT Mayora Indah Tbk terlebih dahulu.</p>
        </div>
        <a href="{{ route('customer.orders.index') }}" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">← {{ __('messages.nav.customer_orders') }}</a>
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

    <form method="POST" action="{{ route('customer.orders.store') }}" class="space-y-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        @csrf
        <div>
            <p class="mb-2 text-xs font-bold uppercase tracking-wider text-slate-500">Pilih Cepat Produk PT Mayora Indah Tbk:</p>
            <div class="flex flex-wrap gap-2">
                @foreach($productPresets as $preset)
                    <button type="button" onclick="setOrderProduct('{{ $preset['sku'] }}', '{{ $preset['name'] }}')" class="rounded-lg border border-cyan-200 bg-cyan-50 px-3 py-1.5 text-xs font-semibold text-cyan-800 hover:bg-cyan-100 cursor-pointer">
                        + {{ $preset['name'] }}
                    </button>
                @endforeach
            </div>
        </div>

        <div class="grid gap-5 md:grid-cols-2">
            <div>
                <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-600">SKU Produk</label>
                <input id="ord_sku" name="product_sku" value="{{ old('product_sku', 'KPK-100-POUCH') }}" required class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm font-mono">
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-600">Nama Produk Mayora</label>
                <input id="ord_name" name="product_name" value="{{ old('product_name', 'Kopiko Real Coffee Candy 100g Pouch') }}" required class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm">
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-600">Jumlah Karton</label>
                <input type="number" name="quantity" value="{{ old('quantity', 500) }}" min="10" required class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm">
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-600">Perkiraan Berat (Kg)</label>
                <input type="number" step="0.1" name="gross_weight_kg" value="{{ old('gross_weight_kg', 2500) }}" min="10" required class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm">
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-600">{{ __('messages.dashboard.map.destination') }}</label>
                <select name="destination_location_id" required class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm">
                    @foreach($destinations as $loc)
                        <option value="{{ $loc->id }}" @selected(old('destination_location_id') == $loc->id)>
                            [{{ $loc->country_code }}] {{ $loc->name }} ({{ $loc->city }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-600">Preferensi Moda Pengiriman</label>
                <select name="preferred_transport_mode" required class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm font-semibold">
                    <option value="SEA" @selected(old('preferred_transport_mode') === 'SEA')>🚢 {{ __('messages.transport_modes.SEA') }}</option>
                    <option value="AIR" @selected(old('preferred_transport_mode') === 'AIR')>✈️ {{ __('messages.transport_modes.AIR') }}</option>
                    <option value="ROAD" @selected(old('preferred_transport_mode') === 'ROAD')>🚛 {{ __('messages.transport_modes.ROAD') }}</option>
                </select>
            </div>
        </div>

        <div>
            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-600">Catatan Pesanan untuk Tim Logistik Mayora</label>
            <textarea name="customer_notes" rows="3" placeholder="Contoh: Mohon kemasan food-grade dan sertifikat ekspor." class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm">{{ old('customer_notes') }}</textarea>
        </div>

        <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
            <a href="{{ route('customer.portal') }}" class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50">Batal</a>
            <button type="submit" class="rounded-xl bg-ocean-600 px-6 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-ocean-700 cursor-pointer">
                {{ __('messages.orders_page.btn_submit_order') }}
            </button>
        </div>
    </form>
</div>
<script>
    function setOrderProduct(sku, name) {
        document.getElementById('ord_sku').value = sku;
        document.getElementById('ord_name').value = name;
    }
</script>
@endsection
