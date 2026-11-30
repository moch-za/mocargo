<?php

namespace App\Services;

use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TrackingService
{
    public function __construct(
        private readonly ShipmentService $shipmentService,
        private readonly EtaService $etaService,
        private readonly AuditService $auditService,
        private readonly NotificationService $notificationService,
    ) {}

    public function addTrackingEvent(Shipment $shipment, array $data, User $actor): TrackingEvent
    {
        return DB::transaction(function () use ($shipment, $data, $actor) {
            $occurredAt = isset($data['occurred_at']) ? Carbon::parse($data['occurred_at']) : now();

            // Validate chronological integrity against the latest tracking event
            $latestEvent = $shipment->trackingEvents()->reorder('occurred_at', 'desc')->orderByDesc('id')->first();
            if ($latestEvent && $occurredAt->lt($latestEvent->occurred_at)) {
                throw ValidationException::withMessages([
                    'occurred_at' => sprintf(
                        'Tracking event timestamp (%s) cannot be earlier than the latest recorded event (%s).',
                        $occurredAt->toDateTimeString(),
                        $latestEvent->occurred_at->toDateTimeString()
                    ),
                ]);
            }

            $newStatus = $data['status'] ?? $shipment->current_status;
            $oldStatus = $shipment->current_status;

            if ($newStatus !== $oldStatus) {
                $this->shipmentService->assertValidTransition($oldStatus, $newStatus);
            } elseif ($shipment->isTerminal() && ($data['event_type'] ?? TrackingEvent::TYPE_STATUS_UPDATE) === TrackingEvent::TYPE_STATUS_UPDATE) {
                throw ValidationException::withMessages([
                    'status' => "Shipment {$shipment->shipment_number} is in terminal status {$oldStatus} and cannot accept new status updates.",
                ]);
            }

            $location = ! empty($data['location_id']) ? Location::find($data['location_id']) : null;
            $locationName = $data['location_name'] ?? $location?->name ?? 'In Transit Checkpoint';
            $lat = $data['latitude'] ?? $location?->latitude;
            $lng = $data['longitude'] ?? $location?->longitude;

            // Append-only historical tracking event
            $event = TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'event_type' => $data['event_type'] ?? TrackingEvent::TYPE_STATUS_UPDATE,
                'status' => $newStatus,
                'location_name' => $locationName,
                'location_id' => $location?->id,
                'latitude' => $lat,
                'longitude' => $lng,
                'description' => $data['description'],
                'occurred_at' => $occurredAt,
                'created_by' => $actor->id,
            ]);

            if (! empty($data['estimated_arrival_at'])) {
                $shipment->estimated_arrival_at = Carbon::parse($data['estimated_arrival_at']);
            }

            if ($newStatus !== $oldStatus) {
                $shipment->current_status = $newStatus;
                if ($newStatus === Shipment::STATUS_DELIVERED) {
                    $shipment->actual_arrival_at = $occurredAt;
                }
            }

            $this->etaService->applyAndSave($shipment);

            $this->auditService->log(
                $actor,
                $newStatus !== $oldStatus ? 'STATUS_TRANSITION' : 'TRACKING_EVENT_ADDED',
                'Shipment',
                $shipment->id,
                ['status' => $oldStatus],
                ['status' => $newStatus, 'location' => $locationName, 'event_id' => $event->id]
            );

            $this->notificationService->notifyShipmentCustomer(
                $shipment,
                $newStatus === Shipment::STATUS_DELIVERED ? 'DELIVERED' : 'TRACKING_UPDATE',
                "Update on {$shipment->shipment_number}: {$newStatus}",
                "{$locationName}: {$data['description']}"
            );

            return $event->load(['location', 'creator']);
        });
    }
}
