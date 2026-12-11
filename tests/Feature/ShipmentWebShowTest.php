<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ShipmentWebShowTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_view_own_shipment_details_page_with_map(): void
    {
        $customer = User::create([
            'name' => 'Budi Santoso',
            'email' => 'customer@test.local',
            'password' => Hash::make('password'),
            'role' => User::ROLE_CUSTOMER,
        ]);

        $carrier = Carrier::create([
            'name' => 'JNE Express',
            'code' => 'JNEC',
            'service_type' => 'LAND',
        ]);

        $origin = Location::create([
            'name' => 'Jakarta Port',
            'code' => 'IDJKT',
            'city' => 'Jakarta',
            'country' => 'Indonesia',
            'type' => 'PORT',
            'latitude' => -6.1,
            'longitude' => 106.8,
        ]);

        $dest = Location::create([
            'name' => 'Tangerang Hub',
            'code' => 'IDTNG',
            'city' => 'Tangerang',
            'country' => 'Indonesia',
            'type' => 'WAREHOUSE',
            'latitude' => -6.2,
            'longitude' => 106.6,
        ]);

        $shipment = Shipment::create([
            'shipment_number' => 'MCG-TEST-003',
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
            'cargo_type' => 'Spare Parts',
            'expected_arrival_at' => now()->addDays(1),
            'current_status' => 'IN_TRANSIT',
            'created_by' => $customer->id,
        ]);

        TrackingEvent::create([
            'shipment_id' => $shipment->id,
            'event_type' => 'CHECKPOINT',
            'status' => 'IN_TRANSIT',
            'location_name' => 'Checkpoint West Jakarta',
            'latitude' => -6.15,
            'longitude' => 106.75,
            'description' => 'Container in transit to Tangerang',
            'occurred_at' => now(),
            'created_by' => $customer->id,
        ]);

        $response = $this->actingAs($customer)->get("/shipments/{$shipment->id}");
        $response->assertStatus(200);
        $response->assertSee('MCG-TEST-003');
        $response->assertSee('shipmentMap');
        $response->assertSee('Checkpoint West Jakarta');
        $response->assertSee('Perbarui Status Pengiriman');

        $otherCustomer = User::create([
            'name' => 'Customer Lain',
            'email' => 'other-customer@test.local',
            'password' => Hash::make('password'),
            'role' => User::ROLE_CUSTOMER,
        ]);

        $this->actingAs($otherCustomer)
            ->patch("/shipments/{$shipment->id}/status", ['status' => Shipment::STATUS_DELIVERED])
            ->assertForbidden();

        $this->actingAs($customer)
            ->from("/shipments/{$shipment->id}")
            ->patch("/shipments/{$shipment->id}/status", ['status' => Shipment::STATUS_CANCELLED])
            ->assertSessionHasErrors('status');

        $this->assertDatabaseHas('shipments', [
            'id' => $shipment->id,
            'current_status' => 'IN_TRANSIT',
        ]);

        $this->actingAs($customer)
            ->patch("/shipments/{$shipment->id}/status", [
                'status' => Shipment::STATUS_DELIVERED,
                'description' => 'Barang sudah diterima.',
            ])
            ->assertRedirect("/shipments/{$shipment->id}");

        $this->assertDatabaseHas('shipments', [
            'id' => $shipment->id,
            'current_status' => Shipment::STATUS_DELIVERED,
        ]);
        $this->assertDatabaseHas('tracking_events', [
            'shipment_id' => $shipment->id,
            'event_type' => TrackingEvent::TYPE_STATUS_UPDATE,
            'status' => Shipment::STATUS_DELIVERED,
            'description' => 'Barang sudah diterima.',
            'created_by' => $customer->id,
        ]);
    }
}
