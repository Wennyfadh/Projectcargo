<?php

namespace Database\Seeders;

use App\Models\CustomerOrder;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class CustomerOrderSeeder extends Seeder
{
    public function run(): void
    {
        $operator = User::where('email', 'operator@cargotrace.mayora.co.id')->first();
        $buyerPH = User::where('email', 'buyer.philippines@puregold.com.ph')->first();
        $buyerCN = User::where('email', 'buyer.china@vanguard.cn')->first();
        $buyerJP = User::where('email', 'buyer.japan@aeon.info')->first();

        $locManila = Location::where('unlocode', 'PHMNL-DC1')->first() ?? Location::where('unlocode', 'PHMNL')->first();
        $locShanghai = Location::where('unlocode', 'CNSHA')->first();
        $locYokohama = Location::where('unlocode', 'JPYOK')->first();

        $s1 = Shipment::where('shipment_number', 'CT-MYR-2026-001')->first();
        $s7 = Shipment::where('shipment_number', 'CT-MYR-2026-007')->first();

        $orders = [
            // 1. Approved order linked to active shipment CT-MYR-2026-001 (Puregold Philippines)
            [
                'order_number' => 'ORD-MYR-2026-001',
                'customer_id' => $buyerPH?->id,
                'destination_location_id' => $locManila?->id,
                'product_sku' => 'KPK-100-POUCH',
                'product_name' => 'Kopiko Real Coffee Candy 100g Hanging Pouch',
                'quantity' => 1600,
                'gross_weight_kg' => 7280.00,
                'preferred_transport_mode' => 'SEA',
                'customer_notes' => 'Prioritize food-grade 40ft HC container for Puregold Valenzuela DC.',
                'status' => CustomerOrder::STATUS_APPROVED,
                'reviewed_by' => $operator?->id,
                'reviewed_at' => Carbon::parse('2026-01-28 10:00:00'),
                'review_notes' => 'Pesanan diverifikasi & diproses menjadi shipment aktif CT-MYR-2026-001.',
                'shipment_id' => $s1?->id,
            ],
            // 2. Pending review order from Puregold Philippines (waiting for Operator/Admin screening!)
            [
                'order_number' => 'ORD-MYR-2026-002',
                'customer_id' => $buyerPH?->id,
                'destination_location_id' => $locManila?->id,
                'product_sku' => 'BNG-20-BOX',
                'product_name' => 'Beng-Beng 4-in-1 Chocolate Wafer 20g',
                'quantity' => 950,
                'gross_weight_kg' => 3230.00,
                'preferred_transport_mode' => 'SEA',
                'customer_notes' => 'Restock Q4 wafer Beng-Beng untuk cabang Metro Manila.',
                'status' => CustomerOrder::STATUS_PENDING_REVIEW,
                'reviewed_by' => null,
                'reviewed_at' => null,
                'review_notes' => null,
                'shipment_id' => null,
            ],
            // 3. Pending review Air order from AEON Japan (Astor)
            [
                'order_number' => 'ORD-MYR-2026-003',
                'customer_id' => $buyerJP?->id,
                'destination_location_id' => $locYokohama?->id,
                'product_sku' => 'AST-330-TIN',
                'product_name' => 'Astor Chocolate Wafer Stick 330g Tin',
                'quantity' => 420,
                'gross_weight_kg' => 2100.00,
                'preferred_transport_mode' => 'SEA',
                'customer_notes' => 'Express sea freight request for seasonal retail display.',
                'status' => CustomerOrder::STATUS_PENDING_REVIEW,
                'reviewed_by' => null,
                'reviewed_at' => null,
                'review_notes' => null,
                'shipment_id' => null,
            ],
            // 4. Approved order linked to CT-MYR-2026-007 (China Vanguard)
            [
                'order_number' => 'ORD-MYR-2026-004',
                'customer_id' => $buyerCN?->id,
                'destination_location_id' => $locShanghai?->id,
                'product_sku' => 'DNS-454-TIN',
                'product_name' => 'Danisa Traditional Butter Cookies 454g Royal Tin',
                'quantity' => 1400,
                'gross_weight_kg' => 10920.00,
                'preferred_transport_mode' => 'SEA',
                'customer_notes' => 'Include China CIQ quarantine & Mandarin labeling.',
                'status' => CustomerOrder::STATUS_APPROVED,
                'reviewed_by' => $operator?->id,
                'reviewed_at' => Carbon::parse('2026-02-15 09:30:00'),
                'review_notes' => 'Dokumen CIQ lengkap, shipment CT-MYR-2026-007 diaktifkan.',
                'shipment_id' => $s7?->id,
            ],
            // 5. Rejected / Needs Revision sample order (Puregold)
            [
                'order_number' => 'ORD-MYR-2026-005',
                'customer_id' => $buyerPH?->id,
                'destination_location_id' => $locManila?->id,
                'product_sku' => 'TRB-CAP-20S',
                'product_name' => 'Torabika Cappuccino Instant Coffee',
                'quantity' => 50,
                'gross_weight_kg' => 250.00,
                'preferred_transport_mode' => 'SEA',
                'customer_notes' => 'Trial micro batch via sea cargo.',
                'status' => CustomerOrder::STATUS_REJECTED,
                'reviewed_by' => $operator?->id,
                'reviewed_at' => Carbon::parse('2026-02-20 11:15:00'),
                'review_notes' => 'Minimum order kargo ekspor adalah 200 karton. Silakan ajukan ulang dengan kuantitas minimum.',
                'shipment_id' => null,
            ],
        ];

        foreach ($orders as $order) {
            if (! $order['customer_id'] || ! $order['destination_location_id']) {
                continue;
            }
            $savedOrder = CustomerOrder::updateOrCreate(
                ['order_number' => $order['order_number']],
                $order
            );

            if (in_array($savedOrder->status, [CustomerOrder::STATUS_APPROVED, CustomerOrder::STATUS_REJECTED], true) && $savedOrder->reviewed_by) {
                $action = $savedOrder->status === CustomerOrder::STATUS_APPROVED ? 'ORDER_APPROVED' : 'ORDER_REJECTED';
                $exists = \App\Models\AuditLog::where('entity_type', CustomerOrder::class)
                    ->where('entity_id', $savedOrder->id)
                    ->where('action', $action)
                    ->exists();
                if (! $exists) {
                    $savedOrder->loadMissing(['customer', 'destination', 'shipment']);
                    \App\Models\AuditLog::create([
                        'user_id' => $savedOrder->reviewed_by,
                        'entity_type' => CustomerOrder::class,
                        'entity_id' => $savedOrder->id,
                        'action' => $action,
                        'old_values' => ['status' => CustomerOrder::STATUS_PENDING_REVIEW],
                        'new_values' => [
                            'order_number' => $savedOrder->order_number,
                            'customer' => $savedOrder->customer?->company_name ?? $savedOrder->customer?->name,
                            'product' => $savedOrder->product_name,
                            'quantity' => $savedOrder->quantity,
                            'transport_mode' => $savedOrder->shipment?->transport_mode ?? $savedOrder->preferred_transport_mode,
                            'destination' => $savedOrder->destination?->name,
                            'status' => $savedOrder->status,
                            'shipment_id' => $savedOrder->shipment_id,
                            'shipment_number' => $savedOrder->shipment?->shipment_number,
                            'review_notes' => $savedOrder->review_notes,
                        ],
                        'ip_address' => '192.168.10.45',
                        'user_agent' => 'CargoTrace Internal Logistics Console',
                        'created_at' => $savedOrder->reviewed_at ?? now(),
                    ]);
                }
            }
        }
    }
}
