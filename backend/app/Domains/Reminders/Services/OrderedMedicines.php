<?php

namespace App\Domains\Reminders\Services;

use App\Domains\GpRequests\Services\RequestLookup;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Services\OrderLookup;
use App\Domains\Reminders\Models\Reminder;
use Carbon\CarbonInterface;

/** REM-18: which medicines of a supply the patient has already ordered again. */
class OrderedMedicines
{
    public function __construct(
        private readonly OrderLookup $orders,
        private readonly RequestLookup $requests,
    ) {}

    /** @return array{keys: list<string>, order_id: ?string, gp_request_id: ?string} */
    public function of(Reminder $reminder): array
    {
        return $this->find(
            $reminder->patient->recordIds(),
            $reminder->medicines->pluck('medicine_key')->all(),
            $reminder->order,
            $reminder->created_at,
        );
    }

    /**
     * @param  list<string>  $patientIds
     * @param  list<string>  $medicineKeys
     * @param  ?Order  $own  The order of this supply. It and its GP request never count: that would
     *                       stop every reminder.
     * @param  CarbonInterface  $since  Used when there is no such order.
     * @return array{keys: list<string>, order_id: ?string, gp_request_id: ?string}
     */
    public function find(array $patientIds, array $medicineKeys, ?Order $own, CarbonInterface $since): array
    {
        $orders = $this->orders->newerWith($patientIds, $medicineKeys, $own, $since);
        $requests = $this->requests->openWith($patientIds, $medicineKeys, $own?->gp_request_id, $own?->created_at ?? $since);

        return [
            'keys' => array_values(array_unique([...array_keys($orders), ...array_keys($requests)])),
            'order_id' => array_values($orders)[0] ?? null,
            'gp_request_id' => array_values($requests)[0] ?? null,
        ];
    }
}
