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
use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Services\DeliveryProgressService;
use App\Domains\Orders\Services\OrderLookup;
use App\Domains\Packages\Services\PackageLookup;
use App\Domains\Patients\Models\Patient;
use App\Domains\Patients\Services\PatientService;
use App\Models\User;
use App\Shared\Exceptions\ApiException;
use App\Shared\Support\NumberSequence;
use App\Shared\Support\UkDate;
use Illuminate\Database\Eloquent\Collection;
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
        private readonly DeliveryProgressService $progress,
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
            $fields = $this->fields($input);

            // A same-day delivery that failed and was rescheduled keeps its later date.
            if ($delivery->delivery_type === DeliveryType::SameDay && $fields['delivery_type'] === DeliveryType::SameDay->value
                && $delivery->delivery_date > UkDate::today()) {
                unset($fields['delivery_date']);
            }

            $delivery->forceFill($fields);

            // Otherwise a changed address of the patient would look like a change here.
            if ($delivery->isDirty(['address', 'postcode'])) {
                $delivery->forceFill(['patient_address_id' => $this->savedAddressId($delivery->currentPatient(), $input)]);
            }

            $changes = $this->changes($delivery);

            if ($changes !== []) {
                // It does not fit its list and time slot any more.
                if ($delivery->isDirty(['delivery_type', 'delivery_date'])) {
                    $delivery->forceFill(['delivery_list_id' => null, 'slot_from' => null, 'slot_to' => null]);
                }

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
                'delivery_list_id' => null,
            ]);
            $this->save($delivery);
            $this->events->record($delivery, DeliveryEventType::Cancelled, $user);

            return $delivery;
        });
    }

    /** Call inside a transaction: the request stays locked until it ends. */
    public function lock(string $id): DeliveryRequest
    {
        return $this->deliveries->lockOrFail($id);
    }

    public function lockAssigned(string $id, int $version): DeliveryRequest
    {
        return $this->lockIn(DeliveryStatus::RiderAssigned, $id, $version);
    }

    /**
     * @param  array<string, int>  $versions  Request ID => the version the person saw.
     * @return Collection<int, DeliveryRequest>
     */
    public function lockForRider(array $versions): Collection
    {
        $found = $this->deliveries->lockMany(array_keys($versions));

        if ($found->count() !== count($versions)) {
            throw ValidationException::withMessages(['deliveries' => 'Choose the deliveries again.']);
        }

        foreach ($found as $delivery) {
            if ($delivery->status !== DeliveryStatus::Scheduled) {
                throw new ApiException(
                    "{$delivery->request_code} cannot be assigned. It is now: {$delivery->status->label()}. Nothing is assigned.",
                    409,
                    errorCode: 'WRONG_STATUS',
                );
            }

            if ($delivery->version !== $versions[$delivery->id]) {
                throw new ApiException(
                    "{$delivery->request_code} was changed by someone else. Nothing is assigned. Reload the page to see the latest details.",
                    409,
                    errorCode: 'VERSION_CONFLICT',
                );
            }
        }

        return $found;
    }

    /** The order stays packed until the rider picks it up. */
    public function assign(DeliveryRequest $delivery, string $from, string $to, string $assignmentId, User $user): void
    {
        $this->moveTo(DeliveryStatus::RiderAssigned, $delivery, ['slot_from' => "{$from}:00", 'slot_to' => "{$to}:00"]);
        $this->events->record($delivery, DeliveryEventType::RiderAssigned, $user, ['assignment_id' => $assignmentId]);
    }

    /** Also a new version, so that somebody who saw the old rider gets a message. */
    public function reassigned(DeliveryRequest $delivery, string $assignmentId, User $user): void
    {
        $this->save($delivery);
        $this->events->record($delivery, DeliveryEventType::Reassigned, $user, ['assignment_id' => $assignmentId]);
    }

    public function unassignForDate(DeliveryRequest $delivery, string $date, string $assignmentId, User $user): DeliveryRequest
    {
        $details = ['assignment_id' => $assignmentId, 'delivery_date' => [$delivery->delivery_date, $date]];
        $this->moveTo(DeliveryStatus::Scheduled, $delivery, [
            'delivery_date' => $date,
            'slot_from' => null,
            'slot_to' => null,
            'delivery_list_id' => null,
        ]);
        $this->events->record($delivery, DeliveryEventType::Unassigned, $user, $details);

        return $delivery;
    }

    /** It keeps its slot and list: only the rider is missing. */
    public function cancelledByRider(DeliveryRequest $delivery, string $assignmentId, User $rider): void
    {
        $this->refuseUnless(DeliveryStatus::RiderAssigned, $delivery);
        $this->moveTo(DeliveryStatus::Scheduled, $delivery);
        $this->events->record($delivery, DeliveryEventType::RiderCancelled, $rider, ['assignment_id' => $assignmentId]);
    }

    /** @return Collection<int, DeliveryRequest> */
    public function outForDelivery(int $limit): Collection
    {
        return $this->deliveries->outForDelivery($limit);
    }

    /**
     * For a step that moves the request and its order. The order is locked first, as everywhere.
     *
     * @param  ?int  $version  The version the person saw. Null when a rider does it.
     */
    public function lockWithOrder(string $id, ?int $version): DeliveryRequest
    {
        // The order of a request never changes, so it can be read before the lock.
        $order = $this->progress->lock($this->deliveries->orderIdOrFail($id));
        $delivery = $this->lock($id);

        if ($version !== null && $delivery->version !== $version) {
            throw $this->versionConflict();
        }

        return $delivery->setRelation('order', $order);
    }

    /** @param DeliveryRequest $delivery From lockWithOrder(), as in the steps below. */
    public function refuseUnlessOut(DeliveryRequest $delivery): void
    {
        $this->refuseUnless(DeliveryStatus::OutForDelivery, $delivery);
    }

    /** The assignment stays: the rider still has the package. */
    public function failed(DeliveryRequest $delivery, string $failureId, User $user): void
    {
        $this->refuseUnlessOut($delivery);
        $this->moveTo(DeliveryStatus::Failed, $delivery);
        $this->events->record($delivery, DeliveryEventType::Failed, $user, ['failure_id' => $failureId]);
        $this->progress->failed($delivery->order, $delivery->request_code, $user);
    }

    /**
     * The same request goes out again. Its type stays, also for a same-day delivery with a later date.
     *
     * @param  array<string, mixed>  $fields  The new date, slot, address, postcode and note.
     */
    public function rescheduled(DeliveryRequest $delivery, array $fields, string $failureId, string $assignmentId, User $user): void
    {
        if (! in_array($delivery->status, [DeliveryStatus::Failed, DeliveryStatus::Returned], true)) {
            $this->refuseUnless(DeliveryStatus::Failed, $delivery);
        }

        $details = [
            'failure_id' => $failureId,
            'assignment_id' => $assignmentId,
            'delivery_date' => [$delivery->delivery_date, $fields['delivery_date']],
        ];
        $address = Arr::only($fields, ['address', 'postcode']);

        if (Arr::only($delivery->getAttributes(), ['address', 'postcode']) != $address) {
            $fields['patient_address_id'] = $this->savedAddressId($delivery->currentPatient(), $address);
        }

        $this->moveTo(DeliveryStatus::RiderAssigned, $delivery, [...$fields, 'delivery_list_id' => null]);
        $this->events->record($delivery, DeliveryEventType::Rescheduled, $user, $details);
        $this->progress->packedAgain($delivery->order, $delivery->request_code, $user);
    }

    /** It stays failed until staff have the package. */
    public function returnStarted(DeliveryRequest $delivery, string $returnId, User $user): void
    {
        $this->refuseUnless(DeliveryStatus::Failed, $delivery);
        $this->save($delivery);
        $this->events->record($delivery, DeliveryEventType::ReturnStarted, $user, ['return_id' => $returnId]);
    }

    public function broughtBack(DeliveryRequest $delivery, string $returnId, User $rider): void
    {
        $this->refuseUnless(DeliveryStatus::Failed, $delivery);
        $this->events->record($delivery, DeliveryEventType::BroughtBack, $rider, ['return_id' => $returnId]);
    }

    /** The order stays failed until the delivery is rescheduled: the patient does not have the medicine. */
    public function returned(DeliveryRequest $delivery, string $returnId, User $user): void
    {
        $this->refuseUnless(DeliveryStatus::Failed, $delivery);
        $this->moveTo(DeliveryStatus::Returned, $delivery);
        $this->events->record($delivery, DeliveryEventType::Returned, $user, ['return_id' => $returnId]);
    }

    /**
     * Locks the chosen requests and refuses all of them if one does not fit the list.
     *
     * @param  list<string>  $ids
     * @return Collection<int, DeliveryRequest>
     */
    public function lockForList(array $ids, DeliveryType $type, string $date): Collection
    {
        $found = $this->deliveries->lockMany($ids);

        if ($found->count() !== count($ids)) {
            throw ValidationException::withMessages(['delivery_ids' => 'Choose again.']);
        }

        $packages = $this->packages->forOrders($found->pluck('order_id')->all());
        $wrong = $found->reject(fn (DeliveryRequest $delivery) => $delivery->status === DeliveryStatus::Scheduled
            && $delivery->delivery_list_id === null
            && $delivery->delivery_type === $type
            && $delivery->delivery_date === $date
            && $packages->has($delivery->order_id));

        if ($wrong->isNotEmpty()) {
            throw ValidationException::withMessages([
                'delivery_ids' => $wrong->pluck('request_code')->join(', ').' can no longer be added. Choose again.',
            ]);
        }

        return $found;
    }

    /** @return Collection<int, DeliveryRequest> Call inside a transaction, after locking the list. */
    public function lockOfList(string $listId): Collection
    {
        return $this->deliveries->lockOfList($listId);
    }

    public function addToList(DeliveryRequest $delivery, string $listId, User $user): void
    {
        $this->deliveries->setList($delivery, $listId);
        $this->events->record($delivery, DeliveryEventType::Listed, $user, ['delivery_list_id' => $listId]);
    }

    public function removeFromList(DeliveryRequest $delivery, User $user): void
    {
        $this->refuseUnless(DeliveryStatus::Scheduled, $delivery);
        $listId = $delivery->delivery_list_id;
        $this->deliveries->setList($delivery, null);
        $this->events->record($delivery, DeliveryEventType::Unlisted, $user, ['delivery_list_id' => $listId]);
    }

    /** @param array<string, mixed> $attributes */
    private function moveTo(DeliveryStatus $status, DeliveryRequest $delivery, array $attributes = []): void
    {
        $delivery->forceFill([...$attributes, 'status' => $status, 'status_changed_at' => now()]);
        $this->save($delivery);
    }

    private function lockScheduled(string $id, int $version): DeliveryRequest
    {
        return $this->lockIn(DeliveryStatus::Scheduled, $id, $version);
    }

    private function refuseUnless(DeliveryStatus $status, DeliveryRequest $delivery): void
    {
        if ($delivery->status !== $status) {
            throw new ApiException(
                "This is not possible any more. The delivery is now: {$delivery->status->label()}.",
                409,
                errorCode: 'WRONG_STATUS',
            );
        }
    }

    private function lockIn(DeliveryStatus $status, string $id, int $version): DeliveryRequest
    {
        $delivery = $this->lock($id);
        $this->refuseUnless($status, $delivery);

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
            $order->status === OrderStatus::Failed => ['order_id' => $this->alreadyFailed($order)],
            $order->status->isReadyForDelivery() && $this->packages->existsForOrder($order->id) => [],
            default => ['order_id' => 'Pack this order before you create a delivery request.'],
        };
    }

    private function alreadyOpen(DeliveryRequest $delivery): string
    {
        return "This order already has an open delivery request: {$delivery->request_code}.";
    }

    /** A second request would send a second rider for one package. */
    private function alreadyFailed(Order $order): string
    {
        $code = $this->deliveries->newestForOrders([$order->id])->first()?->request_code;

        return "This order has a failed delivery: {$code}. Reschedule that one.";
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
