<?php

namespace App\Domains\Deliveries\Repositories;

use App\Domains\Deliveries\Enums\DeliveryEventType;
use App\Domains\Deliveries\Models\DeliveryRequest;
use App\Domains\Deliveries\Models\DeliveryRequestEvent;
use App\Models\User;

class DeliveryEventRepository
{
    /** @param array<string, mixed> $details Never a name, an address or a note. */
    public function record(DeliveryRequest $delivery, DeliveryEventType $event, User $user, array $details = []): void
    {
        (new DeliveryRequestEvent)->forceFill([
            'delivery_request_id' => $delivery->id,
            'event' => $event,
            'details' => $details === [] ? null : $details,
            'done_by' => $user->id,
        ])->save();
    }
}
