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
            'transport_mode' => 'AIR',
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
            ->assertRedirect(route('tracking.index'));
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
}
