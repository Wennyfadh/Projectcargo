@extends('layouts.app')

@section('title', 'Nota Pesanan ' . $order->order_number)
@section('page-title', 'Nota Pemesanan & Pembayaran')

@section('content')
<div class="mx-auto max-w-4xl space-y-6 p-5 md:p-8">
    <!-- Action Bar (Hidden on Print) -->
    <div class="flex flex-wrap items-center justify-between gap-3 print:hidden">
        <a href="{{ route('customer.orders.index') }}" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
            ← {{ __('messages.nav.customer_orders') }}
        </a>
        <div class="flex items-center gap-2">
            <button type="button" onclick="window.print()" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">
                🖨️ {{ __('messages.orders_page.nota_print') }}
            </button>
        </div>
    </div>

    @if(session('status'))
        <div class="flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800 print:hidden">
            <x-icon name="check-circle" class="h-4 w-4 text-emerald-600" />
            <span>{{ session('status') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="flex items-center gap-2 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-800 print:hidden">
            <x-icon name="x-circle" class="h-4 w-4 text-rose-600" />
            <span>{{ session('error') }}</span>
        </div>
    @endif

    <!-- Official Nota / Invoice Card -->
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm print:shadow-none print:border-slate-300">
        <!-- Header -->
        <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 bg-navy-950 px-6 py-6 text-white">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-[#DFC57B]">PT Mayora Indah Tbk · JenyaGoo Logistics</p>
                <h2 class="mt-1 text-2xl font-extrabold tracking-tight">{{ __('messages.orders_page.nota_title') }}</h2>
                <p class="mt-1 font-mono text-sm text-rose-100/90">No. Nota: <strong>{{ $order->order_number }}</strong></p>
            </div>
            <div class="text-right space-y-1.5">
                @if($order->payment_status === 'paid')
                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-500 px-3.5 py-1 text-xs font-extrabold text-white">
                        ✓ {{ __('messages.orders_page.paid') }}
                    </span>
                @elseif($order->payment_status === 'refunded')
                    <span class="inline-flex items-center gap-1 rounded-full bg-sky-500 px-3.5 py-1 text-xs font-extrabold text-white">
                        ↩ {{ __('messages.orders_page.refunded') }}
                    </span>
                @elseif($order->payment_status === 'cancelled')
                    <span class="inline-flex items-center gap-1 rounded-full bg-rose-500 px-3.5 py-1 text-xs font-extrabold text-white">
                        ✕ {{ __('messages.orders_page.cancelled') }}
                    </span>
                @else
                    <span class="inline-flex items-center gap-1 rounded-full bg-amber-400 px-3.5 py-1 text-xs font-extrabold text-navy-950">
                        ⏳ {{ __('messages.orders_page.unpaid') }}
                    </span>
                @endif
                <div class="text-xs text-rose-100/80">Tanggal: {{ $order->created_at?->format('d M Y, H:i') }} WIB</div>
            </div>
        </div>

        <!-- Customer & Destination Info -->
        <div class="grid gap-6 border-b border-slate-100 bg-slate-50/70 px-6 py-5 sm:grid-cols-2 text-sm">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Pemesan / Consignee</p>
                <p class="mt-1 font-bold text-slate-900">{{ $order->customer?->company_name ?? $order->customer?->name }}</p>
                <p class="text-xs text-slate-600">{{ $order->customer?->name }} · {{ $order->customer?->email }}</p>
                @if($order->customer?->phone)
                    <p class="text-xs text-slate-500">{{ $order->customer->phone }}</p>
                @endif
            </div>
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Tujuan &amp; Moda Pengiriman</p>
                <p class="mt-1 font-bold text-slate-900">{{ $order->destination?->name ?? '—' }}</p>
                <p class="text-xs text-slate-600">{{ $order->destination?->city }}, {{ $order->destination?->country_code }} · Moda: <strong>{{ $order->preferred_transport_mode }}</strong></p>
                <p class="text-xs text-slate-500">Estimasi Jarak dari Jakarta: <strong class="font-mono-numbers">{{ number_format((float) $order->shipping_distance_km, 0, ',', '.') }} km</strong></p>
            </div>
        </div>

        <!-- Item & Shipping Breakdown Table -->
        <div class="p-6 space-y-6">
            <div>
                <h3 class="mb-3 text-xs font-bold uppercase tracking-wider text-slate-500">Rincian Harga Barang &amp; Biaya Pengiriman</h3>
                <div class="overflow-x-auto rounded-xl border border-slate-200">
                    <table class="min-w-full text-left text-sm">
                        <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-4 py-3">Deskripsi</th>
                                <th class="px-4 py-3 text-right">Kuantitas / Berat</th>
                                <th class="px-4 py-3 text-right">Tarif Satuan</th>
                                <th class="px-4 py-3 text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr>
                                <td class="px-4 py-3.5">
                                    <div class="font-bold text-slate-900">{{ $order->product_name }}</div>
                                    <div class="font-mono text-xs text-slate-500">SKU: {{ $order->product_sku }}</div>
                                </td>
                                <td class="px-4 py-3.5 text-right font-mono-numbers text-slate-700">
                                    {{ number_format($order->quantity, 0, ',', '.') }} Karton
                                    <div class="text-xs text-slate-400">{{ number_format($order->gross_weight_kg, 0, ',', '.') }} Kg</div>
                                </td>
                                <td class="px-4 py-3.5 text-right font-mono-numbers text-slate-700">
                                    Rp {{ number_format((float) $order->unit_price_idr, 0, ',', '.') }} / karton
                                </td>
                                <td class="px-4 py-3.5 text-right font-mono-numbers font-bold text-slate-900">
                                    Rp {{ number_format((float) $order->items_subtotal_idr, 0, ',', '.') }}
                                </td>
                            </tr>
                            <tr class="bg-slate-50/40">
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-slate-800">Biaya Pengurusan Ekspor &amp; Dokumen ({{ $order->preferred_transport_mode }})</div>
                                    <div class="text-xs text-slate-500">Customs clearance, dokumen PEB, &amp; handling terminal</div>
                                </td>
                                <td class="px-4 py-3 text-right text-xs text-slate-500">1 Paket</td>
                                <td class="px-4 py-3 text-right font-mono-numbers text-slate-700">Rp {{ number_format($baseHandling, 0, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right font-mono-numbers font-semibold text-slate-900">Rp {{ number_format($baseHandling, 0, ',', '.') }}</td>
                            </tr>
                            <tr class="bg-slate-50/40">
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-slate-800">Ongkos Kirim Berat &amp; Jarak ({{ number_format((float) $order->shipping_distance_km, 0, ',', '.') }} km)</div>
                                    <div class="text-xs text-slate-500">Tarif kargo berdasarkan berat {{ number_format($order->gross_weight_kg, 0, ',', '.') }} Kg &amp; jarak rute</div>
                                </td>
                                <td class="px-4 py-3 text-right font-mono-numbers text-slate-600">{{ number_format($order->gross_weight_kg, 0, ',', '.') }} Kg</td>
                                <td class="px-4 py-3 text-right font-mono-numbers text-slate-700">
                                    Rp {{ number_format($order->gross_weight_kg > 0 ? ($shippingVariable / $order->gross_weight_kg) : 0, 0, ',', '.') }} / Kg
                                </td>
                                <td class="px-4 py-3 text-right font-mono-numbers font-semibold text-slate-900">Rp {{ number_format($shippingVariable, 0, ',', '.') }}</td>
                            </tr>
                        </tbody>
                        <tfoot class="border-t-2 border-slate-200 bg-slate-50 text-sm">
                            <tr>
                                <td colspan="3" class="px-4 py-2.5 text-right font-semibold text-slate-600">{{ __('messages.orders_page.nota_total_goods') }}</td>
                                <td class="px-4 py-2.5 text-right font-mono-numbers font-bold text-slate-900">Rp {{ number_format((float) $order->items_subtotal_idr, 0, ',', '.') }}</td>
                            </tr>
                            <tr>
                                <td colspan="3" class="px-4 py-2.5 text-right font-semibold text-slate-600">{{ __('messages.orders_page.nota_total_shipping') }}</td>
                                <td class="px-4 py-2.5 text-right font-mono-numbers font-bold text-ocean-700">Rp {{ number_format((float) $order->shipping_cost_idr, 0, ',', '.') }}</td>
                            </tr>
                            <tr class="bg-navy-950 text-white">
                                <td colspan="3" class="px-4 py-3.5 text-right text-base font-extrabold">{{ __('messages.orders_page.nota_grand_total') }}</td>
                                <td class="px-4 py-3.5 text-right font-mono-numbers text-xl font-extrabold text-[#DFC57B]">Rp {{ number_format((float) $order->total_amount_idr, 0, ',', '.') }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <!-- Payment Instruction Box: QRIS or Virtual Account -->
            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-3 mb-4">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Instruksi Pembayaran</p>
                        <h4 class="text-base font-extrabold text-slate-900">
                            @if($order->payment_method === 'VIRTUAL_ACCOUNT')
                                Virtual Account Bank {{ $order->payment_channel ?? 'BCA' }}
                            @else
                                Pembayaran Instan QRIS (PT Mayora Indah Tbk)
                            @endif
                        </h4>
                    </div>
                    <span class="rounded-lg bg-white border border-slate-200 px-3 py-1 font-mono text-xs font-bold text-slate-700">
                        {{ $order->payment_code }}
                    </span>
                </div>

                @if($order->payment_method === 'VIRTUAL_ACCOUNT')
                    <div class="grid gap-4 sm:grid-cols-2 items-center">
                        <div class="rounded-xl border border-slate-200 bg-white p-4">
                            <p class="text-xs font-semibold text-slate-500">Nomor Virtual Account ({{ $order->payment_channel ?? 'BCA' }})</p>
                            <div class="mt-1 flex items-center justify-between gap-2">
                                <span id="va-number-text" class="font-mono-numbers text-xl font-extrabold tracking-wider text-slate-900">{{ $order->payment_code }}</span>
                                <button type="button" onclick="copyPaymentCode('{{ $order->payment_code }}', this)" class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-bold text-slate-700 hover:bg-slate-100 cursor-pointer print:hidden">
                                    Salin
                                </button>
                            </div>
                            <p class="mt-2 text-xs text-slate-500">Nominal transfer harus sesuai: <strong class="text-slate-900">Rp {{ number_format((float) $order->total_amount_idr, 0, ',', '.') }}</strong></p>
                        </div>
                        <ol class="list-decimal pl-5 space-y-1 text-xs text-slate-600">
                            <li>Buka aplikasi Mobile Banking / ATM <strong>{{ $order->payment_channel ?? 'BCA' }}</strong>.</li>
                            <li>Pilih menu <strong>Transfer &rarr; Virtual Account</strong>.</li>
                            <li>Masukkan nomor VA <strong>{{ $order->payment_code }}</strong>.</li>
                            <li>Periksa rincian tagihan PT Mayora Indah Tbk dan selesaikan pembayaran.</li>
                        </ol>
                    </div>
                @else
                    <div class="flex flex-col sm:flex-row items-center gap-5">
                        <div class="shrink-0 rounded-2xl border border-slate-200 bg-white p-3 shadow-xs">
                            <div id="qris-svg-container" class="h-36 w-36"></div>
                            <p class="mt-1.5 text-center font-mono text-[10px] font-bold text-slate-500">QRIS · NMID 1029384756</p>
                        </div>
                        <div class="space-y-2 text-xs text-slate-600">
                            <p class="font-bold text-slate-900 text-sm">Scan QRIS menggunakan aplikasi pembayaran apa saja:</p>
                            <p>Mendukung <strong>BCA Mobile, Livin' Mandiri, BRImo, BNI Mobile, GoPay, OVO, DANA, LinkAja, dan ShopeePay</strong>.</p>
                            <p>Kode Referensi: <strong class="font-mono text-slate-800">{{ $order->payment_code }}</strong></p>
                            <p>Total yang harus dibayar: <strong class="text-slate-900">Rp {{ number_format((float) $order->total_amount_idr, 0, ',', '.') }}</strong></p>
                        </div>
                    </div>
                @endif

                <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 pt-4 print:hidden">
                    @if($order->payment_status === 'paid')
                        <div class="space-y-1">
                            <div class="text-xs font-semibold text-emerald-700">
                                ✓ Pembayaran telah diterima pada {{ $order->paid_at?->format('d M Y, H:i') }} WIB.
                            </div>
                            @if($order->status === 'pending_review')
                                <div class="text-xs text-sky-700 bg-sky-50 border border-sky-200 rounded-lg px-3 py-1.5">
                                    🛡️ {{ __('messages.orders_page.escrow_notice') }}
                                </div>
                            @endif
                        </div>
                    @elseif($order->payment_status === 'refunded')
                        <div class="w-full rounded-xl border border-sky-200 bg-sky-50 p-3.5 text-xs text-sky-900 space-y-1">
                            <div class="font-bold">↩ {{ __('messages.orders_page.refund_notice') }}</div>
                            <div>{{ __('messages.orders_page.refund_ref_label') }}: <strong class="font-mono">{{ $order->refund_reference ?? '—' }}</strong> · {{ $order->refunded_at?->format('d M Y, H:i') }} WIB</div>
                            @if($order->review_notes)
                                <div class="text-sky-800">Alasan penolakan: "{{ $order->review_notes }}"</div>
                            @endif
                        </div>
                    @elseif($order->payment_status === 'cancelled' || $order->status === 'rejected')
                        <div class="w-full rounded-xl border border-rose-200 bg-rose-50 p-3.5 text-xs text-rose-800">
                            ✕ {{ __('messages.orders_page.cancelled_notice') }}
                            @if($order->review_notes)
                                <div class="mt-1">Alasan: "{{ $order->review_notes }}"</div>
                            @endif
                        </div>
                    @else
                        <div class="text-xs text-slate-500">Sudah melakukan transfer / scan QRIS? Klik tombol konfirmasi di samping.</div>
                        <form method="POST" action="{{ route('customer.orders.pay', $order) }}">
                            @csrf
                            <button type="submit" class="rounded-xl bg-emerald-600 px-5 py-2.5 text-xs font-bold text-white shadow-sm hover:bg-emerald-700 cursor-pointer">
                                ✓ {{ __('messages.orders_page.nota_confirm_pay') }}
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </section>
</div>

<script>
    function copyPaymentCode(code, btn) {
        if (navigator.clipboard) {
            navigator.clipboard.writeText(code);
        }
        const orig = btn.textContent;
        btn.textContent = 'Tersalin!';
        setTimeout(() => { btn.textContent = orig; }, 1500);
    }

    // Deterministic clean QR-style matrix SVG for QRIS preview
    (function renderQrisMatrix() {
        const container = document.getElementById('qris-svg-container');
        if (!container) return;
        const seedStr = @json($order->payment_code . '|' . $order->total_amount_idr);
        const size = 21;
        let hash = 2166136261;
        for (let i = 0; i < seedStr.length; i++) {
            hash ^= seedStr.charCodeAt(i);
            hash = Math.imul(hash, 16777619);
        }

        const isFinder = (r, c) => {
            const inTopLeft = r < 7 && c < 7;
            const inTopRight = r < 7 && c >= size - 7;
            const inBottomLeft = r >= size - 7 && c < 7;
            if (!inTopLeft && !inTopRight && !inBottomLeft) return null;
            const lr = r >= size - 7 ? r - (size - 7) : r;
            const lc = c >= size - 7 ? c - (size - 7) : c;
            if (lr === 0 || lr === 6 || lc === 0 || lc === 6) return true;
            if (lr >= 2 && lr <= 4 && lc >= 2 && lc <= 4) return true;
            return false;
        };

        let rects = '';
        for (let r = 0; r < size; r++) {
            for (let c = 0; c < size; c++) {
                const finder = isFinder(r, c);
                let filled = false;
                if (finder !== null) {
                    filled = finder;
                } else {
                    hash ^= (r * 31 + c * 17);
                    hash = Math.imul(hash, 16777619);
                    filled = ((hash >>> 0) % 10) < 5;
                }
                if (filled) {
                    rects += `<rect x="${c}" y="${r}" width="1" height="1" fill="#0f172a"/>`;
                }
            }
        }
        container.innerHTML = `<svg viewBox="0 0 ${size} ${size}" class="h-full w-full" shape-rendering="crispEdges"><rect width="${size}" height="${size}" fill="#ffffff"/>${rects}</svg>`;
    })();
</script>
@endsection
