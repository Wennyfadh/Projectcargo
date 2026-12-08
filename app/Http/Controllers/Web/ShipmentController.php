<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentItem;
use App\Models\User;
use App\Services\ShipmentService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ShipmentController extends Controller
{
    use AuthorizesRequests;

    public function __construct(protected ShipmentService $shipmentService)
    {
    }

    public function create(): View
    {
        $this->authorize('create', Shipment::class);

        $customers = User::query()->where('role', 'customer')->where('is_active', true)->orderBy('company_name')->get();
        $carriers = Carrier::query()->whereNotIn('scac', ['SQCARGO', 'KLCARGO'])->orderBy('name')->get();
        $locations = Location::query()->where('facility_type', '!=', 'AIRPORT')->orderBy('country_code')->orderBy('name')->get();

        $productPresets = [
            ['sku' => 'KPK-100-POUCH', 'name' => 'Kopiko Real Coffee Candy 100g Pouch'],
            ['sku' => 'BNG-20-BOX', 'name' => 'Beng-Beng 4-in-1 Chocolate Wafer 20g'],
            ['sku' => 'AST-330-TIN', 'name' => 'Astor Chocolate Wafer Stick 330g Tin'],
            ['sku' => 'TRB-CAP-20S', 'name' => 'Torabika Cappuccino Instant Coffee'],
            ['sku' => 'DNS-454-TIN', 'name' => 'Danisa Traditional Butter Cookies 454g Tin'],
        ];

        return view('shipments.create', compact('customers', 'carriers', 'locations', 'productPresets'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Shipment::class);

        $validated = $request->validate([
            'customer_id' => ['required', 'exists:users,id'],
            'carrier_id' => ['required', 'exists:carriers,id'],
            'origin_location_id' => ['required', 'exists:locations,id'],
            'destination_location_id' => ['required', 'exists:locations,id', 'different:origin_location_id'],
            'transport_mode' => ['required', 'in:SEA,ROAD'],
            'vessel_name' => ['nullable', 'string', 'max:120'],
            'container_number' => ['nullable', 'string', 'max:40'],
            'expected_departure_at' => ['nullable', 'date'],
            'expected_arrival_at' => ['nullable', 'date'],
            'product_sku' => ['required', 'string', 'max:60'],
            'product_name' => ['required', 'string', 'max:200'],
            'quantity' => ['required', 'integer', 'min:1'],
            'gross_weight_kg' => ['required', 'numeric', 'min:1'],
            'special_instructions' => ['nullable', 'string', 'max:500'],
        ]);

        $actor = $request->user();
        $nextSeq = (Shipment::withTrashed()->max('id') ?? 0) + 1;
        $shipmentNumber = sprintf('CT-MYR-%s-%03d', now()->format('Y'), $nextSeq);

        $shipment = DB::transaction(function () use ($validated, $actor, $shipmentNumber) {
            $shipment = $this->shipmentService->create([
                'shipment_number' => $shipmentNumber,
                'booking_reference' => 'BK-MYR-'.strtoupper(Str::random(6)),
                'bill_of_lading_number' => 'BLMYR'.now()->format('ymd').random_int(100, 999),
                'container_number' => $validated['container_number'] ?: ('MYRU'.random_int(1000000, 9999999)),
                'customer_id' => $validated['customer_id'],
                'carrier_id' => $validated['carrier_id'],
                'origin_location_id' => $validated['origin_location_id'],
                'destination_location_id' => $validated['destination_location_id'],
                'current_location_id' => $validated['origin_location_id'],
                'transport_mode' => $validated['transport_mode'],
                'vessel_name' => $validated['vessel_name'] ?: match ($validated['transport_mode']) {
                    'AIR' => 'CARGO FLIGHT MYR-'.random_int(100, 999),
                    'ROAD' => 'MAYORA TRONTON B-'.random_int(1000, 9999).'-MYR',
                    default => 'MV MAYORA NUSANTARA',
                },
                'status' => 'BOOKED',
                'delay_status' => 'ON_TIME',
                'expected_departure_at' => $validated['expected_departure_at'] ?? now(),
                'expected_arrival_at' => $validated['expected_arrival_at'] ?? now()->addDays(10),
                'estimated_arrival_at' => $validated['expected_arrival_at'] ?? now()->addDays(10),
                'special_instructions' => $validated['special_instructions'] ?? null,
            ], $actor);

            ShipmentItem::create([
                'shipment_id' => $shipment->id,
                'sku' => $validated['product_sku'],
                'product_name' => $validated['product_name'],
                'hs_code' => '1905.31.00',
                'package_type' => 'MASTER_CARTON',
                'quantity' => $validated['quantity'],
                'units_per_package' => 24,
                'net_weight_kg' => round((float) $validated['gross_weight_kg'] * 0.88, 2),
                'gross_weight_kg' => (float) $validated['gross_weight_kg'],
                'volume_cbm' => round((float) $validated['quantity'] * 0.025, 4),
                'packaging_description' => 'PT Mayora Indah Tbk Export Master Carton Packaging',
            ]);

            return $shipment;
        });

        return redirect()
            ->route('tracking.show', $shipment)
            ->with('status', __('messages.rbac.shipment_created', ['number' => $shipment->shipment_number]));
    }

    public function edit(Shipment $shipment): View
    {
        $this->authorize('update', $shipment);

        $shipment->load(['customer', 'carrier', 'origin', 'destination', 'currentLocation', 'items']);
        $locations = Location::query()->orderBy('country_code')->orderBy('name')->get();

        $allowedTransitions = ShipmentService::VALID_STATUS_FLOW[$shipment->status] ?? [];
        $statusOptions = array_values(array_unique(array_merge([$shipment->status], $allowedTransitions)));

        return view('shipments.edit', compact('shipment', 'locations', 'statusOptions'));
    }

    public function update(Request $request, Shipment $shipment): RedirectResponse
    {
        $this->authorize('update', $shipment);

        $validated = $request->validate([
            'status' => ['required', 'in:CREATED,BOOKED,PICKED_UP,IN_TRANSIT,DELIVERED,CANCELLED'],
            'current_location_id' => ['nullable', 'exists:locations,id'],
            'delay_status' => ['required', 'in:ON_TIME,LOW_DELAY,MEDIUM_DELAY,HIGH_DELAY'],
            'vessel_name' => ['nullable', 'string', 'max:120'],
            'estimated_arrival_at' => ['nullable', 'date'],
            'tracking_note' => ['nullable', 'string', 'max:400'],
        ]);

        $actor = $request->user();
        $oldSnapshot = [
            'status' => $shipment->status,
            'current_location_id' => $shipment->current_location_id,
            'delay_status' => $shipment->delay_status,
        ];

        if ($validated['current_location_id'] ?? null) {
            $shipment->current_location_id = $validated['current_location_id'];
        }
        $shipment->delay_status = $validated['delay_status'];
        if (! empty($validated['vessel_name'])) {
            $shipment->vessel_name = $validated['vessel_name'];
        }
        if (! empty($validated['estimated_arrival_at'])) {
            $shipment->estimated_arrival_at = $validated['estimated_arrival_at'];
        }
        $shipment->save();

        if ($validated['status'] !== $shipment->status) {
            $shipment = $this->shipmentService->transitionStatus($shipment, $validated['status'], $actor, [
                'description' => $validated['tracking_note'] ?: __('messages.rbac.status_updated_note'),
            ]);
        } else {
            AuditLog::create([
                'user_id' => $actor->id,
                'entity_type' => Shipment::class,
                'entity_id' => $shipment->id,
                'action' => 'UPDATED',
                'old_values' => $oldSnapshot,
                'new_values' => [
                    'status' => $shipment->status,
                    'current_location_id' => $shipment->current_location_id,
                    'delay_status' => $shipment->delay_status,
                    'note' => $validated['tracking_note'] ?? null,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);

            if (! empty($validated['tracking_note'])) {
                $this->shipmentService->createTrackingEvent($shipment, $actor, [
                    'event_type' => 'PROGRESS_UPDATE',
                    'status' => $shipment->status,
                    'event_time' => now(),
                    'location_id' => $shipment->current_location_id,
                    'location_name' => $shipment->currentLocation?->name,
                    'description' => $validated['tracking_note'],
                    'is_exception' => false,
                ]);
            }
        }

        return redirect()
            ->route('shipments.index')
            ->with('status', __('messages.rbac.shipment_updated', ['number' => $shipment->shipment_number]));
    }

    public function destroy(Request $request, Shipment $shipment): RedirectResponse
    {
        $this->authorize('delete', $shipment);

        $number = $shipment->shipment_number;
        $this->shipmentService->softDelete($shipment, $request->user());

        return redirect()
            ->route('shipments.index')
            ->with('status', __('messages.rbac.shipment_deleted', ['number' => $number]));
    }
}
