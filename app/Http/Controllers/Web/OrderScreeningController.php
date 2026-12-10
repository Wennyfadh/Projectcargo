<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\CustomerOrder;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentItem;
use App\Services\ShipmentService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class OrderScreeningController extends Controller
{
    use AuthorizesRequests;

    public function __construct(protected ShipmentService $shipmentService)
    {
    }

    public function index(Request $request): View
    {
        $pendingOrders = CustomerOrder::query()
            ->where('status', CustomerOrder::STATUS_PENDING_REVIEW)
            ->with(['customer', 'destination'])
            ->latest('created_at')
            ->get();

        $screenedOrders = CustomerOrder::query()
            ->whereIn('status', [CustomerOrder::STATUS_APPROVED, CustomerOrder::STATUS_REJECTED])
            ->with(['customer', 'destination', 'reviewer', 'shipment'])
            ->latest('reviewed_at')
            ->paginate(10);

        $carriers = Carrier::query()->whereNotIn('scac', ['SQCARGO', 'KLCARGO'])->orderBy('name')->get();
        $originHubs = Location::query()
            ->where('country_code', 'ID')
            ->where('facility_type', '!=', 'AIRPORT')
            ->orderBy('name')
            ->get();

        return view('orders.screening', compact('pendingOrders', 'screenedOrders', 'carriers', 'originHubs'));
    }

    public function approve(Request $request, CustomerOrder $order): RedirectResponse
    {
        $this->authorize('screen', $order);

        if (! $order->isPendingReview()) {
            return back()->with('error', __('messages.screening_page.already_screened'));
        }

        $validated = $request->validate([
            'origin_location_id' => ['required', 'exists:locations,id'],
            'carrier_id' => ['required', 'exists:carriers,id'],
            'transport_mode' => ['required', 'in:SEA,ROAD'],
            'vessel_name' => ['nullable', 'string', 'max:120'],
            'expected_arrival_at' => ['nullable', 'date'],
            'review_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $actor = $request->user();
        $nextSeq = (Shipment::withTrashed()->max('id') ?? 0) + 1;
        $shipmentNumber = sprintf('CT-MYR-%s-%03d', now()->format('Y'), $nextId = $nextSeq);

        $shipment = DB::transaction(function () use ($order, $validated, $actor, $shipmentNumber, $request) {
            $shipment = $this->shipmentService->create([
                'shipment_number' => $shipmentNumber,
                'booking_reference' => 'BK-MYR-'.strtoupper(Str::random(6)),
                'bill_of_lading_number' => 'BLMYR'.now()->format('ymd').random_int(100, 999),
                'container_number' => 'MYRU'.random_int(1000000, 9999999),
                'customer_id' => $order->customer_id,
                'carrier_id' => $validated['carrier_id'],
                'origin_location_id' => $validated['origin_location_id'],
                'destination_location_id' => $order->destination_location_id,
                'current_location_id' => $validated['origin_location_id'],
                'transport_mode' => $validated['transport_mode'],
                'vessel_name' => $validated['vessel_name'] ?? match ($validated['transport_mode']) {
                    'AIR' => 'CARGO FLIGHT MYR-'.random_int(100, 999),
                    'ROAD' => 'MAYORA TRONTON B-'.random_int(1000, 9999).'-MYR',
                    default => 'MV MAYORA NUSANTARA',
                },
                'status' => 'BOOKED',
                'delay_status' => 'ON_TIME',
                'expected_departure_at' => now(),
                'expected_arrival_at' => $validated['expected_arrival_at'] ?? now()->addDays(10),
                'estimated_arrival_at' => $validated['expected_arrival_at'] ?? now()->addDays(10),
                'special_instructions' => $order->customer_notes,
            ], $actor);

            ShipmentItem::create([
                'shipment_id' => $shipment->id,
                'sku' => $order->product_sku,
                'product_name' => $order->product_name,
                'hs_code' => '1905.31.00',
                'package_type' => 'MASTER_CARTON',
                'quantity' => $order->quantity,
                'units_per_package' => 24,
                'net_weight_kg' => round($order->gross_weight_kg * 0.88, 2),
                'gross_weight_kg' => $order->gross_weight_kg,
                'volume_cbm' => round($order->quantity * 0.025, 4),
                'packaging_description' => 'PT Mayora Indah Tbk Export Master Carton Packaging',
            ]);

            $order->update([
                'status' => CustomerOrder::STATUS_APPROVED,
                'reviewed_by' => $actor->id,
                'reviewed_at' => now(),
                'review_notes' => $validated['review_notes'] ?: __('messages.screening_page.default_approve_note', ['shipment' => $shipmentNumber]),
                'shipment_id' => $shipment->id,
            ]);

            $order->loadMissing(['customer', 'destination']);

            AuditLog::create([
                'user_id' => $actor->id,
                'entity_type' => CustomerOrder::class,
                'entity_id' => $order->id,
                'action' => 'ORDER_APPROVED',
                'old_values' => ['status' => CustomerOrder::STATUS_PENDING_REVIEW],
                'new_values' => [
                    'order_number' => $order->order_number,
                    'customer' => $order->customer?->company_name ?? $order->customer?->name,
                    'product' => $order->product_name,
                    'quantity' => $order->quantity,
                    'transport_mode' => $validated['transport_mode'],
                    'destination' => $order->destination?->name,
                    'status' => CustomerOrder::STATUS_APPROVED,
                    'shipment_id' => $shipment->id,
                    'shipment_number' => $shipment->shipment_number,
                    'review_notes' => $order->review_notes,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);

            return $shipment;
        });

        return back()->with('status', __('messages.screening_page.approved_flash', [
            'order' => $order->order_number,
            'shipment' => $shipment->shipment_number,
        ]));
    }

    public function reject(Request $request, CustomerOrder $order): RedirectResponse
    {
        $this->authorize('screen', $order);

        if (! $order->isPendingReview()) {
            return back()->with('error', __('messages.screening_page.already_screened'));
        }

        $validated = $request->validate([
            'review_notes' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $actor = $request->user();
        $wasPaid = $order->payment_status === CustomerOrder::PAYMENT_STATUS_PAID;
        $newPaymentStatus = $wasPaid
            ? CustomerOrder::PAYMENT_STATUS_REFUNDED
            : CustomerOrder::PAYMENT_STATUS_CANCELLED;
        $refundRef = $wasPaid
            ? sprintf('RFN-MYR-%s-%05d', now()->format('Ymd'), $order->id)
            : null;

        $order->update([
            'status' => CustomerOrder::STATUS_REJECTED,
            'payment_status' => $newPaymentStatus,
            'refunded_at' => $wasPaid ? now() : null,
            'refund_reference' => $refundRef,
            'reviewed_by' => $actor->id,
            'reviewed_at' => now(),
            'review_notes' => $validated['review_notes'],
        ]);

        $order->loadMissing(['customer', 'destination']);

        AuditLog::create([
            'user_id' => $actor->id,
            'entity_type' => CustomerOrder::class,
            'entity_id' => $order->id,
            'action' => $wasPaid ? 'ORDER_REJECTED_AND_REFUNDED' : 'ORDER_REJECTED',
            'old_values' => [
                'status' => CustomerOrder::STATUS_PENDING_REVIEW,
                'payment_status' => $wasPaid ? CustomerOrder::PAYMENT_STATUS_PAID : CustomerOrder::PAYMENT_STATUS_UNPAID,
            ],
            'new_values' => [
                'order_number' => $order->order_number,
                'customer' => $order->customer?->company_name ?? $order->customer?->name,
                'product' => $order->product_name,
                'quantity' => $order->quantity,
                'status' => CustomerOrder::STATUS_REJECTED,
                'payment_status' => $newPaymentStatus,
                'refund_reference' => $refundRef,
                'review_notes' => $validated['review_notes'],
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);

        $flash = __('messages.screening_page.rejected_flash', ['order' => $order->order_number]);
        if ($wasPaid) {
            $flash .= ' Dana Rp ' . number_format((float) $order->total_amount_idr, 0, ',', '.') . ' otomatis di-refund (' . $refundRef . ').';
        }

        return back()->with('status', $flash);
    }
}
