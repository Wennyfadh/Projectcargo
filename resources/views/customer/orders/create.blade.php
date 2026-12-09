@extends('layouts.app')

@section('title', __('messages.page_titles.customer_create_order'))
@section('page-title', __('messages.nav.customer_create_order'))

@section('content')
<div class="mx-auto max-w-6xl space-y-6 p-5 md:p-8">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-2xl font-bold text-slate-900">{{ __('messages.page_titles.customer_create_order') }}</h2>
            <p class="text-sm text-slate-500">Pilih produk, tujuan, dan metode pembayaran. Estimasi harga barang dan biaya pengiriman dihitung otomatis.</p>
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

    <form method="POST" action="{{ route('customer.orders.store') }}" class="grid gap-6 lg:grid-cols-12 items-start">
        @csrf

        <!-- Left Form -->
        <div class="lg:col-span-7 space-y-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div>
                <p class="mb-2 text-xs font-bold uppercase tracking-wider text-slate-500">Pilih Cepat Produk PT Mayora Indah Tbk:</p>
                <div class="flex flex-wrap gap-2">
                    @foreach($productPresets as $preset)
                        <button type="button"
                                onclick="setOrderProduct('{{ $preset['sku'] }}', '{{ $preset['name'] }}', {{ $preset['unit_price_idr'] }}, {{ $preset['weight_per_carton_kg'] }})"
                                class="rounded-lg border border-cyan-200 bg-cyan-50 px-3 py-1.5 text-left text-xs font-semibold text-cyan-900 hover:bg-cyan-100 cursor-pointer transition">
                            <span>+ {{ $preset['name'] }}</span>
                            <span class="ml-1 rounded bg-white/80 px-1.5 py-0.5 text-[10px] font-bold text-cyan-800">Rp {{ number_format($preset['unit_price_idr'], 0, ',', '.') }}/karton</span>
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="grid gap-5 md:grid-cols-2">
                <div>
                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-600">SKU Produk</label>
                    <input id="ord_sku" name="product_sku" value="{{ old('product_sku', 'KPK-100-POUCH') }}" required oninput="recalculateOrderEstimate()" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm font-mono">
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-600">Nama Produk Mayora</label>
                    <input id="ord_name" name="product_name" value="{{ old('product_name', 'Kopiko Real Coffee Candy 100g Pouch') }}" required class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm">
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-600">Jumlah Karton</label>
                    <input id="ord_qty" type="number" name="quantity" value="{{ old('quantity', 500) }}" min="10" required oninput="onQuantityChange()" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm font-semibold">
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-600">Perkiraan Berat (Kg)</label>
                    <input id="ord_weight" type="number" step="0.1" name="gross_weight_kg" value="{{ old('gross_weight_kg', 2500) }}" min="10" required oninput="recalculateOrderEstimate()" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm font-semibold">
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-600">{{ __('messages.dashboard.map.destination') }}</label>
                    <select id="ord_destination" name="destination_location_id" required onchange="recalculateOrderEstimate()" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm">
                        @foreach($destinations as $loc)
                            <option value="{{ $loc->id }}"
                                    data-lat="{{ $loc->latitude }}"
                                    data-lon="{{ $loc->longitude }}"
                                    data-name="{{ $loc->name }}"
                                    @selected(old('destination_location_id') == $loc->id)>
                                [{{ $loc->country_code }}] {{ $loc->name }} ({{ $loc->city }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-600">Preferensi Moda Pengiriman</label>
                    <select id="ord_mode" name="preferred_transport_mode" required onchange="recalculateOrderEstimate()" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm font-semibold">
                        <option value="SEA" @selected(old('preferred_transport_mode') === 'SEA')>{{ __('messages.transport_modes.SEA') }}</option>
                        <option value="ROAD" @selected(old('preferred_transport_mode') === 'ROAD')>{{ __('messages.transport_modes.ROAD') }}</option>
                    </select>
                </div>
            </div>

            <!-- Payment Method Selection -->
            <div class="border-t border-slate-100 pt-5 space-y-3">
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Metode Pembayaran</label>
                <div class="grid gap-3 sm:grid-cols-2">
                    <label class="flex items-start gap-3 rounded-xl border border-slate-200 bg-slate-50/70 p-3.5 cursor-pointer hover:border-ocean-500 transition has-[:checked]:border-ocean-600 has-[:checked]:bg-cyan-50/60">
                        <input type="radio" name="payment_method" value="QRIS" @checked(old('payment_method', 'QRIS') === 'QRIS') onchange="togglePaymentChannel()" class="mt-1 text-ocean-600 focus:ring-ocean-500">
                        <div>
                            <div class="text-sm font-bold text-slate-900">QRIS (Instan)</div>
                            <div class="text-xs text-slate-500">Scan via BCA, Mandiri, BRI, GoPay, OVO, DANA, ShopeePay</div>
                        </div>
                    </label>
                    <label class="flex items-start gap-3 rounded-xl border border-slate-200 bg-slate-50/70 p-3.5 cursor-pointer hover:border-ocean-500 transition has-[:checked]:border-ocean-600 has-[:checked]:bg-cyan-50/60">
                        <input type="radio" name="payment_method" value="VIRTUAL_ACCOUNT" @checked(old('payment_method') === 'VIRTUAL_ACCOUNT') onchange="togglePaymentChannel()" class="mt-1 text-ocean-600 focus:ring-ocean-500">
                        <div>
                            <div class="text-sm font-bold text-slate-900">Virtual Account Bank</div>
                            <div class="text-xs text-slate-500">Transfer otomatis BCA, Mandiri, BNI, atau BRI</div>
                        </div>
                    </label>
                </div>

                <div id="va-channel-box" class="hidden rounded-xl border border-slate-200 bg-slate-50 p-3.5">
                    <p class="mb-2 text-xs font-bold uppercase tracking-wider text-slate-600">Pilih Bank Virtual Account:</p>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                        @foreach(['BCA' => 'BCA VA', 'MANDIRI' => 'Mandiri VA', 'BNI' => 'BNI VA', 'BRI' => 'BRI VA'] as $bankCode => $bankLabel)
                            <label class="flex items-center justify-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-slate-700 cursor-pointer has-[:checked]:border-ocean-600 has-[:checked]:bg-ocean-600 has-[:checked]:text-white transition">
                                <input type="radio" name="payment_channel" value="{{ $bankCode }}" @checked(old('payment_channel', 'BCA') === $bankCode) onchange="recalculateOrderEstimate()" class="sr-only">
                                <span>{{ $bankLabel }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-600">Catatan Pesanan untuk Tim Logistik Mayora</label>
                <textarea name="customer_notes" rows="2" placeholder="Contoh: Mohon kemasan food-grade dan sertifikat ekspor." class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm">{{ old('customer_notes') }}</textarea>
            </div>

            <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
                <a href="{{ route('customer.portal') }}" class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50">Batal</a>
                <button type="submit" class="rounded-xl bg-ocean-600 px-6 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-ocean-700 cursor-pointer">
                    Buat Pesanan &amp; Terbitkan Nota
                </button>
            </div>
        </div>

        <!-- Right Live Invoice / Cost Estimate Card -->
        <aside class="lg:col-span-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm lg:sticky lg:top-16 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-ocean-600">Estimasi Nota Tagihan</p>
                    <h3 class="text-lg font-extrabold text-slate-900">Ringkasan Biaya Pesanan</h3>
                </div>
                <span class="rounded-full bg-emerald-50 border border-emerald-200 px-2.5 py-1 text-[11px] font-bold text-emerald-700">IDR</span>
            </div>

            <div class="space-y-2.5 text-sm">
                <div class="flex justify-between gap-2 text-slate-600">
                    <span>Harga Satuan Barang</span>
                    <span id="est-unit-price" class="font-mono-numbers font-semibold text-slate-900">Rp 185.000</span>
                </div>
                <div class="flex justify-between gap-2 text-slate-600">
                    <span>Subtotal Barang (<span id="est-qty-label">500</span> karton)</span>
                    <span id="est-items-subtotal" class="font-mono-numbers font-bold text-slate-900">Rp 92.500.000</span>
                </div>
            </div>

            <div class="border-t border-dashed border-slate-200 pt-3 space-y-2 text-sm">
                <div class="flex justify-between gap-2 text-xs text-slate-500">
                    <span>Estimasi Jarak (<span id="est-mode-label">SEA</span>)</span>
                    <span id="est-distance" class="font-mono-numbers font-semibold text-slate-700">~0 km</span>
                </div>
                <div class="flex justify-between gap-2 text-slate-600">
                    <span>Biaya Pengurusan &amp; Dokumen</span>
                    <span id="est-ship-base" class="font-mono-numbers font-semibold text-slate-900">Rp 1.750.000</span>
                </div>
                <div class="flex justify-between gap-2 text-slate-600">
                    <span>Ongkos Kirim Berat &amp; Jarak</span>
                    <span id="est-ship-var" class="font-mono-numbers font-semibold text-slate-900">Rp 0</span>
                </div>
                <div class="flex justify-between gap-2 text-slate-700 font-semibold">
                    <span>Total Biaya Pengiriman</span>
                    <span id="est-ship-total" class="font-mono-numbers font-bold text-ocean-700">Rp 0</span>
                </div>
            </div>

            <div class="rounded-xl bg-slate-900 p-4 text-white">
                <div class="flex items-center justify-between text-xs text-slate-300">
                    <span>Total Tagihan (Barang + Ongkir)</span>
                    <span id="est-pay-label" class="rounded bg-white/15 px-2 py-0.5 text-[10px] font-bold uppercase">QRIS</span>
                </div>
                <div id="est-grand-total" class="mt-1 font-mono-numbers text-2xl font-extrabold text-amber-300">Rp 0</div>
                <p class="mt-1 text-[11px] text-slate-400">Nota resmi dengan kode QRIS / Virtual Account akan langsung muncul setelah pesanan dikirim.</p>
            </div>
        </aside>
    </form>
</div>

<script>
    const PRODUCT_PRICES = @json(collect($productPresets)->keyBy('sku'));
    const DEFAULT_UNIT_PRICE = {{ \App\Services\OrderPricingService::DEFAULT_UNIT_PRICE_IDR }};
    const ORIGIN_LAT = {{ \App\Services\OrderPricingService::ORIGIN_LAT }};
    const ORIGIN_LON = {{ \App\Services\OrderPricingService::ORIGIN_LON }};

    let activeWeightPerCarton = 5.0;

    function formatIdr(amount) {
        return 'Rp ' + Math.round(amount).toLocaleString('id-ID');
    }

    function haversineKm(lat1, lon1, lat2, lon2) {
        if (!lat2 || !lon2 || isNaN(lat2) || isNaN(lon2)) return 1200;
        const toRad = (deg) => deg * Math.PI / 180;
        const dLat = toRad(lat2 - lat1);
        const dLon = toRad(lon2 - lon1);
        const a = Math.sin(dLat / 2) ** 2 + Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLon / 2) ** 2;
        const c = 2 * Math.asin(Math.min(1, Math.sqrt(a)));
        return Math.max(150, Math.round(6371 * c));
    }

    function setOrderProduct(sku, name, unitPrice, weightPerCarton) {
        document.getElementById('ord_sku').value = sku;
        document.getElementById('ord_name').value = name;
        activeWeightPerCarton = weightPerCarton || 5.0;
        const qty = Math.max(10, parseInt(document.getElementById('ord_qty').value || '10', 10));
        document.getElementById('ord_weight').value = Math.round(qty * activeWeightPerCarton * 10) / 10;
        recalculateOrderEstimate();
    }

    function onQuantityChange() {
        const qty = Math.max(10, parseInt(document.getElementById('ord_qty').value || '10', 10));
        document.getElementById('ord_weight').value = Math.round(qty * activeWeightPerCarton * 10) / 10;
        recalculateOrderEstimate();
    }

    function togglePaymentChannel() {
        const method = document.querySelector('input[name="payment_method"]:checked')?.value || 'QRIS';
        const vaBox = document.getElementById('va-channel-box');
        if (method === 'VIRTUAL_ACCOUNT') {
            vaBox.classList.remove('hidden');
        } else {
            vaBox.classList.add('hidden');
        }
        recalculateOrderEstimate();
    }

    function recalculateOrderEstimate() {
        const sku = (document.getElementById('ord_sku').value || '').trim().toUpperCase();
        const productInfo = PRODUCT_PRICES[sku];
        const unitPrice = productInfo ? Number(productInfo.unit_price_idr) : DEFAULT_UNIT_PRICE;

        const qty = Math.max(1, parseInt(document.getElementById('ord_qty').value || '0', 10));
        const weight = Math.max(10, parseFloat(document.getElementById('ord_weight').value || '10'));
        const mode = document.getElementById('ord_mode').value || 'SEA';

        const destSelect = document.getElementById('ord_destination');
        const selectedOpt = destSelect.options[destSelect.selectedIndex];
        const destLat = parseFloat(selectedOpt?.dataset.lat || '');
        const destLon = parseFloat(selectedOpt?.dataset.lon || '');
        const distanceKm = haversineKm(ORIGIN_LAT, ORIGIN_LON, destLat, destLon);

        const itemsSubtotal = unitPrice * qty;
        let baseHandling = 1750000;
        let ratePerKg = 3500 + (distanceKm * 0.85);
        if (mode === 'ROAD') {
            baseHandling = 850000;
            ratePerKg = 2800 + (distanceKm * 1.20);
        }

        const shippingCost = Math.round((baseHandling + (weight * ratePerKg)) / 1000) * 1000;
        const shippingVar = Math.max(0, shippingCost - baseHandling);
        const grandTotal = itemsSubtotal + shippingCost;

        const method = document.querySelector('input[name="payment_method"]:checked')?.value || 'QRIS';
        const bank = document.querySelector('input[name="payment_channel"]:checked')?.value || 'BCA';

        document.getElementById('est-unit-price').textContent = formatIdr(unitPrice);
        document.getElementById('est-qty-label').textContent = qty.toLocaleString('id-ID');
        document.getElementById('est-items-subtotal').textContent = formatIdr(itemsSubtotal);
        document.getElementById('est-mode-label').textContent = mode;
        document.getElementById('est-distance').textContent = '~' + distanceKm.toLocaleString('id-ID') + ' km';
        document.getElementById('est-ship-base').textContent = formatIdr(baseHandling);
        document.getElementById('est-ship-var').textContent = formatIdr(shippingVar);
        document.getElementById('est-ship-total').textContent = formatIdr(shippingCost);
        document.getElementById('est-grand-total').textContent = formatIdr(grandTotal);
        document.getElementById('est-pay-label').textContent = method === 'VIRTUAL_ACCOUNT' ? ('VA ' + bank) : 'QRIS';
    }

    document.addEventListener('DOMContentLoaded', () => {
        togglePaymentChannel();
        recalculateOrderEstimate();
    });
</script>
@endsection
