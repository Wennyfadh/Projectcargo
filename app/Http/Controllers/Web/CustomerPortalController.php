<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CustomerOrder;
use App\Models\Location;
use App\Models\Shipment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerPortalController extends Controller
{
    public function portal(Request $request): View
    {
        $user = $request->user();

        $ordersQuery = CustomerOrder::query()->where('customer_id', $user->id);
        $shipmentsQuery = Shipment::query()->visibleTo($user);

        $stats = [
            'pending_orders' => (clone $ordersQuery)->where('status', CustomerOrder::STATUS_PENDING_REVIEW)->count(),
            'approved_orders' => (clone $ordersQuery)->where('status', CustomerOrder::STATUS_APPROVED)->count(),
            'rejected_orders' => (clone $ordersQuery)->where('status', CustomerOrder::STATUS_REJECTED)->count(),
            'active_shipments' => (clone $shipmentsQuery)->whereNotIn('status', ['DELIVERED', 'CANCELLED'])->count(),
            'delivered_shipments' => (clone $shipmentsQuery)->where('status', 'DELIVERED')->count(),
        ];

        $recentOrders = (clone $ordersQuery)
            ->with(['destination', 'shipment', 'reviewer'])
            ->latest('created_at')
            ->limit(5)
            ->get();

        $activeShipments = (clone $shipmentsQuery)
            ->with(['carrier', 'origin', 'destination', 'currentLocation', 'items'])
            ->latest('updated_at')
            ->get();

        $routePoints = $this->formatRoutePoints($activeShipments);

        return view('customer.portal', compact('stats', 'recentOrders', 'activeShipments', 'routePoints'));
    }

    public function mapData(Request $request): JsonResponse
    {
        $user = $request->user();
        $activeShipments = Shipment::query()
            ->visibleTo($user)
            ->with(['carrier', 'origin', 'destination', 'currentLocation', 'items'])
            ->latest('updated_at')
            ->get();

        return response()->json([
            'synced_at' => now()->format('H:i:s'),
            'route_points' => $this->formatRoutePoints($activeShipments),
        ]);
    }

    protected function formatRoutePoints($shipments)
    {
        return $shipments->map(function (Shipment $shipment) {
            $destLabel = $shipment->destination?->name ?? $shipment->destination?->city ?? 'Destination Port';
            if ($shipment->destination?->country_code) {
                $destLabel .= ', '.$shipment->destination->country_code;
            }

            $mode = $shipment->transport_mode ?? 'SEA';
            $isDelivered = ($shipment->status === 'DELIVERED');
            $isInTransit = ($shipment->status === 'IN_TRANSIT');
            $isPending = in_array($shipment->status, ['CREATED', 'BOOKED', 'PICKED_UP', 'AT_ORIGIN_PORT']);

            if ($isDelivered) {
                $progressPercent = 100;
            } elseif ($shipment->status === 'OUT_FOR_DELIVERY') {
                $progressPercent = 95;
            } elseif ($isInTransit) {
                $dep = $shipment->actual_departure_at ?? $shipment->expected_departure_at;
                $arr = $shipment->estimated_arrival_at ?? $shipment->expected_arrival_at;
                if ($dep && $arr && $arr->gt($dep) && now()->between($dep, $arr)) {
                    $totalSec = max(1, $dep->diffInSeconds($arr));
                    $elapsedSec = $dep->diffInSeconds(now());
                    $progressPercent = min(92, max(18, (int) round(($elapsedSec / $totalSec) * 100)));
                } else {
                    $progressPercent = 28 + (($shipment->id * 23) % 58);
                }
            } elseif (in_array($shipment->status, ['PICKED_UP', 'AT_ORIGIN_PORT'])) {
                $progressPercent = 10;
            } else {
                $progressPercent = 0;
            }

            $firstItem = $shipment->items->first();
            $productSummary = $firstItem
                ? $firstItem->product_name.' ('.number_format($firstItem->quantity).' Karton)'
                : 'PT Mayora Indah Tbk Cargo';

            return [
                'id' => $shipment->id,
                'shipment_number' => $shipment->shipment_number,
                'transport_mode' => $mode,
                'transport_mode_icon' => $shipment->transport_mode_icon,
                'status' => $shipment->status,
                'status_label' => __('messages.statuses.'.$shipment->status) ?? $shipment->status,
                'delay_status' => $shipment->delay_status,
                'progress_percent' => $progressPercent,
                'is_delivered' => $isDelivered,
                'is_pending' => $isPending,
                'vehicle_name' => $shipment->vehicle_identifier ?? $shipment->vessel_name ?? 'Fleet Vehicle',
                'carrier' => $shipment->carrier?->name ?? 'Carrier',
                'product_summary' => $productSummary,
                'origin_city' => $shipment->origin?->city ?? 'Jakarta',
                'origin_latitude' => (float) ($shipment->origin?->latitude ?? -6.1018),
                'origin_longitude' => (float) ($shipment->origin?->longitude ?? 106.8837),
                'destination_label' => $destLabel,
                'destination_latitude' => (float) $shipment->destination?->latitude,
                'destination_longitude' => (float) $shipment->destination?->longitude,
                'eta' => $shipment->estimated_arrival_at?->format('M d, Y') ?? $shipment->expected_arrival_at?->format('M d, Y') ?? '—',
                'timeline_url' => route('timeline.show', $shipment),
                'tracking_url' => route('tracking.show', $shipment),
            ];
        })->filter(fn ($p) => ! empty($p['destination_latitude']) && ! empty($p['destination_longitude']))->values();
    }

    public function ordersIndex(Request $request): View
    {
        $orders = CustomerOrder::query()
            ->where('customer_id', $request->user()->id)
            ->with(['destination', 'reviewer', 'shipment.carrier'])
            ->latest('created_at')
            ->paginate(10);

        return view('customer.orders.index', compact('orders'));
    }

    public function ordersCreate(): View
    {
        $destinations = Location::query()
            ->where('unlocode', 'not like', 'IDTPP%')
            ->where('facility_type', '!=', 'AIRPORT')
            ->orderBy('country_code')
            ->orderBy('name')
            ->get();

        $productPresets = [
            ['sku' => 'KPK-100-POUCH', 'name' => 'Kopiko Real Coffee Candy 100g Pouch'],
            ['sku' => 'BNG-20-BOX', 'name' => 'Beng-Beng 4-in-1 Chocolate Wafer 20g'],
            ['sku' => 'AST-330-TIN', 'name' => 'Astor Chocolate Wafer Stick 330g Tin'],
            ['sku' => 'TRB-CAP-20S', 'name' => 'Torabika Cappuccino Instant Coffee'],
            ['sku' => 'DNS-454-TIN', 'name' => 'Danisa Traditional Butter Cookies 454g Tin'],
        ];

        return view('customer.orders.create', compact('destinations', 'productPresets'));
    }

    public function ordersStore(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'destination_location_id' => ['required', 'exists:locations,id'],
            'product_sku' => ['required', 'string', 'max:60'],
            'product_name' => ['required', 'string', 'max:200'],
            'quantity' => ['required', 'integer', 'min:10'],
            'gross_weight_kg' => ['required', 'numeric', 'min:10'],
            'preferred_transport_mode' => ['required', 'in:SEA,ROAD'],
            'customer_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $user = $request->user();
        $nextId = (CustomerOrder::max('id') ?? 0) + 1;
        $orderNumber = sprintf('ORD-MYR-%s-%03d', now()->format('Y'), $nextId);

        $order = CustomerOrder::create([
            'order_number' => $orderNumber,
            'customer_id' => $user->id,
            'destination_location_id' => $validated['destination_location_id'],
            'product_sku' => $validated['product_sku'],
            'product_name' => $validated['product_name'],
            'quantity' => $validated['quantity'],
            'gross_weight_kg' => $validated['gross_weight_kg'],
            'preferred_transport_mode' => $validated['preferred_transport_mode'],
            'customer_notes' => $validated['customer_notes'] ?? null,
            'status' => CustomerOrder::STATUS_PENDING_REVIEW,
        ]);

        AuditLog::create([
            'user_id' => $user->id,
            'entity_type' => CustomerOrder::class,
            'entity_id' => $order->id,
            'action' => 'ORDER_SUBMITTED',
            'old_values' => null,
            'new_values' => [
                'order_number' => $order->order_number,
                'product' => $order->product_name,
                'quantity' => $order->quantity,
                'status' => $order->status,
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);

        return redirect()
            ->route('customer.orders.index')
            ->with('status', __('messages.orders_page.order_submitted', ['number' => $order->order_number]));
    }

    public function profile(Request $request): View
    {
        $user = $request->user();

        return view('customer.profile', compact('user'));
    }

    public function profileUpdate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'company_name' => ['required', 'string', 'max:180'],
            'job_title' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
        ]);

        $request->user()->update($validated);

        return back()->with('status', __('messages.orders_page.profile_updated'));
    }
}
