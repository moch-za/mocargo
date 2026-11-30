<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MoCargoApiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $operator;
    private User $customer1;
    private User $customer2;
    private Carrier $carrier;
    private Location $origin;
    private Location $destination;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@test.local',
            'password' => Hash::make('password'),
            'role' => User::ROLE_ADMIN,
        ]);

        $this->operator = User::create([
            'name' => 'Operator User',
            'email' => 'operator@test.local',
            'password' => Hash::make('password'),
            'role' => User::ROLE_OPERATOR,
        ]);

        $this->customer1 = User::create([
            'name' => 'Customer One',
            'email' => 'customer1@test.local',
            'password' => Hash::make('password'),
            'role' => User::ROLE_CUSTOMER,
        ]);

        $this->customer2 = User::create([
            'name' => 'Customer Two',
            'email' => 'customer2@test.local',
            'password' => Hash::make('password'),
            'role' => User::ROLE_CUSTOMER,
        ]);

        $this->carrier = Carrier::create([
            'name' => 'Test Maritime',
            'code' => 'TSTM',
            'service_type' => 'SEA',
        ]);

        $this->origin = Location::create([
            'name' => 'Jakarta Port',
            'code' => 'IDJKT',
            'city' => 'Jakarta',
            'country' => 'Indonesia',
            'type' => 'PORT',
            'latitude' => -6.1025,
            'longitude' => 106.8803,
        ]);

        $this->destination = Location::create([
            'name' => 'Singapore Port',
            'code' => 'SGSIN',
            'city' => 'Singapore',
            'country' => 'Singapore',
            'type' => 'PORT',
            'latitude' => 1.2644,
            'longitude' => 103.8220,
        ]);
    }

    public function test_unauthenticated_access_is_rejected(): void
    {
        $this->getJson('/api/shipments')->assertStatus(401);
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_login_and_invalid_login_behave_correctly(): void
    {
        $this->postJson('/api/login', [
            'email' => 'operator@test.local',
            'password' => 'wrong-password',
        ])->assertStatus(422);

        $this->postJson('/api/login', [
            'email' => 'operator@test.local',
            'password' => 'password',
        ])->assertStatus(200)->assertJsonStructure(['token', 'user']);
    }

    public function test_operator_can_create_shipment_and_customer_cannot_access_other_customer_shipment(): void
    {
        $response = $this->actingAs($this->operator, 'sanctum')->postJson('/api/shipments', [
            'customer_id' => $this->customer1->id,
            'carrier_id' => $this->carrier->id,
            'origin_location_id' => $this->origin->id,
            'destination_location_id' => $this->destination->id,
            'cargo_type' => 'Electronics',
            'weight_kg' => 500,
            'volume_cbm' => 5,
            'expected_arrival_at' => now()->addDays(2)->toDateTimeString(),
            'estimated_arrival_at' => now()->addDays(3)->toDateTimeString(),
        ]);

        $response->assertStatus(201);
        $shipmentId = $response->json('data.id');

        // Customer 1 can view their own shipment
        $this->actingAs($this->customer1, 'sanctum')
            ->getJson("/api/shipments/{$shipmentId}")
            ->assertStatus(200);

        // Customer 2 is forbidden from viewing Customer 1's shipment
        $this->actingAs($this->customer2, 'sanctum')
            ->getJson("/api/shipments/{$shipmentId}")
            ->assertStatus(403);

        // Customer 1 cannot create shipments
        $this->actingAs($this->customer1, 'sanctum')
            ->postJson('/api/shipments', [])
            ->assertStatus(403);
    }

    public function test_invalid_status_transition_is_rejected_and_valid_lifecycle_succeeds(): void
    {
        $createRes = $this->actingAs($this->operator, 'sanctum')->postJson('/api/shipments', [
            'customer_id' => $this->customer1->id,
            'carrier_id' => $this->carrier->id,
            'origin_location_id' => $this->origin->id,
            'destination_location_id' => $this->destination->id,
            'cargo_type' => 'Textiles',
            'weight_kg' => 200,
            'volume_cbm' => 2,
            'expected_arrival_at' => now()->addDays(3)->toDateTimeString(),
        ]);
        $shipmentId = $createRes->json('data.id');

        // Cannot jump directly from CREATED to DELIVERED
        $this->actingAs($this->operator, 'sanctum')
            ->postJson("/api/shipments/{$shipmentId}/tracking", [
                'status' => Shipment::STATUS_DELIVERED,
                'location_id' => $this->destination->id,
                'description' => 'Invalid jump',
            ])->assertStatus(422);

        // Valid transition: CREATED -> BOOKED -> PICKED_UP -> IN_TRANSIT -> DELIVERED
        foreach ([
            Shipment::STATUS_BOOKED,
            Shipment::STATUS_PICKED_UP,
            Shipment::STATUS_IN_TRANSIT,
            Shipment::STATUS_DELIVERED,
        ] as $idx => $status) {
            $this->actingAs($this->operator, 'sanctum')
                ->postJson("/api/shipments/{$shipmentId}/tracking", [
                    'status' => $status,
                    'location_id' => $this->destination->id,
                    'description' => "Moved to {$status}",
                    'occurred_at' => now()->addMinutes($idx + 1)->toDateTimeString(),
                ])->assertStatus(201);
        }

        // Terminal status DELIVERED cannot revert to BOOKED
        $this->actingAs($this->operator, 'sanctum')
            ->postJson("/api/shipments/{$shipmentId}/tracking", [
                'status' => Shipment::STATUS_BOOKED,
                'location_id' => $this->origin->id,
                'description' => 'Invalid revert',
                'occurred_at' => now()->addMinutes(10)->toDateTimeString(),
            ])->assertStatus(422);
    }
}
