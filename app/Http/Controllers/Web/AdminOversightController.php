<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CustomerOrder;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminOversightController extends Controller
{
    public function index(Request $request): View
    {
        $operators = User::query()->where('role', 'operator')->orderBy('name')->get();
        $operatorIds = $operators->pluck('id');

        $operatorLogsQuery = AuditLog::query()
            ->with('user')
            ->whereIn('user_id', $operatorIds)
            ->latest('created_at')
            ->latest('id');

        if ($request->filled('operator_id')) {
            $operatorLogsQuery->where('user_id', $request->integer('operator_id'));
        }

        if ($request->filled('action')) {
            $actionFilter = strtoupper(trim((string) $request->input('action')));
            if ($actionFilter === 'SHIPMENT_UPDATES') {
                $operatorLogsQuery->whereIn('action', ['UPDATED', 'STATUS_TRANSITION', 'STATUS_UPDATED', 'STATUS_CHANGED', 'ETA_RECALCULATION', 'EXCEPTION_TRIGGERED']);
            } else {
                $operatorLogsQuery->where('action', $actionFilter);
            }
        }

        if ($request->filled('search')) {
            $q = trim((string) $request->input('search'));
            $operatorLogsQuery->where(function ($builder) use ($q) {
                $builder->where('action', 'like', '%'.$q.'%')
                    ->orWhere('new_values', 'like', '%'.$q.'%')
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', '%'.$q.'%'));
            });
        }

        $operatorLogs = $operatorLogsQuery->paginate(15, ['*'], 'logs_page')->withQueryString();

        // Build per-operator KPI summary counts
        $allOperatorLogs = AuditLog::query()
            ->whereIn('user_id', $operatorIds)
            ->select('user_id', 'action', 'created_at')
            ->orderByDesc('created_at')
            ->get();

        $operatorSummaries = $operators->map(function (User $op) use ($allOperatorLogs) {
            $opLogs = $allOperatorLogs->where('user_id', $op->id);

            return [
                'operator' => $op,
                'total_actions' => $opLogs->count(),
                'orders_approved' => $opLogs->where('action', 'ORDER_APPROVED')->count(),
                'orders_rejected' => $opLogs->where('action', 'ORDER_REJECTED')->count(),
                'shipments_created' => $opLogs->where('action', 'CREATED')->count(),
                'shipments_updated' => $opLogs->whereIn('action', ['UPDATED', 'STATUS_TRANSITION', 'STATUS_UPDATED', 'STATUS_CHANGED', 'ETA_RECALCULATION', 'EXCEPTION_TRIGGERED'])->count(),
                'timeline_added' => $opLogs->where('action', 'TIMELINE_EVENT_ADDED')->count(),
                'last_action_at' => $opLogs->first()?->created_at,
            ];
        });

        // Resolve linked Shipments & CustomerOrders for readable display
        $shipmentIds = $operatorLogs->getCollection()
            ->where('entity_type', Shipment::class)
            ->pluck('entity_id')
            ->filter()
            ->unique();

        $shipmentsMap = Shipment::withTrashed()
            ->with(['customer', 'destination'])
            ->whereIn('id', $shipmentIds)
            ->get()
            ->keyBy('id');

        $orderIds = $operatorLogs->getCollection()
            ->where('entity_type', CustomerOrder::class)
            ->pluck('entity_id')
            ->filter()
            ->unique();

        $ordersMap = CustomerOrder::query()
            ->with(['customer', 'destination', 'shipment'])
            ->whereIn('id', $orderIds)
            ->get()
            ->keyBy('id');

        $customers = User::query()
            ->where('role', 'customer')
            ->withCount([
                'shipments',
                'shipments as in_transit_count' => fn ($q) => $q->where('status', 'IN_TRANSIT'),
                'shipments as delivered_count' => fn ($q) => $q->where('status', 'DELIVERED'),
            ])
            ->with(['shipments' => fn ($q) => $q->with('items')->latest('updated_at')->limit(3)])
            ->orderByDesc('shipments_count')
            ->get();

        $users = User::query()->orderByRaw("FIELD(role, 'admin', 'operator', 'customer')")->orderBy('name')->get();

        return view('admin.oversight', compact(
            'operatorLogs',
            'operatorSummaries',
            'shipmentsMap',
            'ordersMap',
            'operators',
            'customers',
            'users'
        ));
    }

    public function feed(Request $request): JsonResponse
    {
        $operatorIds = User::query()->where('role', 'operator')->pluck('id');

        $logsQuery = AuditLog::query()
            ->with('user')
            ->whereIn('user_id', $operatorIds)
            ->latest('created_at')
            ->latest('id');

        if ($request->filled('operator_id')) {
            $logsQuery->where('user_id', $request->integer('operator_id'));
        }

        if ($request->filled('action')) {
            $actionFilter = strtoupper(trim((string) $request->input('action')));
            if ($actionFilter === 'SHIPMENT_UPDATES') {
                $logsQuery->whereIn('action', ['UPDATED', 'STATUS_TRANSITION', 'STATUS_UPDATED', 'STATUS_CHANGED', 'ETA_RECALCULATION', 'EXCEPTION_TRIGGERED']);
            } else {
                $logsQuery->where('action', $actionFilter);
            }
        }

        $logs = $logsQuery->limit(15)->get();

        $shipmentsMap = Shipment::withTrashed()
            ->whereIn('id', $logs->where('entity_type', Shipment::class)->pluck('entity_id')->filter()->unique())
            ->get()
            ->keyBy('id');

        $ordersMap = CustomerOrder::with(['customer', 'shipment'])
            ->whereIn('id', $logs->where('entity_type', CustomerOrder::class)->pluck('entity_id')->filter()->unique())
            ->get()
            ->keyBy('id');

        $items = $logs->map(fn (AuditLog $log) => self::formatLogEntry($log, $shipmentsMap, $ordersMap))->values();

        return response()->json([
            'synced_at' => now()->format('H:i:s'),
            'total_operator_logs' => AuditLog::whereIn('user_id', $operatorIds)->count(),
            'approved_count' => AuditLog::whereIn('user_id', $operatorIds)->where('action', 'ORDER_APPROVED')->count(),
            'items' => $items,
        ]);
    }

    public static function formatLogEntry(AuditLog $log, $shipmentsMap, $ordersMap): array
    {
        $newVals = is_array($log->new_values) ? $log->new_values : [];
        $oldVals = is_array($log->old_values) ? $log->old_values : [];

        $actionMeta = match ($log->action) {
            'ORDER_APPROVED' => ['label' => 'Konfirmasi Pesanan', 'icon' => 'check-circle', 'badge' => 'bg-emerald-100 text-emerald-800 border-emerald-200'],
            'ORDER_REJECTED' => ['label' => 'Tolak Pesanan', 'icon' => 'x-circle', 'badge' => 'bg-rose-100 text-rose-800 border-rose-200'],
            'CREATED' => ['label' => 'Buat Pengiriman', 'icon' => 'package', 'badge' => 'bg-cyan-100 text-cyan-800 border-cyan-200'],
            'TIMELINE_EVENT_ADDED' => ['label' => 'Tambah Timeline', 'icon' => 'clock', 'badge' => 'bg-indigo-100 text-indigo-800 border-indigo-200'],
            'STATUS_TRANSITION', 'STATUS_UPDATED', 'STATUS_CHANGED' => ['label' => 'Ubah Status', 'icon' => 'refresh-cw', 'badge' => 'bg-amber-100 text-amber-800 border-amber-200'],
            'ETA_RECALCULATION' => ['label' => 'Update ETA / Delay', 'icon' => 'calendar', 'badge' => 'bg-orange-100 text-orange-800 border-orange-200'],
            'EXCEPTION_TRIGGERED' => ['label' => 'Catat Kendala', 'icon' => 'alert-triangle', 'badge' => 'bg-rose-100 text-rose-800 border-rose-200'],
            default => ['label' => 'Update Data', 'icon' => 'edit', 'badge' => 'bg-slate-100 text-slate-800 border-slate-200'],
        };

        $targetLabel = '#'.$log->entity_id;
        $targetUrl = null;
        $targetSub = '';
        $summary = '';

        if ($log->entity_type === CustomerOrder::class) {
            $order = $ordersMap->get($log->entity_id);
            $orderNum = $order?->order_number ?? ($newVals['order_number'] ?? ('ORD-#'.$log->entity_id));
            $customerName = $order?->customer?->company_name ?? $order?->customer?->name ?? ($newVals['customer'] ?? 'Customer');
            $productName = $order?->product_name ?? ($newVals['product'] ?? 'Produk Mayora');
            $qty = $order?->quantity ?? ($newVals['quantity'] ?? null);
            $shipNum = $order?->shipment?->shipment_number ?? ($newVals['shipment_number'] ?? null);
            $targetLabel = $orderNum;
            $targetSub = $customerName;

            if ($order?->shipment && ! $order->shipment->trashed()) {
                $targetUrl = route('tracking.show', $order->shipment);
            }

            if ($log->action === 'ORDER_APPROVED') {
                $summary = sprintf(
                    'Mengonfirmasi pesanan %s (%s%s) dari %s%s.',
                    $orderNum,
                    $productName,
                    $qty ? ' · '.number_format((int) $qty).' Karton' : '',
                    $customerName,
                    $shipNum ? ' → Aktifkan shipment '.$shipNum : ''
                );
            } else {
                $summary = sprintf(
                    'Menolak pesanan %s (%s) dari %s. Alasan: %s',
                    $orderNum,
                    $productName,
                    $customerName,
                    $newVals['review_notes'] ?? ($order?->review_notes ?? '—')
                );
            }
        } elseif ($log->entity_type === Shipment::class) {
            $shipment = $shipmentsMap->get($log->entity_id);
            $shipNum = $shipment?->shipment_number ?? ($newVals['shipment_number'] ?? ('SHP-#'.$log->entity_id));
            $targetLabel = $shipNum;
            $targetSub = $shipment?->customer?->company_name ?? $shipment?->customer?->name ?? '';
            if ($shipment && ! $shipment->trashed()) {
                $targetUrl = route('tracking.show', $shipment);
            }

            if ($log->action === 'TIMELINE_EVENT_ADDED') {
                $summary = sprintf(
                    'Menambahkan langkah [%s] di %s: %s',
                    $newVals['event_type'] ?? 'PROGRESS',
                    $newVals['location'] ?? 'Hub',
                    $newVals['description'] ?? '—'
                );
            } elseif ($log->action === 'CREATED') {
                $summary = sprintf(
                    'Membuat pengiriman %s (Status: %s%s).',
                    $shipNum,
                    $newVals['status'] ?? 'BOOKED',
                    ! empty($newVals['destination']) ? ', Tujuan: '.$newVals['destination'] : ''
                );
            } elseif (in_array($log->action, ['STATUS_TRANSITION', 'STATUS_UPDATED', 'STATUS_CHANGED'], true)) {
                $from = $oldVals['status'] ?? '—';
                $to = $newVals['status'] ?? '—';
                $summary = "Mengubah status {$shipNum} dari {$from} → {$to}" . (! empty($newVals['note']) ? ' ('.$newVals['note'].')' : '.');
            } elseif ($log->action === 'ETA_RECALCULATION') {
                $summary = sprintf(
                    'Memperbarui ETA/Delay %s (%s, +%s jam): %s',
                    $shipNum,
                    $newVals['delay_status'] ?? 'DELAY',
                    $newVals['delay_duration_hours'] ?? 0,
                    $newVals['delay_reason'] ?? '—'
                );
            } elseif ($log->action === 'EXCEPTION_TRIGGERED') {
                $summary = sprintf(
                    'Mencatat kendala %s pada %s (+%s jam).',
                    $newVals['exception'] ?? 'EXCEPTION',
                    $shipNum,
                    $newVals['delay_duration_hours'] ?? 0
                );
            } else {
                $summary = sprintf(
                    'Memperbarui pengiriman %s (Status: %s, Delay: %s)%s',
                    $shipNum,
                    $newVals['status'] ?? '—',
                    $newVals['delay_status'] ?? 'ON_TIME',
                    ! empty($newVals['note']) ? ' — '.$newVals['note'] : ''
                );
            }
        }

        return [
            'id' => $log->id,
            'created_at' => $log->created_at?->format('d M Y H:i') ?? '—',
            'relative_time' => $log->created_at?->diffForHumans() ?? '',
            'operator_name' => $log->user?->name ?? 'Operator',
            'operator_email' => $log->user?->email ?? '',
            'action' => $log->action,
            'action_label' => $actionMeta['label'],
            'action_icon' => $actionMeta['icon'],
            'action_badge' => $actionMeta['badge'],
            'target_label' => $targetLabel,
            'target_sub' => $targetSub,
            'target_url' => $targetUrl,
            'summary' => $summary !== '' ? $summary : json_encode($newVals),
            'notes' => $newVals['review_notes'] ?? ($newVals['note'] ?? null),
        ];
    }

    public function toggleUserStatus(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', __('messages.rbac.cannot_deactivate_self'));
        }

        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('status', __('messages.rbac.user_status_updated', ['name' => $user->name]));
    }
}
