<?php

namespace App\Domains\DeliveryLists\Enums;

enum DeliveryListEventType: string
{
    case Created = 'created';
    case DeliveriesAdded = 'deliveries_added';
    case DeliveryRemoved = 'delivery_removed';
}
