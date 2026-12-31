<?php

namespace App\Domains\Orders\Services;

use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Repositories\OrderRepository;
use App\Shared\Exceptions\ApiException;

/** How a change to an order ends, and the refusals that the services share. */
class OrderAccess
{
    /**
     * Saving an order and finishing another one lock the same medicines, so MySQL can stop one
     * of them. It is then tried again.
     */
    public const TRIES = 3;

    public function __construct(private readonly OrderRepository $orders) {}

    public function save(Order $order): void
    {
        if (! $this->orders->saveNextVersion($order)) {
            throw $this->versionConflict();
        }
    }

    public function versionConflict(): ApiException
    {
        return new ApiException(
            'This order was changed by someone else. Reload the page to see the latest details.',
            409,
            errorCode: 'VERSION_CONFLICT',
        );
    }

    public function wrongStatus(Order $order): ApiException
    {
        $state = $order->isDispensed() && $order->status === OrderStatus::Dispensing
            ? 'Dispensing is already finished.'
            : "The order is now: {$order->status->label()}.";

        return new ApiException("This is not possible any more. {$state}", 409, errorCode: 'WRONG_STATUS');
    }

    /** @param list<array{medicine: string, needed: int, in_stock: int}> $shortages */
    public function notEnoughStock(array $shortages): ApiException
    {
        $list = array_map(fn (array $row) => "{$row['medicine']}: {$row['needed']} needed, {$row['in_stock']} in stock", $shortages);

        return new ApiException(implode('. ', $list), 409, ['shortages' => $shortages], errorCode: 'NOT_ENOUGH_STOCK');
    }
}
