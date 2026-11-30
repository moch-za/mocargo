<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminDashboardMapTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_does_not_have_admin_map(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertDontSee('adminShipmentMap');
    }

    public function test_admin_dashboard_displays_global_shipment_map(): void
    {
        $admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@test.local',
            'password' => Hash::make('password'),
            'role' => User::ROLE_ADMIN,
        ]);

        $response = $this->actingAs($admin)->get('/dashboard');
        $response->assertStatus(200);
        $response->assertSee('adminShipmentMap');
        $response->assertSee('Peta Monitoring Pengiriman Global');
        $response->assertDontSee('Khusus Administrator');
    }

    public function test_customer_dashboard_displays_own_shipment_map(): void
    {
        $customer = User::create([
            'name' => 'Customer User',
            'email' => 'customer@test.local',
            'password' => Hash::make('password'),
            'role' => User::ROLE_CUSTOMER,
        ]);

        $carrier = \App\Models\Carrier::create([
            'name' => 'Test Carrier',
            'code' => 'TCAR',
            'service_type' => 'SEA',
        ]);

        $origin = \App\Models\Location::create([
            'name' => 'Origin Hub',
            'code' => 'ORGHUB',
            'city' => 'Jakarta',
            'country' => 'Indonesia',
            'type' => 'PORT',
            'latitude' => -6.1,
            'longitude' => 106.8,
        ]);

        $destination = \App\Models\Location::create([
            'name' => 'Dest Hub',
            'code' => 'DSTHUB',
            'city' => 'Singapore',
            'country' => 'Singapore',
            'type' => 'PORT',
            'latitude' => 1.3,
            'longitude' => 103.8,
        ]);

        \App\Models\Shipment::create([
            'shipment_number' => 'MCG-TEST-001',
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $destination->id,
            'cargo_type' => 'Goods',
            'expected_arrival_at' => now()->addDays(2),
            'created_by' => $customer->id,
        ]);

        $response = $this->actingAs($customer)->get('/dashboard');
        $response->assertStatus(200);
        $response->assertSee('adminShipmentMap');
        $response->assertSee('Peta Rute Pengiriman Anda');
    }
}
