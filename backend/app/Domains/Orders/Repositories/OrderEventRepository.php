<?php

namespace App\Domains\Orders\Repositories;

use App\Domains\Orders\Enums\OrderEventType;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Models\OrderEvent;
use App\Models\User;

class OrderEventRepository
{
    /** @param array<string, mixed> $details Never an NHS number. */
    public function record(Order $order, OrderEventType $event, User $user, array $details = []): void
    {
        (new OrderEvent)->forceFill([
            'order_id' => $order->id,
            'event' => $event,
            'details' => $details === [] ? null : $details,
            'done_by' => $user->id,
        ])->save();
    }
}
