<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class RoleAccessControlTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;
    protected User $operator;
    protected User $customerA;
    protected User $customerB;
    protected Shipment $shipmentA;
    protected Shipment $shipmentB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin', 'email' => 'admin@mayora.test']);
        $this->operator = User::factory()->create(['role' => 'operator', 'email' => 'operator@mayora.test']);
        $this->customerA = User::factory()->create(['role' => 'customer', 'email' => 'buyer.a@mayora.test']);
        $this->customerB = User::factory()->create(['role' => 'customer', 'email' => 'buyer.b@mayora.test']);

        $carrier = Carrier::create(['name' => 'Maersk Line Test', 'scac' => 'MAEU-T', 'is_active' => true]);
        $origin = Location::create(['unlocode' => 'IDTPP-T', 'name' => 'Tanjung Priok', 'facility_type' => 'PORT', 'address' => 'Jl. Raya Pelabuhan No. 1', 'city' => 'Jakarta', 'country_code' => 'ID', 'latitude' => -6.1018, 'longitude' => 106.8837]);
        $dest = Location::create(['unlocode' => 'PHMNL-T', 'name' => 'Port of Manila', 'facility_type' => 'PORT', 'address' => 'South Harbor, Port Area', 'city' => 'Manila', 'country_code' => 'PH', 'latitude' => 14.5995, 'longitude' => 120.9842]);

        $this->shipmentA = Shipment::create([
            'shipment_number' => 'CT-MYR-TEST-001',
            'booking_reference' => 'BK-TEST-001',
            'bill_of_lading_number' => 'BL-TEST-001',
            'container_number' => 'MSKU0000001',
            'customer_id' => $this->customerA->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
            'current_location_id' => $origin->id,
            'transport_mode' => 'SEA',
            'status' => 'IN_TRANSIT',
            'delay_status' => 'ON_TIME',
            'expected_departure_at' => now(),
            'expected_arrival_at' => now()->addDays(7),
            'estimated_arrival_at' => now()->addDays(7),
            'created_by' => $this->operator->id,
        ]);

        $this->shipmentB = Shipment::create([
            'shipment_number' => 'CT-MYR-TEST-002',
            'booking_reference' => 'BK-TEST-002',
            'bill_of_lading_number' => 'BL-TEST-002',
            'container_number' => 'MSKU0000002',
            'customer_id' => $this->customerB->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
            'current_location_id' => $origin->id,
            'transport_mode' => 'ROAD',
            'status' => 'BOOKED',
            'delay_status' => 'ON_TIME',
            'expected_departure_at' => now(),
            'expected_arrival_at' => now()->addDays(3),
            'estimated_arrival_at' => now()->addDays(3),
            'created_by' => $this->admin->id,
        ]);
    }

    public function test_login_redirects_each_role_to_its_landing_page(): void
    {
        $this->post('/login', ['email' => 'admin@mayora.test', 'password' => 'password'])
            ->assertRedirect(route('dashboard'));
        $this->post('/logout');

        $this->post('/login', ['email' => 'operator@mayora.test', 'password' => 'password'])
            ->assertRedirect(route('shipments.index'));
        $this->post('/logout');

        $this->post('/login', ['email' => 'buyer.a@mayora.test', 'password' => 'password'])
            ->assertRedirect(route('customer.portal'));
    }

    public function test_admin_has_full_access_including_oversight_and_delete(): void
    {
        $this->actingAs($this->admin)->get(route('admin.oversight'))->assertOk();
        $this->actingAs($this->admin)->get(route('shipments.create'))->assertOk();
        $this->actingAs($this->admin)->get(route('shipments.edit', $this->shipmentA))->assertOk();
        $this->actingAs($this->admin)->delete(route('shipments.destroy', $this->shipmentA))
            ->assertRedirect(route('shipments.index'));
        $this->assertSoftDeleted('shipments', ['id' => $this->shipmentA->id]);
    }

    public function test_operator_can_manage_shipments_but_cannot_delete_or_access_admin_oversight(): void
    {
        $this->actingAs($this->operator)->get(route('shipments.create'))->assertOk();
        $this->actingAs($this->operator)->get(route('shipments.edit', $this->shipmentA))->assertOk();
        $this->actingAs($this->operator)->get(route('reports.index'))->assertOk();

        $this->actingAs($this->operator)->get(route('admin.oversight'))->assertForbidden();
        $this->actingAs($this->operator)->delete(route('shipments.destroy', $this->shipmentA))->assertForbidden();
    }

    public function test_customer_can_only_view_own_shipments_and_cannot_mutate_or_access_admin_reports(): void
    {
        $this->actingAs($this->customerA)->get(route('tracking.show', $this->shipmentA))->assertOk();
        $this->actingAs($this->customerA)->get(route('tracking.show', $this->shipmentB))->assertForbidden();

        $this->actingAs($this->customerA)->get(route('shipments.create'))->assertForbidden();
        $this->actingAs($this->customerA)->get(route('shipments.edit', $this->shipmentA))->assertForbidden();
        $this->actingAs($this->customerA)->delete(route('shipments.destroy', $this->shipmentA))->assertForbidden();
        $this->actingAs($this->customerA)->get(route('reports.index'))->assertForbidden();
        $this->actingAs($this->customerA)->get(route('admin.oversight'))->assertForbidden();
    }

    public function test_timeline_is_scoped_by_role_and_supports_realtime_operator_updates(): void
    {
        // Customer A can view own timeline & JSON events, but gets 403 on Customer B's timeline or posting events
        $this->actingAs($this->customerA)->get(route('timeline.show', $this->shipmentA))->assertOk();
        $this->actingAs($this->customerA)->getJson(route('timeline.events', $this->shipmentA))->assertOk();
        $this->actingAs($this->customerA)->get(route('timeline.show', $this->shipmentB))->assertForbidden();
        $this->actingAs($this->customerA)->postJson(route('timeline.events.store', $this->shipmentA), [
            'event_type' => 'SORTING_PROCESS',
            'description' => 'Unauthorized update',
        ])->assertForbidden();

        // Operator can view & add real-time chronological events
        $this->actingAs($this->operator)->postJson(route('timeline.events.store', $this->shipmentA), [
            'event_type' => 'SORTING_PROCESS',
            'description' => 'Pesanan Kopiko diproses di lokasi sortir Hub Tangerang.',
        ])->assertOk()->assertJsonFragment([
            'description' => 'Pesanan Kopiko diproses di lokasi sortir Hub Tangerang.',
        ]);

        // Admin can view all timelines and events
        $this->actingAs($this->admin)->get(route('timeline.show', $this->shipmentB))->assertOk();
    }

    public function test_customer_order_creation_and_operator_screening_workflow(): void
    {
        $destId = $this->shipmentA->destination_location_id;
        $origId = $this->shipmentA->origin_location_id;
        $carrierId = $this->shipmentA->carrier_id;

        // Customer accesses dedicated portal and submits an order (enters pending_review, NOT active shipment)
        $this->actingAs($this->customerA)->get(route('customer.portal'))->assertOk();
        $this->actingAs($this->customerA)->post(route('customer.orders.store'), [
            'destination_location_id' => $destId,
            'product_sku' => 'KPK-100-POUCH',
            'product_name' => 'Kopiko Real Coffee Candy 100g Pouch',
            'quantity' => 500,
            'gross_weight_kg' => 2500,
            'preferred_transport_mode' => 'SEA',
            'customer_notes' => 'Test order Kopiko',
        ])->assertRedirect(route('customer.orders.index'));

        $this->assertDatabaseHas('customer_orders', [
            'customer_id' => $this->customerA->id,
            'product_sku' => 'KPK-100-POUCH',
            'status' => 'pending_review',
            'shipment_id' => null,
        ]);

        // Customer cannot access screening queue, Operator cannot access customer portal
        $this->actingAs($this->customerA)->get(route('orders.screening.index'))->assertForbidden();
        $this->actingAs($this->operator)->get(route('customer.portal'))->assertForbidden();

        // Operator screens and approves the order -> creates active Shipment
        $order = \App\Models\CustomerOrder::where('customer_id', $this->customerA->id)->latest('id')->first();
        $this->actingAs($this->operator)->post(route('orders.screening.approve', $order), [
            'origin_location_id' => $origId,
            'carrier_id' => $carrierId,
            'transport_mode' => 'SEA',
            'review_notes' => 'Verified & dispatched.',
        ])->assertRedirect();

        $order->refresh();
        $this->assertSame('approved', $order->status);
        $this->assertSame($this->operator->id, $order->reviewed_by);
        $this->assertNotNull($order->shipment_id);
        $this->assertDatabaseHas('shipments', ['id' => $order->shipment_id, 'customer_id' => $this->customerA->id]);

        // Test rejection flow on a second order
        $this->actingAs($this->customerA)->post(route('customer.orders.store'), [
            'destination_location_id' => $destId,
            'product_sku' => 'BNG-20-BOX',
            'product_name' => 'Beng-Beng Wafer 20g',
            'quantity' => 20,
            'gross_weight_kg' => 100,
            'preferred_transport_mode' => 'ROAD',
        ])->assertRedirect(route('customer.orders.index'));

        $order2 = \App\Models\CustomerOrder::where('customer_id', $this->customerA->id)->latest('id')->first();
        $this->actingAs($this->admin)->post(route('orders.screening.reject', $order2), [
            'review_notes' => 'Minimum air cargo order is 200 cartons.',
        ])->assertRedirect();

        $order2->refresh();
        $this->assertSame('rejected', $order2->status);
        $this->assertNull($order2->shipment_id);
    }

    public function test_customer_realtime_map_api_returns_only_own_shipments_and_mode_icons(): void
    {
        $res = $this->actingAs($this->customerA)->getJson(route('customer.map_data'));
        $res->assertOk()
            ->assertJsonStructure(['synced_at', 'route_points'])
            ->assertJsonFragment([
                'shipment_number' => 'CT-MYR-TEST-001',
                'transport_mode' => 'SEA',
                'transport_mode_icon' => '🚢',
            ])
            ->assertJsonMissing(['shipment_number' => 'CT-MYR-TEST-002']);

        $this->actingAs($this->operator)->getJson(route('customer.map_data'))->assertForbidden();
    }

    public function test_operator_and_customer_can_switch_to_any_supported_non_english_language(): void
    {
        // Operator switches to Indonesian (id) and Chinese (zh)
        $this->actingAs($this->operator)->from(route('shipments.index'))->get(route('locale.switch', 'id'))
            ->assertRedirect(route('shipments.index'));
        $this->actingAs($this->operator)->get(route('shipments.index'))
            ->assertOk()
            ->assertSee('Penyaringan Pesanan')
            ->assertSee('Pengiriman Kargo');

        $this->actingAs($this->operator)->from(route('shipments.index'))->get(route('locale.switch', 'zh'))
            ->assertRedirect(route('shipments.index'));
        $this->actingAs($this->operator)->get(route('shipments.index'))
            ->assertOk()
            ->assertSee('订单审核');

        // Customer switches to Indonesian (id) and Arabic (ar)
        $this->actingAs($this->customerA)->from(route('customer.portal'))->get(route('locale.switch', 'id'))
            ->assertRedirect(route('customer.portal'));
        $this->actingAs($this->customerA)->get(route('customer.portal'))
            ->assertOk()
            ->assertSee('Portal & Peta Saya')
            ->assertSee('Buat Pesanan');

        $this->actingAs($this->customerA)->from(route('customer.portal'))->get(route('locale.switch', 'ar'))
            ->assertRedirect(route('customer.portal'));
        $this->actingAs($this->customerA)->get(route('customer.portal'))
            ->assertOk()
            ->assertSee('بوابتي والخريطة');
    }

    public function test_customer_can_register_with_company_orderer_job_title_and_phone_and_update_profile(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('company_name')
            ->assertSee('job_title')
            ->assertSee('phone');

        $response = $this->post(route('register.customer'), [
            'company_name' => 'PT Mitra Distribusi Nusantara',
            'name' => 'Budi Santoso',
            'job_title' => 'Procurement Manager',
            'phone' => '+62-812-9988-7766',
            'email' => 'budi.santoso@mitradistribusi.co.id',
            'password' => 'SecretPass123!',
            'password_confirmation' => 'SecretPass123!',
        ]);

        $response->assertRedirect(route('customer.portal'));
        $this->assertAuthenticated();

        $user = User::where('email', 'budi.santoso@mitradistribusi.co.id')->firstOrFail();
        $this->assertSame('customer', $user->role);
        $this->assertSame('PT Mitra Distribusi Nusantara', $user->company_name);
        $this->assertSame('Budi Santoso', $user->name);
        $this->assertSame('Procurement Manager', $user->job_title);
        $this->assertSame('+62-812-9988-7766', $user->phone);
        $this->assertTrue((bool) $user->is_active);

        $this->actingAs($user)->put(route('customer.profile.update'), [
            'name' => 'Budi Santoso',
            'company_name' => 'PT Mitra Distribusi Nusantara',
            'job_title' => 'VP Supply Chain',
            'phone' => '+62-812-9988-0000',
        ])->assertRedirect();

        $user->refresh();
        $this->assertSame('VP Supply Chain', $user->job_title);
        $this->assertSame('+62-812-9988-0000', $user->phone);
    }

    public function test_admin_can_monitor_operator_order_confirmation_and_other_actions(): void
    {
        $destId = \App\Models\Location::first()->id;
        $originId = \App\Models\Location::first()->id;
        $carrierId = \App\Models\Carrier::first()->id;

        // Customer submits a new order
        $this->actingAs($this->customerA)->post(route('customer.orders.store'), [
            'destination_location_id' => $destId,
            'product_sku' => 'KPK-100-POUCH',
            'product_name' => 'Kopiko Coffee Candy 100g',
            'quantity' => 300,
            'gross_weight_kg' => 1500,
            'preferred_transport_mode' => 'ROAD',
            'customer_notes' => 'Mohon segera dikonfirmasi operator',
        ])->assertRedirect(route('customer.orders.index'));

        $order = \App\Models\CustomerOrder::where('customer_id', $this->customerA->id)->latest('id')->firstOrFail();

        // Operator confirms/approves the order
        $this->actingAs($this->operator)->post(route('orders.screening.approve', $order), [
            'origin_location_id' => $originId,
            'carrier_id' => $carrierId,
            'transport_mode' => 'ROAD',
            'review_notes' => 'Pesanan dikonfirmasi & dijadwalkan truk',
        ])->assertRedirect();

        $order->refresh();
        $shipmentNumber = $order->shipment?->shipment_number;
        $this->assertNotNull($shipmentNumber);

        // Admin views Oversight filtered to ORDER_APPROVED & sees Operator name, Order number & Shipment number
        $this->actingAs($this->admin)
            ->get(route('admin.oversight', ['operator_id' => $this->operator->id, 'action' => 'ORDER_APPROVED']))
            ->assertOk()
            ->assertSee('Konfirmasi Pesanan')
            ->assertSee($this->operator->name)
            ->assertSee($order->order_number)
            ->assertSee($shipmentNumber);

        // Admin Dashboard & live JSON feed also show the operator confirmation activity
        $this->actingAs($this->admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Pantauan Aktivitas Operator Terbaru')
            ->assertSee($order->order_number);

        $this->actingAs($this->admin)
            ->getJson(route('admin.oversight.feed', ['operator_id' => $this->operator->id, 'action' => 'ORDER_APPROVED']))
            ->assertOk()
            ->assertJsonFragment(['action' => 'ORDER_APPROVED'])
            ->assertJsonFragment(['target_label' => $order->order_number]);
    }
}
