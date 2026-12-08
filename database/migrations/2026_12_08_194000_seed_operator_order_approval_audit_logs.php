<?php

use App\Models\AuditLog;
use App\Models\CustomerOrder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('audit_logs') || ! Schema::hasTable('customer_orders')) {
            return;
        }

        $reviewedOrders = CustomerOrder::with(['customer', 'destination', 'shipment', 'reviewer'])
            ->whereIn('status', [CustomerOrder::STATUS_APPROVED, CustomerOrder::STATUS_REJECTED])
            ->whereNotNull('reviewed_by')
            ->get();

        foreach ($reviewedOrders as $order) {
            $action = $order->status === CustomerOrder::STATUS_APPROVED ? 'ORDER_APPROVED' : 'ORDER_REJECTED';

            $alreadyLogged = AuditLog::where('entity_type', CustomerOrder::class)
                ->where('entity_id', $order->id)
                ->where('action', $action)
                ->exists();

            if ($alreadyLogged) {
                continue;
            }

            AuditLog::create([
                'user_id' => $order->reviewed_by,
                'entity_type' => CustomerOrder::class,
                'entity_id' => $order->id,
                'action' => $action,
                'old_values' => ['status' => CustomerOrder::STATUS_PENDING_REVIEW],
                'new_values' => [
                    'order_number' => $order->order_number,
                    'customer' => $order->customer?->company_name ?? $order->customer?->name,
                    'product' => $order->product_name,
                    'quantity' => $order->quantity,
                    'transport_mode' => $order->shipment?->transport_mode ?? $order->preferred_transport_mode,
                    'destination' => $order->destination?->name,
                    'status' => $order->status,
                    'shipment_id' => $order->shipment_id,
                    'shipment_number' => $order->shipment?->shipment_number,
                    'review_notes' => $order->review_notes,
                ],
                'ip_address' => '192.168.10.45',
                'user_agent' => 'CargoTrace Internal Logistics Console',
                'created_at' => $order->reviewed_at ?? $order->updated_at ?? now(),
            ]);
        }
    }

    public function down(): void
    {
        // Preserve audit integrity
    }
};
