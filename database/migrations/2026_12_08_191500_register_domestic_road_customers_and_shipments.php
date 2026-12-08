<?php

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentItem;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('shipments') || ! Schema::hasTable('users') || ! Schema::hasTable('locations') || ! Schema::hasTable('carriers')) {
            return;
        }

        // Skip automatically during empty test-suite migrations before base data exists
        if (Location::count() === 0 && Carrier::count() === 0) {
            return;
        }

        $operator = User::where('role', 'operator')->first() ?? User::where('role', 'admin')->first();

        // 1. Register Domestic Indonesian Distributor Customers for Road Transport
        $alfamart = User::updateOrCreate(
            ['email' => 'buyer.indonesia@alfamart.co.id'],
            [
                'name' => 'Hendra Wijaya',
                'job_title' => 'National Logistics & DC Manager',
                'company_name' => 'PT Sumber Alfaria Trijaya Tbk (Alfamart Regional DC)',
                'phone' => '+62-21-8082-1555',
                'password' => Hash::make('password'),
                'role' => 'customer',
                'is_active' => true,
            ]
        );

        $indomaret = User::updateOrCreate(
            ['email' => 'buyer.nusantara@indomaret.co.id'],
            [
                'name' => 'Dewi Kusuma',
                'job_title' => 'Head of Domestic Procurement',
                'company_name' => 'PT Indomarco Prismatama (Indomaret Nusantara DC)',
                'phone' => '+62-21-690-9400',
                'password' => Hash::make('password'),
                'role' => 'customer',
                'is_active' => true,
            ]
        );

        // 2. Ensure Dedicated Road Trucking Carriers are Registered & Active
        $mayoraFleet = Carrier::updateOrCreate(
            ['scac' => 'MYR-LOG'],
            [
                'name' => 'PT Mayora Indah Tbk Heavy Transport Fleet',
                'contact_email' => 'fleet.dispatch@mayora.co.id',
                'contact_phone' => '+62-21-5655320',
                'website_url' => 'https://www.mayoraindah.co.id',
                'is_active' => true,
            ]
        );

        $dunexFleet = Carrier::updateOrCreate(
            ['scac' => 'DUNEX'],
            [
                'name' => 'Dunex Logistik Trans Mandiri (Inter-Island Trucking)',
                'contact_email' => 'ops@dunex.co.id',
                'contact_phone' => '+62-21-6530-8888',
                'website_url' => 'https://www.dunex.co.id',
                'is_active' => true,
            ]
        );

        $sibaFleet = Carrier::updateOrCreate(
            ['scac' => 'SIBA'],
            [
                'name' => 'PT Siba Surya Heavy Trucking (Trans-Jawa Fleet)',
                'contact_email' => 'dispatch@sibasurya.com',
                'contact_phone' => '+62-24-658-2211',
                'website_url' => 'https://www.sibasurya.com',
                'is_active' => true,
            ]
        );

        // 3. Ensure Domestic Road Origin & Destination Hubs Exist
        $locJayanti = Location::firstOrCreate(
            ['unlocode' => 'IDTPP-JAY'],
            [
                'name' => 'PT Mayora Indah Tbk - Jayanti Manufacturing Plant',
                'facility_type' => 'FACTORY',
                'address' => 'Jl. Raya Serang Km. 31, Jayanti, Tangerang',
                'city' => 'Tangerang, Banten',
                'country_code' => 'ID',
                'latitude' => -6.2088,
                'longitude' => 106.3894,
                'timezone' => 'Asia/Jakarta',
            ]
        );

        $locJatake = Location::firstOrCreate(
            ['unlocode' => 'IDTPP-JAT'],
            [
                'name' => 'PT Mayora Indah Tbk - Jatake Industrial Plant',
                'facility_type' => 'FACTORY',
                'address' => 'Jl. Telesonik No.1, Jatake, Tangerang',
                'city' => 'Tangerang, Banten',
                'country_code' => 'ID',
                'latitude' => -6.1912,
                'longitude' => 106.5772,
                'timezone' => 'Asia/Jakarta',
            ]
        );

        $locSurabaya = Location::firstOrCreate(
            ['unlocode' => 'IDSUB-DC'],
            [
                'name' => 'Pusat Distribusi Regional Mayora Jawa Timur (Rungkut DC)',
                'facility_type' => 'WAREHOUSE',
                'address' => 'Kawasan Industri Rungkut (SIER), Surabaya',
                'city' => 'Surabaya',
                'country_code' => 'ID',
                'latitude' => -7.3264,
                'longitude' => 112.7681,
                'timezone' => 'Asia/Jakarta',
            ]
        );

        $locMedan = Location::firstOrCreate(
            ['unlocode' => 'IDMES-DC'],
            [
                'name' => 'Pusat Distribusi Regional Mayora Sumatera Utara (Percut Sei Tuan)',
                'facility_type' => 'WAREHOUSE',
                'address' => 'Kawasan Industri Medan (KIM), Deli Serdang',
                'city' => 'Deli Serdang / Medan',
                'country_code' => 'ID',
                'latitude' => 3.6612,
                'longitude' => 98.6942,
                'timezone' => 'Asia/Jakarta',
            ]
        );

        $locSemarang = Location::updateOrCreate(
            ['unlocode' => 'IDSMG-DC'],
            [
                'name' => 'Pusat Distribusi Regional Mayora Jawa Tengah (Kaligawe DC)',
                'facility_type' => 'WAREHOUSE',
                'address' => 'Kawasan Industri Terboyo / Kaligawe, Semarang',
                'city' => 'Semarang',
                'country_code' => 'ID',
                'latitude' => -6.9606,
                'longitude' => 110.4461,
                'timezone' => 'Asia/Jakarta',
            ]
        );

        $locBandung = Location::updateOrCreate(
            ['unlocode' => 'IDBDG-DC'],
            [
                'name' => 'Pusat Distribusi Regional Mayora Jawa Barat (Gedebage DC)',
                'facility_type' => 'WAREHOUSE',
                'address' => 'Kawasan Pergudangan Soekarno-Hatta Gedebage, Bandung',
                'city' => 'Bandung',
                'country_code' => 'ID',
                'latitude' => -6.9478,
                'longitude' => 107.6974,
                'timezone' => 'Asia/Jakarta',
            ]
        );

        // 4. Upgrade existing TRK-01 and TRK-02 to link to real Customer accounts & surface on Page 1
        $trk1 = Shipment::where('shipment_number', 'CT-MYR-2026-TRK-01')->first();
        if ($trk1) {
            $trk1->update([
                'customer_id' => $alfamart->id,
                'carrier_id' => $mayoraFleet->id,
                'transport_mode' => 'ROAD',
                'updated_at' => now()->addSeconds(4),
            ]);
        }

        $trk2 = Shipment::where('shipment_number', 'CT-MYR-2026-TRK-02')->first();
        if ($trk2) {
            $trk2->update([
                'customer_id' => $indomaret->id,
                'carrier_id' => $dunexFleet->id,
                'transport_mode' => 'ROAD',
                'updated_at' => now()->addSeconds(3),
            ]);
        }

        // 5. Seed 2 additional Road Shipments (TRK-03 Semarang & TRK-04 Bandung) with items & tracking events
        $trk3 = Shipment::updateOrCreate(
            ['shipment_number' => 'CT-MYR-2026-TRK-03'],
            [
                'booking_reference' => 'DO-MYR-881923',
                'bill_of_lading_number' => 'SJ-ID-8819203',
                'container_number' => 'TRK-WBX-9503',
                'seal_number' => 'MYR-TRK-9503',
                'customer_id' => $alfamart->id,
                'carrier_id' => $sibaFleet->id,
                'origin_location_id' => $locJatake->id,
                'destination_location_id' => $locSemarang->id,
                'current_location_id' => $locJatake->id,
                'transport_mode' => 'ROAD',
                'vehicle_identifier' => 'Mercedes-Benz Axor 2528 Wingbox (H 8421 SY)',
                'vessel_name' => 'Mercedes-Benz Axor 2528 (H 8421 SY)',
                'voyage_number' => 'TRIP-TJW-03',
                'cargo_type' => 'FCL',
                'container_type' => '40HC',
                'status' => 'IN_TRANSIT',
                'delay_status' => 'ON_TIME',
                'expected_departure_at' => now()->subHours(7),
                'actual_departure_at' => now()->subHours(7),
                'expected_arrival_at' => now()->addHours(5),
                'estimated_arrival_at' => now()->addHours(5),
                'temperature_control' => 'AMBIENT_DRY',
                'special_instructions' => 'Pengiriman Jalur Darat via Tol Trans-Jawa menuju Alfamart Regional DC Semarang.',
                'created_by' => $operator?->id,
                'updated_at' => now()->addSeconds(2),
            ]
        );

        ShipmentItem::updateOrCreate(
            ['shipment_id' => $trk3->id, 'sku' => 'KPK-100-POUCH'],
            [
                'product_name' => 'Kopiko Real Coffee Candy 100g Master Carton',
                'hs_code' => '1704.90.99',
                'package_type' => 'MASTER_CARTON',
                'quantity' => 950,
                'units_per_package' => 24,
                'net_weight_kg' => 4560.00,
                'gross_weight_kg' => 5130.00,
                'volume_cbm' => 28.50,
                'packaging_description' => '950 Master Cartons Palletized on Wingbox Truck',
            ]
        );

        if ($trk3->trackingEvents()->count() === 0) {
            TrackingEvent::create([
                'shipment_id' => $trk3->id,
                'location_id' => $locJatake->id,
                'event_type' => 'DEPARTED',
                'status' => 'IN_TRANSIT',
                'event_time' => now()->subHours(7),
                'latitude' => $locJatake->latitude,
                'longitude' => $locJatake->longitude,
                'location_name' => 'Pabrik Mayora Jatake Tangerang',
                'description' => 'Armada truk Wingbox H 8421 SY berangkat dari Pabrik Jatake Tangerang menuju Tol Jakarta-Cikampek.',
                'is_exception' => false,
                'created_by' => $operator?->id,
            ]);
            TrackingEvent::create([
                'shipment_id' => $trk3->id,
                'location_id' => null,
                'event_type' => 'IN_TRANSIT',
                'status' => 'IN_TRANSIT',
                'event_time' => now()->subHours(2),
                'latitude' => -6.8706,
                'longitude' => 109.1256,
                'location_name' => 'Checkpoint Tol Trans-Jawa KM 275 (Tegal / Brebes)',
                'description' => 'Truk melewati checkpoint Tol Pejagan-Pemalang dengan kondisi muatan aman dan suhu kabin normal.',
                'is_exception' => false,
                'created_by' => $operator?->id,
            ]);
        }

        $trk4 = Shipment::updateOrCreate(
            ['shipment_number' => 'CT-MYR-2026-TRK-04'],
            [
                'booking_reference' => 'DO-MYR-881924',
                'bill_of_lading_number' => 'SJ-ID-8819204',
                'container_number' => 'TRK-CDD-7714',
                'seal_number' => 'MYR-TRK-7714',
                'customer_id' => $indomaret->id,
                'carrier_id' => $mayoraFleet->id,
                'origin_location_id' => $locJayanti->id,
                'destination_location_id' => $locBandung->id,
                'current_location_id' => $locBandung->id,
                'transport_mode' => 'ROAD',
                'vehicle_identifier' => 'Isuzu Giga FVR 34P Box (B 9714 MYR)',
                'vessel_name' => 'Isuzu Giga FVR 34P (B 9714 MYR)',
                'voyage_number' => 'TRIP-JBR-04',
                'cargo_type' => 'FCL',
                'container_type' => '20GP',
                'status' => 'DELIVERED',
                'delay_status' => 'ON_TIME',
                'expected_departure_at' => now()->subHours(18),
                'actual_departure_at' => now()->subHours(18),
                'expected_arrival_at' => now()->subHours(12),
                'estimated_arrival_at' => now()->subHours(12),
                'actual_arrival_at' => now()->subHours(12),
                'temperature_control' => 'AMBIENT_DRY',
                'special_instructions' => 'Distribusi darat via Tol Cipularang menuju Indomaret DC Gedebage Bandung.',
                'created_by' => $operator?->id,
                'updated_at' => now()->addSeconds(1),
            ]
        );

        ShipmentItem::updateOrCreate(
            ['shipment_id' => $trk4->id, 'sku' => 'BNG-20-BOX'],
            [
                'product_name' => 'Beng-Beng Chocolate Wafer 20g Display Box',
                'hs_code' => '1905.32.10',
                'package_type' => 'MASTER_CARTON',
                'quantity' => 720,
                'units_per_package' => 20,
                'net_weight_kg' => 2880.00,
                'gross_weight_kg' => 3310.00,
                'volume_cbm' => 19.40,
                'packaging_description' => '720 Karton Beng-Beng Wafer via Armada Box Darat',
            ]
        );

        if ($trk4->trackingEvents()->count() === 0) {
            TrackingEvent::create([
                'shipment_id' => $trk4->id,
                'location_id' => $locJayanti->id,
                'event_type' => 'DEPARTED',
                'status' => 'IN_TRANSIT',
                'event_time' => now()->subHours(18),
                'latitude' => $locJayanti->latitude,
                'longitude' => $locJayanti->longitude,
                'location_name' => 'Pabrik Mayora Jayanti Tangerang',
                'description' => 'Truk Box B 9714 MYR keluar gerbang Pabrik Jayanti menuju Tol Cipularang.',
                'is_exception' => false,
                'created_by' => $operator?->id,
            ]);
            TrackingEvent::create([
                'shipment_id' => $trk4->id,
                'location_id' => $locBandung->id,
                'event_type' => 'DELIVERED',
                'status' => 'DELIVERED',
                'event_time' => now()->subHours(12),
                'latitude' => $locBandung->latitude,
                'longitude' => $locBandung->longitude,
                'location_name' => 'Gedebage DC Bandung',
                'description' => 'Muatan 720 karton Beng-Beng telah tiba dan diterima lengkap oleh tim gudang Gedebage Bandung.',
                'is_exception' => false,
                'created_by' => $operator?->id,
            ]);
        }
    }

    public function down(): void
    {
        // Non-destructive enrichment migration
    }
};
