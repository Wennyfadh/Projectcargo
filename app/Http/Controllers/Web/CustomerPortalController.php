<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CustomerOrder;
use App\Models\Location;
use App\Models\Shipment;
use App\Services\OrderPricingService;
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

        $productPresets = OrderPricingService::productCatalog();

        return view('customer.orders.create', compact('destinations', 'productPresets'));
    }

    public function ordersStore(Request $request, OrderPricingService $pricingService): RedirectResponse
    {
        $validated = $request->validate([
            'destination_location_id' => ['required', 'exists:locations,id'],
            'product_sku' => ['required', 'string', 'max:60'],
            'product_name' => ['required', 'string', 'max:200'],
            'quantity' => ['required', 'integer', 'min:10'],
            'gross_weight_kg' => ['required', 'numeric', 'min:10'],
            'preferred_transport_mode' => ['required', 'in:SEA,ROAD'],
            'payment_method' => ['required', 'in:QRIS,VIRTUAL_ACCOUNT'],
            'payment_channel' => ['nullable', 'in:BCA,MANDIRI,BNI,BRI'],
            'customer_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $user = $request->user();
        $destination = Location::find($validated['destination_location_id']);
        $nextId = (CustomerOrder::max('id') ?? 0) + 1;
        $orderNumber = sprintf('ORD-MYR-%s-%03d', now()->format('Y'), $nextId);

        $pricing = $pricingService->calculate(
            $validated['product_sku'],
            (int) $validated['quantity'],
            (float) $validated['gross_weight_kg'],
            $validated['preferred_transport_mode'],
            $destination
        );

        $paymentMethod = $validated['payment_method'];
        $paymentChannel = $paymentMethod === CustomerOrder::PAYMENT_VA
            ? ($validated['payment_channel'] ?? 'BCA')
            : 'QRIS_DYNAMIC';
        $paymentCode = $pricingService->generatePaymentCode($paymentMethod, $paymentChannel, $nextId);

        $order = CustomerOrder::create([
            'order_number' => $orderNumber,
            'customer_id' => $user->id,
            'destination_location_id' => $validated['destination_location_id'],
            'product_sku' => $validated['product_sku'],
            'product_name' => $validated['product_name'],
            'quantity' => $validated['quantity'],
            'gross_weight_kg' => $validated['gross_weight_kg'],
            'preferred_transport_mode' => $validated['preferred_transport_mode'],
            'unit_price_idr' => $pricing['unit_price_idr'],
            'items_subtotal_idr' => $pricing['items_subtotal_idr'],
            'shipping_cost_idr' => $pricing['shipping_cost_idr'],
            'shipping_distance_km' => $pricing['shipping_distance_km'],
            'total_amount_idr' => $pricing['total_amount_idr'],
            'payment_method' => $paymentMethod,
            'payment_channel' => $paymentChannel,
            'payment_code' => $paymentCode,
            'payment_status' => CustomerOrder::PAYMENT_STATUS_UNPAID,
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
                'total_amount_idr' => $order->total_amount_idr,
                'payment_method' => $order->payment_method,
                'status' => $order->status,
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);

        return redirect()
            ->route('customer.orders.nota', $order)
            ->with('status', __('messages.orders_page.order_submitted', ['number' => $order->order_number]));
    }

    public function orderNota(Request $request, CustomerOrder $order, OrderPricingService $pricingService): View
    {
        if ($order->customer_id !== $request->user()->id) {
            abort(403);
        }

        $order->load(['customer', 'destination', 'reviewer', 'shipment.carrier']);

        // Backfill pricing for legacy orders created before pricing columns existed
        if ($order->total_amount_idr <= 0) {
            $pricing = $pricingService->calculate(
                $order->product_sku,
                $order->quantity,
                $order->gross_weight_kg,
                $order->preferred_transport_mode ?? 'SEA',
                $order->destination
            );
            $order->update([
                'unit_price_idr' => $pricing['unit_price_idr'],
                'items_subtotal_idr' => $pricing['items_subtotal_idr'],
                'shipping_cost_idr' => $pricing['shipping_cost_idr'],
                'shipping_distance_km' => $pricing['shipping_distance_km'],
                'total_amount_idr' => $pricing['total_amount_idr'],
                'payment_method' => $order->payment_method ?: CustomerOrder::PAYMENT_QRIS,
                'payment_channel' => $order->payment_channel ?: 'QRIS_DYNAMIC',
                'payment_code' => $order->payment_code ?: $pricingService->generatePaymentCode(
                    $order->payment_method ?: CustomerOrder::PAYMENT_QRIS,
                    $order->payment_channel,
                    $order->id
                ),
            ]);
            $order->refresh();
        }

        $baseHandling = $order->preferred_transport_mode === 'ROAD' ? 850000.0 : 1750000.0;
        $shippingVariable = max(0.0, (float) $order->shipping_cost_idr - $baseHandling);

        return view('customer.orders.nota', compact('order', 'baseHandling', 'shippingVariable'));
    }

    public function orderPay(Request $request, CustomerOrder $order): RedirectResponse
    {
        if ($order->customer_id !== $request->user()->id) {
            abort(403);
        }

        if ($order->status === CustomerOrder::STATUS_REJECTED || in_array($order->payment_status, [CustomerOrder::PAYMENT_STATUS_CANCELLED, CustomerOrder::PAYMENT_STATUS_REFUNDED], true)) {
            return redirect()
                ->route('customer.orders.nota', $order)
                ->with('error', __('messages.orders_page.cancelled_notice'));
        }

        if ($order->payment_status !== CustomerOrder::PAYMENT_STATUS_PAID) {
            $order->update([
                'payment_status' => CustomerOrder::PAYMENT_STATUS_PAID,
                'paid_at' => now(),
            ]);

            AuditLog::create([
                'user_id' => $request->user()->id,
                'entity_type' => CustomerOrder::class,
                'entity_id' => $order->id,
                'action' => 'ORDER_PAYMENT_CONFIRMED',
                'old_values' => ['payment_status' => CustomerOrder::PAYMENT_STATUS_UNPAID],
                'new_values' => [
                    'payment_status' => CustomerOrder::PAYMENT_STATUS_PAID,
                    'payment_method' => $order->payment_method,
                    'payment_channel' => $order->payment_channel,
                    'total_amount_idr' => $order->total_amount_idr,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);
        }

        return redirect()
            ->route('customer.orders.nota', $order)
            ->with('status', 'Pembayaran untuk pesanan '.$order->order_number.' berhasil dikonfirmasi (LUNAS).');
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
