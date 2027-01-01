<?php

namespace App\Domains\Packages\Resources;

use App\Domains\Deliveries\Models\DeliveryRequest;
use App\Domains\Orders\Enums\OrderEventType;
use App\Domains\Orders\Models\OrderEvent;
use App\Domains\Orders\Models\OrderItem;
use App\Domains\Packages\Enums\PackageStatus;
use App\Domains\Packages\Models\Package;
use App\Domains\Patients\Support\NhsNumber;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Package */
class PackageResource extends JsonResource
{
    public function __construct(Package $package, private readonly ?DeliveryRequest $delivery)
    {
        parent::__construct($package);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $order = $this->order;
        $patient = $order->currentPatient();

        return [
            'id' => $this->id,
            'package_code' => $this->package_code,
            'status' => PackageStatus::of($order->status)->value,
            'barcode' => $this->barcode,
            'ready_at' => $this->ready_at->toIso8601String(),
            'packed_by' => $this->packedBy->full_name,
            'patient' => [
                ...$patient->only(['id', 'patient_code', 'full_name', 'mobile']),
                'nhs_number' => NhsNumber::for($request, $patient->nhs_number),
            ],
            'order' => $order->only(['id', 'order_code', 'rxweb_order_ref']),
            'medicines' => $order->items->map(fn (OrderItem $item) => [
                'id' => $item->id,
                'label' => $item->label(),
                'quantity_label' => $item->quantityLabel(),
            ]),
            'delivery' => $this->delivery === null ? null : [
                ...$this->delivery->only(['id', 'request_code', 'delivery_date']),
                'status' => $this->delivery->status->value,
            ],
            'events' => $order->events->map(fn (OrderEvent $event) => [
                'event' => $event->event->value,
                'done_by' => $event->doneBy?->full_name,
                'created_at' => $event->created_at->toIso8601String(),
                // What was on the package before.
                ...$event->event === OrderEventType::BarcodeChanged ? ['old_barcode' => $event->details['barcode'][0]] : [],
            ]),
            'next_reminder_on' => $request->user()->can('reminders.view') ? $order->nextReminderOn() : null,
        ];
    }
}
