<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ExceptionService
{
    public function __construct(
        private readonly EtaService $etaService,
        private readonly AuditService $auditService,
        private readonly NotificationService $notificationService,
    ) {}

    public function reportException(Shipment $shipment, array $data, User $actor): ShipmentException
    {
        return DB::transaction(function () use ($shipment, $data, $actor) {
            $detectedAt = isset($data['detected_at']) ? now()->parse($data['detected_at']) : now();

            $exception = ShipmentException::create([
                'shipment_id' => $shipment->id,
                'exception_type' => $data['exception_type'],
                'severity' => $data['severity'] ?? 'MEDIUM',
                'status' => ShipmentException::STATUS_OPEN,
                'title' => $data['title'],
                'description' => $data['description'],
                'detected_at' => $detectedAt,
                'reported_by' => $actor->id,
            ]);

            $latestEvent = $shipment->latestTrackingEvent;
            TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'event_type' => TrackingEvent::TYPE_EXCEPTION,
                'status' => $shipment->current_status,
                'location_name' => $latestEvent?->location_name ?? $shipment->origin->name,
                'location_id' => $latestEvent?->location_id ?? $shipment->origin_location_id,
                'latitude' => $latestEvent?->latitude ?? $shipment->origin->latitude,
                'longitude' => $latestEvent?->longitude ?? $shipment->origin->longitude,
                'description' => "Exception [{$exception->exception_type}]: {$exception->title} — {$exception->description}",
                'occurred_at' => $detectedAt,
                'created_by' => $actor->id,
            ]);

            if (! empty($data['estimated_arrival_at'])) {
                $shipment->estimated_arrival_at = now()->parse($data['estimated_arrival_at']);
                $this->etaService->applyAndSave($shipment);
            }

            $this->auditService->log(
                $actor,
                'EXCEPTION_REPORTED',
                'ShipmentException',
                $exception->id,
                null,
                [
                    'shipment_number' => $shipment->shipment_number,
                    'exception_type' => $exception->exception_type,
                    'severity' => $exception->severity,
                ]
            );

            $this->notificationService->notifyShipmentCustomer(
                $shipment,
                'EXCEPTION',
                "Exception on {$shipment->shipment_number}: {$exception->title}",
                "Severity: {$exception->severity}. {$exception->description}"
            );

            return $exception;
        });
    }

    public function updateExceptionStatus(ShipmentException $exception, array $data, User $actor): ShipmentException
    {
        return DB::transaction(function () use ($exception, $data, $actor) {
            $oldStatus = $exception->status;
            $newStatus = $data['status'];

            $exception->status = $newStatus;
            if (isset($data['resolution_notes'])) {
                $exception->resolution_notes = $data['resolution_notes'];
            }

            if ($newStatus === ShipmentException::STATUS_RESOLVED) {
                $exception->resolved_at = now();
                $exception->resolved_by = $actor->id;
            }

            $exception->save();

            $this->auditService->log(
                $actor,
                $newStatus === ShipmentException::STATUS_RESOLVED ? 'EXCEPTION_RESOLVED' : 'EXCEPTION_UPDATED',
                'ShipmentException',
                $exception->id,
                ['status' => $oldStatus],
                ['status' => $newStatus, 'resolution_notes' => $exception->resolution_notes]
            );

            if ($newStatus === ShipmentException::STATUS_RESOLVED) {
                $this->notificationService->notifyShipmentCustomer(
                    $exception->shipment,
                    'EXCEPTION_RESOLVED',
                    "Exception Resolved on {$exception->shipment->shipment_number}",
                    "The {$exception->exception_type} issue ({$exception->title}) has been marked RESOLVED."
                );
            }

            return $exception->fresh(['shipment', 'reporter', 'resolver']);
        });
    }
}
