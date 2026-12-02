<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminOversightController extends Controller
{
    public function index(Request $request): View
    {
        $operatorIds = User::query()->where('role', 'operator')->pluck('id');

        $operatorLogsQuery = AuditLog::query()
            ->with('user')
            ->whereIn('user_id', $operatorIds)
            ->latest('created_at');

        if ($request->filled('operator_id')) {
            $operatorLogsQuery->where('user_id', $request->integer('operator_id'));
        }

        $operatorLogs = $operatorLogsQuery->paginate(12, ['*'], 'logs_page')->withQueryString();

        // Map shipment IDs in logs to shipment numbers for quick linking
        $shipmentIds = $operatorLogs->getCollection()
            ->where('entity_type', Shipment::class)
            ->pluck('entity_id')
            ->filter()
            ->unique();

        $shipmentsMap = Shipment::withTrashed()
            ->whereIn('id', $shipmentIds)
            ->get()
            ->keyBy('id');

        $operators = User::query()->where('role', 'operator')->orderBy('name')->get();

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

        return view('admin.oversight', compact('operatorLogs', 'shipmentsMap', 'operators', 'customers', 'users'));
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
