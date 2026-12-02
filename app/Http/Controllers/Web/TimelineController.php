<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Services\ShipmentService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TimelineController extends Controller
{
    use AuthorizesRequests;

    public function __construct(protected ShipmentService $shipmentService)
    {
    }

    public function index(Request $request, ?Shipment $shipment = null): View
    {
        $user = $request->user();

        $shipments = Shipment::query()
            ->visibleTo($user)
            ->with(['customer', 'carrier', 'origin', 'destination', 'items'])
            ->latest('updated_at')
            ->get();

        $selectedShipment = $shipment;
        if ($selectedShipment) {
            $this->authorize('view', $selectedShipment);
        } else {
            $selectedShipment = $shipments->first();
        }

        if ($selectedShipment) {
            $selectedShipment->load([
                'customer',
                'carrier',
                'origin',
                'destination',
                'currentLocation',
                'items',
                'trackingEvents' => fn ($q) => $q->with(['location', 'creator'])->orderByDesc('event_time')->orderByDesc('id'),
            ]);
        }

        $locations = $user->isAdmin() || $user->isOperator()
            ? Location::query()->orderBy('country_code')->orderBy('name')->get()
            : collect();

        return view('timeline.index', compact('shipments', 'selectedShipment', 'locations'));
    }

    public function events(Request $request, Shipment $shipment): JsonResponse
    {
        $this->authorize('view', $shipment);

        $shipment->load([
            'currentLocation',
            'trackingEvents' => fn ($q) => $q->with(['location', 'creator'])->orderByDesc('event_time')->orderByDesc('id'),
        ]);

        return response()->json([
            'shipment_id' => $shipment->id,
            'shipment_number' => $shipment->shipment_number,
            'status' => $shipment->status,
            'status_label' => __('messages.statuses.' . $shipment->status) ?? $shipment->status,
            'current_location' => $shipment->currentLocation?->name,
            'current_latitude' => (float) ($shipment->currentLocation?->latitude ?? $shipment->origin?->latitude ?? -6.1018),
            'current_longitude' => (float) ($shipment->currentLocation?->longitude ?? $shipment->origin?->longitude ?? 106.8837),
            'synced_at' => now()->format('H:i:s'),
            'events' => $shipment->trackingEvents->map(function (TrackingEvent $event) {
                return [
                    'id' => $event->id,
                    'date_short' => $event->event_time?->format('d M') ?? '—',
                    'time_short' => $event->event_time?->format('H:i') ?? '—',
                    'event_type' => $event->event_type,
                    'status' => $event->status,
                    'status_label' => __('messages.statuses.' . $event->status) ?? $event->status,
                    'location_name' => $event->location_name ?? $event->location?->name,
                    'description' => $event->description,
                    'is_exception' => (bool) $event->is_exception,
                    'creator_name' => $event->creator?->name,
                    'creator_role' => $event->creator?->role,
                ];
            })->values(),
        ]);
    }

    public function storeEvent(Request $request, Shipment $shipment): JsonResponse
    {
        $this->authorize('update', $shipment);

        $validated = $request->validate([
            'event_type' => ['required', 'string', 'max:60'],
            'location_id' => ['nullable', 'exists:locations,id'],
            'description' => ['required', 'string', 'max:500'],
            'new_status' => ['nullable', 'in:CREATED,BOOKED,PICKED_UP,IN_TRANSIT,DELIVERED,CANCELLED'],
            'is_exception' => ['nullable', 'boolean'],
        ]);

        $actor = $request->user();
        $location = ! empty($validated['location_id']) ? Location::find($validated['location_id']) : null;

        if ($location) {
            $shipment->current_location_id = $location->id;
            $shipment->save();
        }

        $targetStatus = $validated['new_status'] ?? null;
        if ($targetStatus && $targetStatus !== $shipment->status && $this->shipmentService->canTransition($shipment->status, $targetStatus)) {
            $shipment = $this->shipmentService->transitionStatus($shipment, $targetStatus, $actor, [
                'description' => $validated['description'],
                'event_time' => now(),
            ]);
        } else {
            $event = $this->shipmentService->createTrackingEvent($shipment, $actor, [
                'event_type' => strtoupper($validated['event_type']),
                'status' => $shipment->status,
                'event_time' => now(),
                'location_id' => $location?->id ?? $shipment->current_location_id,
                'location_name' => $location?->name ?? $shipment->currentLocation?->name ?? 'PT Mayora Hub',
                'latitude' => $location?->latitude,
                'longitude' => $location?->longitude,
                'description' => $validated['description'],
                'is_exception' => (bool) ($validated['is_exception'] ?? false),
            ]);

            AuditLog::create([
                'user_id' => $actor->id,
                'entity_type' => Shipment::class,
                'entity_id' => $shipment->id,
                'action' => 'TIMELINE_EVENT_ADDED',
                'old_values' => null,
                'new_values' => [
                    'event_id' => $event->id,
                    'event_type' => $event->event_type,
                    'location' => $event->location_name,
                    'description' => $event->description,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);
        }

        return $this->events($request, $shipment->fresh());
    }
}
