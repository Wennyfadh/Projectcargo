@extends('layouts.app')

@section('title', __('messages.page_titles.admin_oversight'))
@section('page-title', __('messages.nav.admin_oversight'))

@section('content')
<div class="space-y-6 p-5 md:p-8">
    <!-- Admin Oversight Header (Burgundy + Muted Gold Accent) -->
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-[#430917] via-[#5B0E20] to-[#7D1530] border-b-2 border-[#C9A24B] p-6 text-white shadow-lg">
        <div class="relative z-10 flex flex-wrap items-center justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-2 rounded-full bg-white/10 border border-[#C9A24B]/35 px-3 py-1 text-xs font-bold text-[#DFC57B]">
                        <x-icon name="shield" class="h-3.5 w-3.5" />
                        <span>{{ __('messages.rbac.admin_full_badge') }}</span>
                    </span>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-500/20 border border-emerald-400/30 px-2.5 py-1 text-[11px] font-bold text-emerald-200">
                        <span class="h-2 w-2 rounded-full bg-emerald-400 animate-pulse"></span>
                        <span>Live Audit Feed · <span id="oversightSyncClock">{{ now()->format('H:i:s') }}</span></span>
                    </span>
                </div>
                <h2 class="mt-2 text-2xl font-bold text-white md:text-3xl">{{ __('messages.rbac.oversight_title') }}</h2>
                <p class="mt-1 max-w-2xl text-sm text-rose-100/85">{{ __('messages.rbac.oversight_sub') }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('orders.screening.index') }}" class="inline-flex items-center gap-1.5 rounded-xl border border-[#C9A24B]/50 bg-white/10 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-white/20">
                    <x-icon name="check-circle" class="h-4 w-4 text-[#DFC57B]" /> {{ __('messages.nav.order_screening') }}
                </a>
                <a href="{{ route('shipments.create') }}" class="rounded-xl bg-[#C9A24B] px-4 py-2.5 text-sm font-extrabold text-[#430917] shadow-md transition hover:bg-[#B8963E]">
                    {{ __('messages.rbac.btn_create_shipment') }}
                </a>
            </div>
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

    <!-- 0. Operator Activity KPI Summary Cards -->
    <section class="grid gap-4 md:grid-cols-2">
        @foreach($operatorSummaries as $sum)
            @php $op = $sum['operator']; @endphp
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-cyan-300">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="grid h-8 w-8 place-items-center rounded-full bg-amber-100 text-xs font-extrabold text-amber-800">
                                {{ strtoupper(substr($op->name, 0, 1)) }}
                            </span>
                            <div>
                                <h3 class="text-sm font-bold text-slate-900">{{ $op->name }}</h3>
                                <p class="text-[11px] text-slate-500">{{ $op->email }}</p>
                            </div>
                        </div>
                    </div>
                    <a href="{{ route('admin.oversight', ['operator_id' => $op->id]) }}"
                       class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11px] font-bold text-ocean-700 hover:bg-cyan-50">
                        Lihat Semua ({{ $sum['total_actions'] }})
                    </a>
                </div>

                <div class="mt-4 grid grid-cols-4 gap-2 text-center">
                    <a href="{{ route('admin.oversight', ['operator_id' => $op->id, 'action' => 'ORDER_APPROVED']) }}" class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-2 hover:bg-emerald-100/70 transition">
                        <div class="text-lg font-black text-emerald-700">{{ $sum['orders_approved'] }}</div>
                        <div class="text-[10px] font-bold text-emerald-800 leading-tight">Konfirmasi Pesanan</div>
                    </a>
                    <a href="{{ route('admin.oversight', ['operator_id' => $op->id, 'action' => 'ORDER_REJECTED']) }}" class="rounded-xl border border-rose-200 bg-rose-50/70 p-2 hover:bg-rose-100/70 transition">
                        <div class="text-lg font-black text-rose-700">{{ $sum['orders_rejected'] }}</div>
                        <div class="text-[10px] font-bold text-rose-800 leading-tight">Tolak Pesanan</div>
                    </a>
                    <a href="{{ route('admin.oversight', ['operator_id' => $op->id, 'action' => 'SHIPMENT_UPDATES']) }}" class="rounded-xl border border-amber-200 bg-amber-50/70 p-2 hover:bg-amber-100/70 transition">
                        <div class="text-lg font-black text-amber-700">{{ $sum['shipments_created'] + $sum['shipments_updated'] }}</div>
                        <div class="text-[10px] font-bold text-amber-800 leading-tight">Kelola Shipment</div>
                    </a>
                    <a href="{{ route('admin.oversight', ['operator_id' => $op->id, 'action' => 'TIMELINE_EVENT_ADDED']) }}" class="rounded-xl border border-indigo-200 bg-indigo-50/70 p-2 hover:bg-indigo-100/70 transition">
                        <div class="text-lg font-black text-indigo-700">{{ $sum['timeline_added'] }}</div>
                        <div class="text-[10px] font-bold text-indigo-800 leading-tight">Update Timeline</div>
                    </a>
                </div>

                <p class="mt-3 flex items-center gap-1.5 text-[11px] text-slate-400">
                    <x-icon name="clock" class="h-3.5 w-3.5" />
                    <span>Aktivitas terakhir: {{ $sum['last_action_at'] ? $sum['last_action_at']->format('d M Y H:i') . ' (' . $sum['last_action_at']->diffForHumans() . ')' : 'Belum ada aktivitas' }}</span>
                </p>
            </div>
        @endforeach
    </section>

    <!-- 1. Operator Activity Oversight (Detailed Audit Log) -->
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 bg-slate-50/70 px-6 py-4">
            <div>
                <h3 class="inline-flex items-center gap-2 font-bold text-slate-900">
                    <x-icon name="layers" class="h-4 w-4 text-[#7D1530]" />
                    <span>{{ __('messages.rbac.operator_activity') }}</span>
                </h3>
                <p class="text-xs text-slate-500">Memantau setiap aksi operator: konfirmasi/tolak pesanan customer, pembuatan shipment, perubahan status, dan input timeline.</p>
            </div>
            <form method="GET" action="{{ route('admin.oversight') }}" class="flex flex-wrap items-center gap-2">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari no. pesanan / shipment / produk..."
                       class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 w-48">

                <select name="operator_id" onchange="this.form.submit()" class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700">
                    <option value="">{{ __('messages.rbac.filter_operator') }}</option>
                    @foreach($operators as $op)
                        <option value="{{ $op->id }}" @selected((string) request('operator_id') === (string) $op->id)>{{ $op->name }}</option>
                    @endforeach
                </select>

                <select name="action" onchange="this.form.submit()" class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700">
                    <option value="">Semua Jenis Aksi</option>
                    <option value="ORDER_APPROVED" @selected(request('action') === 'ORDER_APPROVED')>Konfirmasi Pesanan</option>
                    <option value="ORDER_REJECTED" @selected(request('action') === 'ORDER_REJECTED')>Tolak Pesanan</option>
                    <option value="CREATED" @selected(request('action') === 'CREATED')>Buat Shipment</option>
                    <option value="SHIPMENT_UPDATES" @selected(request('action') === 'SHIPMENT_UPDATES')>Ubah Status / ETA / Kendala</option>
                    <option value="TIMELINE_EVENT_ADDED" @selected(request('action') === 'TIMELINE_EVENT_ADDED')>Tambah Timeline</option>
                </select>

                <button type="submit" class="rounded-lg bg-ocean-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-ocean-700 cursor-pointer">Filter</button>
                @if(request()->hasAny(['operator_id', 'action', 'search']))
                    <a href="{{ route('admin.oversight') }}" class="rounded-lg border border-slate-200 bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-200">Reset</a>
                @endif
            </form>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Waktu</th>
                        <th class="px-5 py-3">Operator</th>
                        <th class="px-5 py-3">Jenis Aksi</th>
                        <th class="px-5 py-3">Pesanan / Shipment</th>
                        <th class="px-5 py-3">Ringkasan Aktivitas</th>
                    </tr>
                </thead>
                <tbody id="oversightLogsTbody" class="divide-y divide-slate-100">
                    @forelse($operatorLogs as $log)
                        @php $entry = \App\Http\Controllers\Web\AdminOversightController::formatLogEntry($log, $shipmentsMap, $ordersMap); @endphp
                        <tr class="hover:bg-slate-50 transition">
                            <td class="whitespace-nowrap px-5 py-3.5 text-xs text-slate-500 font-mono">
                                <div class="font-semibold text-slate-700">{{ $entry['created_at'] }}</div>
                                <div class="text-[10px] text-slate-400">{{ $entry['relative_time'] }}</div>
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="font-semibold text-slate-800">{{ $entry['operator_name'] }}</div>
                                <div class="text-[11px] text-slate-400">{{ $entry['operator_email'] }}</div>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5">
                                <span class="inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-xs font-bold {{ $entry['action_badge'] }}">
                                    <x-icon :name="$entry['action_icon'] ?? 'edit'" class="h-3 w-3" />
                                    <span>{{ $entry['action_label'] }}</span>
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5">
                                @if($entry['target_url'])
                                    <a href="{{ $entry['target_url'] }}" class="font-mono text-xs font-extrabold text-ocean-600 hover:underline">{{ $entry['target_label'] }}</a>
                                @else
                                    <span class="font-mono text-xs font-extrabold text-slate-800">{{ $entry['target_label'] }}</span>
                                @endif
                                @if($entry['target_sub'])
                                    <div class="text-[11px] text-slate-500 max-w-[200px] truncate">{{ $entry['target_sub'] }}</div>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-xs text-slate-700 max-w-md">
                                <p class="font-medium leading-relaxed">{{ $entry['summary'] }}</p>
                                @if($entry['notes'])
                                    <p class="mt-1 flex items-center gap-1 text-[11px] text-slate-500 italic"><x-icon name="message-square" class="h-3 w-3 shrink-0" /> Catatan: "{{ $entry['notes'] }}"</p>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-8 text-center text-slate-500">Belum ada aktivitas operator yang sesuai filter.</td></tr>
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
            <h3 class="inline-flex items-center gap-2 font-bold text-slate-900">
                <x-icon name="shopping-cart" class="h-4 w-4 text-[#7D1530]" />
                <span>{{ __('messages.rbac.customer_orders') }}</span>
            </h3>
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
            <h3 class="inline-flex items-center gap-2 font-bold text-slate-900">
                <x-icon name="user" class="h-4 w-4 text-[#7D1530]" />
                <span>{{ __('messages.rbac.user_management') }}</span>
            </h3>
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

@push('scripts')
<script>
    (function () {
        const hasSearch = @json(request()->filled('search'));
        const currentPage = {{ (int) request('logs_page', 1) }};
        if (hasSearch || currentPage > 1) return;

        const feedUrl = @json(route('admin.oversight.feed', request()->only(['operator_id', 'action'])));
        const tbody = document.getElementById('oversightLogsTbody');
        const syncClock = document.getElementById('oversightSyncClock');

        const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));

        async function pollOperatorFeed() {
            try {
                const res = await fetch(feedUrl, { headers: { 'Accept': 'application/json' } });
                if (!res.ok) return;
                const data = await res.json();
                if (syncClock && data.synced_at) syncClock.textContent = data.synced_at;
                if (!tbody || !Array.isArray(data.items) || data.items.length === 0) return;

                tbody.innerHTML = data.items.map(item => {
                    const targetHtml = item.target_url
                        ? `<a href="${esc(item.target_url)}" class="font-mono text-xs font-extrabold text-ocean-600 hover:underline">${esc(item.target_label)}</a>`
                        : `<span class="font-mono text-xs font-extrabold text-slate-800">${esc(item.target_label)}</span>`;
                    const subHtml = item.target_sub
                        ? `<div class="text-[11px] text-slate-500 max-w-[200px] truncate">${esc(item.target_sub)}</div>`
                        : '';
                    const noteHtml = item.notes
                        ? `<p class="mt-1 flex items-center gap-1 text-[11px] text-slate-500 italic">${window.ctSvgIcon('message-square', 'h-3 w-3 shrink-0')} Catatan: "${esc(item.notes)}"</p>`
                        : '';

                    return `<tr class="hover:bg-slate-50 transition">
                        <td class="whitespace-nowrap px-5 py-3.5 text-xs text-slate-500 font-mono">
                            <div class="font-semibold text-slate-700">${esc(item.created_at)}</div>
                            <div class="text-[10px] text-slate-400">${esc(item.relative_time)}</div>
                        </td>
                        <td class="px-5 py-3.5">
                            <div class="font-semibold text-slate-800">${esc(item.operator_name)}</div>
                            <div class="text-[11px] text-slate-400">${esc(item.operator_email)}</div>
                        </td>
                        <td class="whitespace-nowrap px-5 py-3.5">
                            <span class="inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-xs font-bold ${esc(item.action_badge)}">${window.ctSvgIcon(item.action_icon || 'edit', 'h-3 w-3')}<span>${esc(item.action_label)}</span></span>
                        </td>
                        <td class="whitespace-nowrap px-5 py-3.5">${targetHtml}${subHtml}</td>
                        <td class="px-5 py-3.5 text-xs text-slate-700 max-w-md">
                            <p class="font-medium leading-relaxed">${esc(item.summary)}</p>
                            ${noteHtml}
                        </td>
                    </tr>`;
                }).join('');
            } catch (e) {}
        }

        setInterval(pollOperatorFeed, 8000);
    })();
</script>
@endpush
