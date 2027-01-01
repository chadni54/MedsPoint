<?php

namespace App\Domains\Deliveries\Services;

use App\Domains\Deliveries\Enums\DeliveryEventType;
use App\Domains\Deliveries\Enums\DeliveryStatus;
use App\Domains\Deliveries\Enums\DeliveryTab;
use App\Domains\Deliveries\Enums\DeliveryType;
use App\Domains\Deliveries\Models\DeliveryRequest;
use App\Domains\Deliveries\Repositories\DeliveryEventRepository;
use App\Domains\Deliveries\Repositories\DeliveryRepository;
use App\Domains\Deliveries\Support\DeliveryFilters;
use App\Domains\Deliveries\Support\DeliveryForm;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Services\OrderLookup;
use App\Domains\Packages\Services\PackageLookup;
use App\Domains\Patients\Models\Patient;
use App\Domains\Patients\Services\PatientService;
use App\Models\User;
use App\Shared\Exceptions\ApiException;
use App\Shared\Support\NumberSequence;
use App\Shared\Support\UkDate;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeliveryService
{
    /** Fields that staff can change while the request is scheduled. */
    private const FIELDS = ['address', 'postcode', 'delivery_type', 'delivery_date', 'neighbour_name', 'neighbour_door', 'note'];

    public function __construct(
        private readonly DeliveryRepository $deliveries,
        private readonly DeliveryEventRepository $events,
        private readonly PatientService $patients,
        private readonly OrderLookup $orders,
        private readonly PackageLookup $packages,
    ) {}

    /** @return LengthAwarePaginator<int, DeliveryRequest> */
    public function search(DeliveryFilters $filters, int $page): LengthAwarePaginator
    {
        return $this->deliveries->page($filters, $this->patientIds($filters), $page, config('deliveries.list.per_page'));
    }

    /** @return array<string, int> Every tab. "all" has the cancelled requests too, so it can be more than the sum. */
    public function tabCounts(DeliveryFilters $filters): array
    {
        $found = $this->deliveries->countByStatus($filters, $this->patientIds($filters));
        $counts = ['all' => array_sum($found)];

        foreach (DeliveryTab::cases() as $tab) {
            $counts[$tab->value] = array_sum(array_map(fn (DeliveryStatus $status) => $found[$status->value] ?? 0, $tab->statuses()));
        }

        return $counts;
    }

    public function details(string $id): DeliveryRequest
    {
        return $this->deliveries->detailsOrFail($id);
    }

    /** Also for an inactive patient, whose open requests can still be edited. */
    public function form(string $patientId): DeliveryForm
    {
        $patient = $this->patients->currentRecord($patientId)->load('addresses');
        $recordIds = $patient->recordIds();
        $open = $this->deliveries->openForPatients($recordIds);
        $ready = $this->orders->readyForDelivery($recordIds)->whereNotIn('id', $open->pluck('order_id'));
        $packages = $this->packages->forOrders($ready->modelKeys());

        return new DeliveryForm(
            $patient,
            $ready->whereIn('id', $packages->keys())->values(),
            $packages,
            $this->orders->existsForPatients($recordIds),
            $open,
        );
    }

    /**
     * The order as the form shows it. create() checks it again, with a lock.
     *
     * @return array<string, string> Field => message.
     */
    public function problems(string $patientId, ?string $orderId): array
    {
        $patient = $this->patients->forNewWork($patientId);

        return $orderId === null ? [] : $this->orderProblems($this->orders->find($orderId, $patient->recordIds()));
    }

    /** @param array<string, mixed> $input Every field of the form. */
    public function create(#[\SensitiveParameter] array $input, User $user): DeliveryRequest
    {
        try {
            return DB::transaction(function () use ($input, $user): DeliveryRequest {
                // DEL-18: refuses an inactive patient, and saves on the main record.
                $patient = $this->patients->forNewWork($input['patient_id']);
                // Locked, so that its status cannot change before the request is saved.
                $order = $this->orders->find($input['order_id'], $patient->recordIds(), lock: true);
                $this->refuse($this->orderProblems($order));
                $number = NumberSequence::next('delivery_requests');

                $delivery = $this->deliveries->create([
                    ...$this->fields($input),
                    'patient_address_id' => $this->savedAddressId($patient, $input),
                    'patient_id' => $patient->id,
                    'order_id' => $order->id,
                    'request_number' => $number,
                    'request_code' => "DR-{$number}",
                    'status' => DeliveryStatus::Scheduled,
                    'status_changed_at' => now(),
                    'created_by' => $user->id,
                ]);
                $this->events->record($delivery, DeliveryEventType::Created, $user);

                return $delivery;
            });
        } catch (UniqueConstraintViolationException $e) {
            $other = $this->deliveries->openForOrder($input['order_id']);

            // Without $e as the previous exception: its message contains the address.
            throw $other === null ? $e : ValidationException::withMessages(['order_id' => $this->alreadyOpen($other)]);
        }
    }

    /**
     * DEL-24: only while it is scheduled. The patient and order stay.
     *
     * @param  int  $version  The version the person started from.
     * @param  array<string, mixed>  $input  Every field.
     */
    public function edit(string $id, int $version, #[\SensitiveParameter] array $input, User $user): DeliveryRequest
    {
        return DB::transaction(function () use ($id, $version, $input, $user): DeliveryRequest {
            $delivery = $this->lockScheduled($id, $version);
            $delivery->forceFill($this->fields($input));

            // Otherwise a changed address of the patient would look like a change here.
            if ($delivery->isDirty(['address', 'postcode'])) {
                $delivery->forceFill(['patient_address_id' => $this->savedAddressId($delivery->currentPatient(), $input)]);
            }

            $changes = $this->changes($delivery);

            if ($changes !== []) {
                $this->save($delivery);
                $this->events->record($delivery, DeliveryEventType::Edited, $user, $changes);
            }

            return $delivery;
        });
    }

    /** DEL-25: the order stays packed, so it can get a new request. */
    public function cancel(string $id, int $version, string $reason, User $user): DeliveryRequest
    {
        return DB::transaction(function () use ($id, $version, $reason, $user): DeliveryRequest {
            $delivery = $this->lockScheduled($id, $version);
            $delivery->forceFill([
                'status' => DeliveryStatus::Cancelled,
                'status_changed_at' => now(),
                'cancel_reason' => $reason,
            ]);
            $this->save($delivery);
            $this->events->record($delivery, DeliveryEventType::Cancelled, $user);

            return $delivery;
        });
    }

    private function lockScheduled(string $id, int $version): DeliveryRequest
    {
        $delivery = $this->deliveries->lockOrFail($id);

        if ($delivery->status !== DeliveryStatus::Scheduled) {
            throw new ApiException(
                "This is not possible any more. The delivery is now: {$delivery->status->label()}.",
                409,
                errorCode: 'WRONG_STATUS',
            );
        }

        if ($delivery->version !== $version) {
            throw $this->versionConflict();
        }

        return $delivery;
    }

    private function save(DeliveryRequest $delivery): void
    {
        if (! $this->deliveries->saveNextVersion($delivery)) {
            throw $this->versionConflict();
        }
    }

    private function versionConflict(): ApiException
    {
        return new ApiException(
            'This delivery request was changed by someone else. Reload the page to see the latest details.',
            409,
            errorCode: 'VERSION_CONFLICT',
        );
    }

    /** @param array<string, string> $problems */
    private function refuse(array $problems): void
    {
        if ($problems !== []) {
            throw ValidationException::withMessages($problems);
        }
    }

    /**
     * @param  ?Order  $order  Null when it does not exist or belongs to another patient. Both get the same answer.
     * @return array<string, string>
     */
    private function orderProblems(?Order $order): array
    {
        if ($order === null) {
            return ['order_id' => 'Select an order.'];
        }

        // First, because an order that is out for delivery has an open request.
        $open = $this->deliveries->openForOrder($order->id);

        return match (true) {
            $open !== null => ['order_id' => $this->alreadyOpen($open)],
            $order->status->isReadyForDelivery() && $this->packages->existsForOrder($order->id) => [],
            default => ['order_id' => 'Pack this order before you create a delivery request.'],
        };
    }

    private function alreadyOpen(DeliveryRequest $delivery): string
    {
        return "This order already has an open delivery request: {$delivery->request_code}.";
    }

    /** @return ?list<string> */
    private function patientIds(DeliveryFilters $filters): ?array
    {
        return $filters->patientId === null ? null : $this->patients->profileIds($filters->patientId);
    }

    /**
     * Only to know where the text came from. Null when staff typed another address.
     *
     * @param  array<string, mixed>  $input
     */
    private function savedAddressId(Patient $patient, array $input): ?string
    {
        return $patient->addresses()->where(Arr::only($input, ['address', 'postcode']))->value('id');
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function fields(array $input): array
    {
        $fields = Arr::only($input, self::FIELDS);

        // DEL-16: whatever date was sent.
        if ($input['delivery_type'] === DeliveryType::SameDay->value) {
            $fields['delivery_date'] = UkDate::today();
        }

        return $fields;
    }

    /**
     * Old and new values only for the type and date. The others are personal details.
     *
     * @return array<string, mixed>
     */
    private function changes(DeliveryRequest $delivery): array
    {
        $changes = [];

        foreach (self::FIELDS as $field) {
            if ($delivery->isDirty($field)) {
                $changes['fields'][] = $field;
            }
        }

        foreach (['delivery_type', 'delivery_date'] as $field) {
            if ($delivery->isDirty($field)) {
                $changes[$field] = [$delivery->getRawOriginal($field), $delivery->getAttributes()[$field]];
            }
        }

        return $changes;
    }
}
