<?php

namespace App\Domains\Deliveries\Resources;

use App\Domains\Deliveries\Models\DeliveryRequest;
use App\Domains\Deliveries\Services\DeliveryDates;
use App\Domains\Deliveries\Support\DeliveryForm;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Models\OrderItem;
use App\Domains\Patients\Models\PatientAddress;
use App\Domains\Patients\Support\NhsNumber;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin DeliveryForm */
class DeliveryFormResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $seesMedicines = $request->user()->can('orders.view');

        return [
            'patient' => [
                ...$this->patient->only(['id', 'patient_code', 'full_name', 'mobile', 'delivery_note']),
                'nhs_number' => NhsNumber::for($request, $this->patient->nhs_number),
                'status' => $this->patient->status->value,
            ],
            'addresses' => $this->patient->addresses->map(
                fn (PatientAddress $address) => $address->only(['id', 'address', 'postcode', 'label', 'is_primary']),
            ),
            'orders' => $this->orders->map(fn (Order $order) => [
                'id' => $order->id,
                'order_code' => $order->order_code,
                'rxweb_order_ref' => $order->rxweb_order_ref,
                'package_code' => $this->packages[$order->id]->package_code,
                'entered_at' => $order->created_at->toIso8601String(),
                'medicines' => $seesMedicines ? $order->items->map(fn (OrderItem $item) => $item->label()) : [],
            ]),
            // Tells "No order yet" from "No order is packed yet".
            'has_orders' => $this->hasOrders,
            'open_deliveries' => $this->openDeliveries->map(fn (DeliveryRequest $delivery) => [
                'id' => $delivery->id,
                'request_code' => $delivery->request_code,
                'status' => $delivery->status->value,
            ]),
            'dates' => [
                'first' => DeliveryDates::first(),
                'last' => DeliveryDates::last(),
                'normal' => DeliveryDates::proposedForNormal(),
            ],
        ];
    }
}
