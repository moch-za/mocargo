<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\Shipment;
use App\Models\User;

class NotificationService
{
    public function notifyUser(
        User $user,
        string $type,
        string $title,
        string $message,
        ?Shipment $shipment = null
    ): Notification {
        return Notification::create([
            'user_id' => $user->id,
            'shipment_id' => $shipment?->id,
            'type' => $type,
            'title' => $title,
            'message' => $message,
        ]);
    }

    public function notifyShipmentCustomer(
        Shipment $shipment,
        string $type,
        string $title,
        string $message
    ): ?Notification {
        $customer = $shipment->customer;
        if (! $customer) {
            return null;
        }

        return $this->notifyUser($customer, $type, $title, $message, $shipment);
    }
}
