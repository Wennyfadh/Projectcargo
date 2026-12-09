<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_orders', function (Blueprint $table) {
            $table->decimal('unit_price_idr', 15, 2)->default(0)->after('preferred_transport_mode');
            $table->decimal('items_subtotal_idr', 15, 2)->default(0)->after('unit_price_idr');
            $table->decimal('shipping_cost_idr', 15, 2)->default(0)->after('items_subtotal_idr');
            $table->decimal('shipping_distance_km', 10, 2)->nullable()->after('shipping_cost_idr');
            $table->decimal('total_amount_idr', 15, 2)->default(0)->after('shipping_distance_km');
            $table->string('payment_method', 32)->default('QRIS')->after('total_amount_idr');
            $table->string('payment_channel', 32)->nullable()->after('payment_method');
            $table->string('payment_code', 120)->nullable()->after('payment_channel');
            $table->string('payment_status', 32)->default('unpaid')->after('payment_code');
            $table->timestamp('paid_at')->nullable()->after('payment_status');
        });
    }

    public function down(): void
    {
        Schema::table('customer_orders', function (Blueprint $table) {
            $table->dropColumn([
                'unit_price_idr',
                'items_subtotal_idr',
                'shipping_cost_idr',
                'shipping_distance_km',
                'total_amount_idr',
                'payment_method',
                'payment_channel',
                'payment_code',
                'payment_status',
                'paid_at',
            ]);
        });
    }
};
