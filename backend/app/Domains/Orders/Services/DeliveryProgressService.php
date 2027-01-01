<?php

namespace App\Domains\Orders\Services;

use App\Domains\Orders\Enums\OrderEventType;
use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Repositories\OrderEventRepository;
use App\Domains\Orders\Repositories\OrderRepository;
use App\Models\User;

/** What the Deliveries module does to an order. Everything needs a transaction of the caller. */
class DeliveryProgressService
{
    public function __construct(
        private readonly OrderRepository $orders,
        private readonly OrderEventRepository $events,
        private readonly OrderAccess $access,
    ) {}

    /** The row stays locked until the transaction ends. */
    public function lock(string $id): Order
    {
        return $this->orders->lockOrFail($id);
    }

    /** @param Order $order From lock(). */
    public function failed(Order $order, string $requestCode, User $user): void
    {
        $this->move($order, OrderStatus::OutForDelivery, OrderStatus::Failed);
        $this->events->record($order, OrderEventType::DeliveryFailed, $user, ['request_code' => $requestCode]);
    }

    /** @param Order $order From lock(). The package goes out again. */
    public function packedAgain(Order $order, string $requestCode, User $user): void
    {
        $this->move($order, OrderStatus::Failed, OrderStatus::Packed);
        $this->events->record($order, OrderEventType::DeliveryRescheduled, $user, ['request_code' => $requestCode]);
    }

    private function move(Order $order, OrderStatus $from, OrderStatus $to): void
    {
        if ($order->status !== $from) {
            throw $this->access->wrongStatus($order);
        }

        $order->forceFill(['status' => $to]);
        $this->access->save($order);
    }
}
