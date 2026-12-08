<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('shipments')) {
            $airIds = DB::table('shipments')->where('transport_mode', 'AIR')->pluck('id')->all();

            if (! empty($airIds)) {
                if (Schema::hasTable('customer_orders')) {
                    DB::table('customer_orders')->whereIn('shipment_id', $airIds)->update(['shipment_id' => null]);
                }
                if (Schema::hasTable('tracking_events')) {
                    DB::table('tracking_events')->whereIn('shipment_id', $airIds)->delete();
                }
                if (Schema::hasTable('shipment_items')) {
                    DB::table('shipment_items')->whereIn('shipment_id', $airIds)->delete();
                }
                if (Schema::hasTable('shipment_exceptions')) {
                    DB::table('shipment_exceptions')->whereIn('shipment_id', $airIds)->delete();
                }
                DB::table('shipments')->whereIn('id', $airIds)->delete();
            }

            if (DB::getDriverName() === 'mysql') {
                DB::statement("ALTER TABLE shipments MODIFY COLUMN transport_mode ENUM('SEA', 'ROAD') NOT NULL DEFAULT 'SEA'");
            }
        }

        if (Schema::hasTable('customer_orders')) {
            DB::table('customer_orders')
                ->where('preferred_transport_mode', 'AIR')
                ->update(['preferred_transport_mode' => 'SEA']);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('shipments') && DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE shipments MODIFY COLUMN transport_mode ENUM('SEA', 'AIR', 'ROAD') NOT NULL DEFAULT 'SEA'");
        }
    }
};
