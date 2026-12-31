<?php

namespace App\Domains\Orders\Exceptions;

use App\Domains\Orders\Models\Order;
use App\Shared\Exceptions\ApiException;

/** OR-21: names the other order, so that staff can open it. */
class RxwebReferenceUsed extends ApiException
{
    /** @param array<string, list<string>> $otherErrors Problems with other fields, shown together. */
    public function __construct(Order $order, array $otherErrors = [])
    {
        parent::__construct('Validation Failed', 422, [
            ...$otherErrors,
            'rxweb_order_ref' => ["Already used in {$order->order_code}, {$order->currentPatient()->full_name}"],
            'used_in' => ['id' => $order->id, 'order_code' => $order->order_code],
        ], errorCode: 'RXWEB_REF_USED');
    }
}
