<?php

namespace App\Domains\Packages\Enums;

use App\Domains\Orders\Enums\OrderStatus;

/** Worked out from the order, never saved. Only for orders whose dispensing is finished. */
enum PackageStatus: string
{
    case ToPack = 'to_pack';
    case Ready = 'ready';
    case OutForDelivery = 'out_for_delivery';
    case Failed = 'failed';
    case Delivered = 'delivered';

    public static function of(OrderStatus $status): self
    {
        foreach (self::cases() as $case) {
            if ($case->orderStatus() === $status) {
                return $case;
            }
        }

        throw new \UnexpectedValueException("An order with the status {$status->value} has no package.");
    }

    public function orderStatus(): OrderStatus
    {
        return match ($this) {
            self::ToPack => OrderStatus::Dispensing,
            self::Ready => OrderStatus::Packed,
            self::OutForDelivery => OrderStatus::OutForDelivery,
            self::Failed => OrderStatus::Failed,
            self::Delivered => OrderStatus::Delivered,
        };
    }
}
