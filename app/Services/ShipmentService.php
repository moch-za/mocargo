<?php

namespace App\Services;

use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ShipmentService
{
    /**
     * Allowed status transitions enforcing shipment lifecycle business rules.
     */
    public const ALLOWED_TRANSITIONS = [
        Shipment::STATUS_CREATED => [Shipment::STATUS_BOOKED, Shipment::STATUS_CANCELLED],
        Shipment::STATUS_BOOKED => [Shipment::STATUS_PICKED_UP, Shipment::STATUS_CANCELLED],
        Shipment::STATUS_PICKED_UP => [Shipment::STATUS_IN_TRANSIT],
        Shipment::STATUS_IN_TRANSIT => [Shipment::STATUS_DELIVERED],
        Shipment::STATUS_DELIVERED => [],
        Shipment::STATUS_CANCELLED => [],
    ];

    public function __construct(
        private readonly EtaService $etaService,
        private readonly AuditService $auditService,
        private readonly NotificationService $notificationService,
    ) {}

    public function canTransition(string $fromStatus, string $toStatus): bool
    {
        if ($fromStatus === $toStatus) {
            return true;
        }

        $allowed = self::ALLOWED_TRANSITIONS[$fromStatus] ?? [];

        return in_array($toStatus, $allowed, true);
    }

    public function assertValidTransition(string $fromStatus, string $toStatus): void
    {
        if (! $this->canTransition($fromStatus, $toStatus)) {
            throw ValidationException::withMessages([
                'status' => sprintf(
                    'Invalid status transition from %s to %s. Allowed next statuses: %s.',
                    $fromStatus,
                    $toStatus,
                    empty(self::ALLOWED_TRANSITIONS[$fromStatus]) ? 'none (terminal status)' : implode(', ', self::ALLOWED_TRANSITIONS[$fromStatus])
                ),
            ]);
        }
    }

    public function createShipment(array $data, User $actor): Shipment
    {
        return DB::transaction(function () use ($data, $actor) {
            $origin = Location::findOrFail($data['origin_location_id']);

            $shipment = new Shipment([
                'shipment_number' => $data['shipment_number'] ?? $this->generateShipmentNumber(),
                'customer_id' => $data['customer_id'],
                'carrier_id' => $data['carrier_id'],
                'origin_location_id' => $data['origin_location_id'],
                'destination_location_id' => $data['destination_location_id'],
                'cargo_type' => $data['cargo_type'],
                'weight_kg' => $data['weight_kg'] ?? 0,
                'volume_cbm' => $data['volume_cbm'] ?? 0,
                'expected_departure_at' => $data['expected_departure_at'] ?? null,
                'expected_arrival_at' => $data['expected_arrival_at'],
                'estimated_arrival_at' => $data['estimated_arrival_at'] ?? $data['expected_arrival_at'],
                'current_status' => Shipment::STATUS_CREATED,
                'notes' => $data['notes'] ?? null,
                'created_by' => $actor->id,
            ]);

            $metrics = $this->etaService->evaluate($shipment);
            $shipment->fill($metrics);
            $shipment->save();

            if (! empty($data['items']) && is_array($data['items'])) {
                foreach ($data['items'] as $item) {
                    if (empty($item['item_name'])) {
                        continue;
                    }
                    $shipment->items()->create([
                        'item_name' => $item['item_name'],
                        'sku' => $item['sku'] ?? null,
                        'quantity' => $item['quantity'] ?? 1,
                        'weight_kg' => $item['weight_kg'] ?? 0,
                        'volume_cbm' => $item['volume_cbm'] ?? 0,
                        'cargo_category' => $item['cargo_category'] ?? null,
                    ]);
                }
            }

            TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'event_type' => TrackingEvent::TYPE_STATUS_UPDATE,
                'status' => Shipment::STATUS_CREATED,
                'location_name' => $origin->name,
                'location_id' => $origin->id,
                'latitude' => $origin->latitude,
                'longitude' => $origin->longitude,
                'description' => 'Shipment registered in MoCargo.',
                'occurred_at' => now(),
                'created_by' => $actor->id,
            ]);

            $this->auditService->log(
                $actor,
                'SHIPMENT_CREATED',
                'Shipment',
                $shipment->id,
                null,
                ['shipment_number' => $shipment->shipment_number, 'status' => $shipment->current_status]
            );

            $this->notificationService->notifyShipmentCustomer(
                $shipment,
                'SHIPMENT_CREATED',
                "New Shipment {$shipment->shipment_number}",
                "Your shipment {$shipment->shipment_number} has been created and is scheduled to arrive on {$shipment->expected_arrival_at->format('d M Y H:i')}."
            );

            return $shipment->load(['customer', 'carrier', 'origin', 'destination', 'items', 'trackingEvents']);
        });
    }

    public function updateShipment(Shipment $shipment, array $data, User $actor): Shipment
    {
        return DB::transaction(function () use ($shipment, $data, $actor) {
            $oldValues = $shipment->only([
                'carrier_id', 'expected_departure_at', 'expected_arrival_at',
                'estimated_arrival_at', 'cargo_type', 'weight_kg', 'volume_cbm',
            ]);

            if (isset($data['current_status']) && $data['current_status'] !== $shipment->current_status) {
                $this->assertValidTransition($shipment->current_status, $data['current_status']);
            }

            $shipment->fill(collect($data)->only([
                'customer_id',
                'carrier_id',
                'origin_location_id',
                'destination_location_id',
                'cargo_type',
                'weight_kg',
                'volume_cbm',
                'expected_departure_at',
                'expected_arrival_at',
                'estimated_arrival_at',
                'notes',
            ])->toArray());

            $metrics = $this->etaService->evaluate($shipment);
            $shipment->fill($metrics);
            $shipment->save();

            $this->auditService->log(
                $actor,
                'SHIPMENT_UPDATED',
                'Shipment',
                $shipment->id,
                $oldValues,
                $shipment->only(array_keys($oldValues))
            );

            return $shipment->fresh(['customer', 'carrier', 'origin', 'destination', 'items']);
        });
    }

    public function deleteShipment(Shipment $shipment, User $actor): void
    {
        DB::transaction(function () use ($shipment, $actor) {
            $this->auditService->log(
                $actor,
                'SHIPMENT_DELETED',
                'Shipment',
                $shipment->id,
                ['shipment_number' => $shipment->shipment_number, 'status' => $shipment->current_status],
                null
            );

            $shipment->delete();
        });
    }

    public function generateShipmentNumber(): string
    {
        $year = now()->format('Y');
        $latestId = (Shipment::withTrashed()->max('id') ?? 0) + 1;

        return sprintf('MCG-%s-%04d', $year, $latestId);
    }
}
