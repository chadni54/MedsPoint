<?php

namespace App\Domains\Packages\Enums;

/** The tabs of the list. Every status is in one of them, so the counts add up to All. */
enum PackageTab: string
{
    case ToPack = 'to_pack';
    case Ready = 'ready';
    case OutForDelivery = 'out_for_delivery';
    case Delivered = 'delivered';

    /** @return list<PackageStatus> */
    public function statuses(): array
    {
        return match ($this) {
            self::ToPack => [PackageStatus::ToPack],
            self::Ready => [PackageStatus::Ready],
            // A failed delivery is still open, as in the tabs of the orders.
            self::OutForDelivery => [PackageStatus::OutForDelivery, PackageStatus::Failed],
            self::Delivered => [PackageStatus::Delivered],
        };
    }
}
