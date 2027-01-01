<?php

namespace App\Domains\Orders\Repositories;

use App\Domains\ActivityLogs\Enums\ActivityAction;
use App\Domains\ActivityLogs\Services\ActivityRecorder;
use App\Domains\ActivityLogs\Support\ActivityRecord;
use App\Domains\Orders\Enums\OrderEventType;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Models\OrderEvent;
use App\Models\User;

class OrderEventRepository
{
    public function __construct(private readonly ActivityRecorder $activity) {}

    /** @param array<string, mixed> $details Never an NHS number. */
    public function record(Order $order, OrderEventType $event, User $user, array $details = []): void
    {
        (new OrderEvent)->forceFill([
            'order_id' => $order->id,
            'event' => $event,
            'details' => $details === [] ? null : $details,
            'done_by' => $user->id,
        ])->save();

        $action = match ($event) {
            OrderEventType::Received => ActivityAction::OrdersEntered,
            OrderEventType::Edited => ActivityAction::OrdersChanged,
            OrderEventType::DispensingStarted => ActivityAction::OrdersDispensingStarted,
            OrderEventType::DispensingFinished => ActivityAction::OrdersDispensingFinished,
            // Packages and the delivery request have the entry of these.
            OrderEventType::Packed, OrderEventType::BarcodeChanged,
            OrderEventType::DeliveryFailed, OrderEventType::DeliveryRescheduled => null,
        };

        if ($action !== null) {
            $this->activity->record(
                $action,
                $user,
                new ActivityRecord($order->order_code, 'order', $order->id),
                $event === OrderEventType::Edited ? $details : [],
            );
        }
    }
}
