<?php

namespace App\Domains\Orders\Services;

use App\Domains\Orders\Enums\OrderEventType;
use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Repositories\OrderEventRepository;
use App\Domains\Orders\Repositories\OrderRepository;
use App\Models\User;
use App\Shared\Exceptions\ApiException;

/**
 * What the Packages module does to an order. There is no endpoint for it here, because an order
 * is never packed without a package. Everything that changes needs a transaction of the caller.
 */
class PackingService
{
    public function __construct(
        private readonly OrderRepository $orders,
        private readonly OrderEventRepository $events,
        private readonly OrderAccess $access,
    ) {}

    /** @param bool $lock Only inside a transaction: the row stays locked until it ends. */
    public function packable(string $id, bool $lock = false): Order
    {
        $order = $lock ? $this->orders->lockOrFail($id) : $this->orders->findOrFail($id);

        if ($order->status !== OrderStatus::Dispensing) {
            throw $this->access->wrongStatus($order);
        }

        if (! $order->isDispensed()) {
            throw new ApiException('Finish dispensing before you pack this order.', 409, errorCode: 'NOT_DISPENSED');
        }

        return $order;
    }

    /** @param Order $order From packable(), with the lock. */
    public function pack(Order $order, User $user): void
    {
        $order->forceFill(['status' => OrderStatus::Packed]);
        $this->access->save($order);
        $this->events->record($order, OrderEventType::Packed, $user);
    }

    /** An order that is packed and has not left yet. */
    public function lockPacked(string $id): Order
    {
        $order = $this->orders->lockOrFail($id);

        return $order->status === OrderStatus::Packed ? $order : throw $this->access->wrongStatus($order);
    }

    public function recordNewBarcode(Order $order, string $old, string $new, User $user): void
    {
        $this->events->record($order, OrderEventType::BarcodeChanged, $user, ['barcode' => [$old, $new]]);
    }
}
