<?php

namespace App\Domains\Schedule\Services;

use App\Domains\Deliveries\Enums\DeliveryType;
use App\Domains\Deliveries\Models\DeliveryRequest;
use App\Domains\Deliveries\Services\DeliveryService;
use App\Domains\Riders\Services\RiderLookup;
use App\Domains\Schedule\Enums\AssignmentEnd;
use App\Domains\Schedule\Models\DeliveryAssignment;
use App\Domains\Schedule\Repositories\AssignmentRepository;
use App\Models\User;
use App\Shared\Support\UkDate;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Every change locks the rider first and then the requests by ID, so that two changes never block each other. */
class ScheduleService
{
    public function __construct(
        private readonly AssignmentRepository $assignments,
        private readonly DeliveryService $deliveries,
        private readonly RiderLookup $riders,
    ) {}

    /** @return LengthAwarePaginator<int, DeliveryRequest> */
    public function day(string $date, int $page): LengthAwarePaginator
    {
        return $this->assignments->day($date, $page, config('schedule.list.per_page'));
    }

    /** @return Collection<int, DeliveryRequest> */
    public function cancelledByRiders(): Collection
    {
        return $this->assignments->cancelledByRiders();
    }

    /**
     * Active riders, and inactive ones who have deliveries on that day.
     *
     * @return list<array{rider: User, deliveries: array{count: int, from: ?string, to: ?string}}>
     */
    public function riders(string $date): array
    {
        $counts = $this->assignments->countsFor(null, $date);

        return $this->riders->active(array_keys($counts))
            ->map(fn (User $rider) => [
                'rider' => $rider,
                'deliveries' => $counts[$rider->id] ?? ['count' => 0, 'from' => null, 'to' => null],
            ])
            ->values()
            ->all();
    }

    /**
     * All of them or none.
     *
     * @param  array<string, int>  $versions  Request ID => the version the person saw.
     * @return Collection<int, DeliveryRequest>
     */
    public function assign(array $versions, string $from, string $to, string $riderId, User $user): Collection
    {
        return DB::transaction(function () use ($versions, $from, $to, $riderId, $user): Collection {
            $rider = $this->riders->lockAssignable($riderId);
            $found = $this->deliveries->lockForRider($versions);
            $this->refuseDate($found, $to);

            foreach ($found as $delivery) {
                $assignment = $this->assignments->start($delivery, $rider, $user);
                $this->deliveries->assign($delivery, $from, $to, $assignment->id, $user);
                $delivery->setRelation('newestAssignment', $assignment->setRelation('rider', $rider));
            }

            return $found;
        }, attempts: 3);
    }

    /** SCH-21: the date and slot stay the same. */
    public function reassign(string $id, int $version, string $riderId, string $reason, User $user): DeliveryRequest
    {
        return DB::transaction(function () use ($id, $version, $riderId, $reason, $user): DeliveryRequest {
            $rider = $this->riders->lockAssignable($riderId);
            $delivery = $this->deliveries->lockAssigned($id, $version);
            $current = $this->currentOrFail($delivery);

            if ($current->rider_id === $rider->id) {
                throw ValidationException::withMessages(['rider_id' => 'This rider has the delivery already. Choose another one.']);
            }

            $this->assignments->end($current, AssignmentEnd::Reassigned, $user, $reason);
            $assignment = $this->assignments->start($delivery, $rider, $user);
            $this->deliveries->reassigned($delivery, $assignment->id, $user);

            return $delivery->setRelation('newestAssignment', $assignment->setRelation('rider', $rider));
        }, attempts: 3);
    }

    /** SCH-26: the rider may not work on the other day, so staff assign again. */
    public function changeDate(string $id, int $version, string $date, User $user): DeliveryRequest
    {
        return DB::transaction(function () use ($id, $version, $date, $user): DeliveryRequest {
            $delivery = $this->deliveries->lockAssigned($id, $version);

            // After a failed delivery it has another date already.
            if ($delivery->delivery_type === DeliveryType::SameDay && ! $delivery->failures()->exists()) {
                throw ValidationException::withMessages(['delivery_date' => 'A same-day delivery is always today.']);
            }

            if ($delivery->delivery_date === $date) {
                throw ValidationException::withMessages(['delivery_date' => 'Choose another date.']);
            }

            $current = $this->currentOrFail($delivery);
            $this->assignments->end($current, AssignmentEnd::DateChanged, $user);

            return $this->deliveries->unassignForDate($delivery, $date, $current->id, $user);
        }, attempts: 3);
    }

    /**
     * For the rider app, which is not built yet. Only the rider who has the delivery can do it:
     * for everybody else it looks as if it does not exist.
     */
    public function cancelByRider(string $id, string $reason, User $rider): DeliveryRequest
    {
        return DB::transaction(function () use ($id, $reason, $rider): DeliveryRequest {
            $delivery = $this->deliveries->lock($id);
            $current = $this->assignments->lockCurrent($delivery);

            if ($current?->rider_id !== $rider->id) {
                throw (new ModelNotFoundException)->setModel(DeliveryRequest::class, [$id]);
            }

            $this->deliveries->cancelledByRider($delivery, $current->id, $rider);
            $this->assignments->end($current, AssignmentEnd::RiderCancelled, $rider, $reason);

            return $delivery;
        }, attempts: 3);
    }

    /**
     * After a failed delivery. Also for the same rider, so that each attempt has its own assignment.
     * Call inside a transaction, with the rider, the order and the request locked in this order.
     */
    public function startAgain(DeliveryRequest $delivery, DeliveryAssignment $current, User $rider, User $user): DeliveryAssignment
    {
        $this->assignments->end($current, AssignmentEnd::Rescheduled, $user);

        return $this->assignments->start($delivery, $rider, $user)->setRelation('rider', $rider);
    }

    public function refuseEndedSlot(string $date, string $to): void
    {
        if (UkDate::at($date, $to)->isPast()) {
            throw ValidationException::withMessages(['slot_to' => 'Choose a time slot that has not ended.']);
        }
    }

    /** Call inside a transaction, after locking the request. */
    public function currentOrFail(DeliveryRequest $delivery): DeliveryAssignment
    {
        return $this->assignments->lockCurrent($delivery)
            ?? throw (new ModelNotFoundException)->setModel(DeliveryAssignment::class);
    }

    /** @param Collection<int, DeliveryRequest> $deliveries */
    private function refuseDate(Collection $deliveries, string $to): void
    {
        $dates = $deliveries->pluck('delivery_date')->unique();
        $date = $dates->first();

        if ($dates->count() > 1) {
            throw ValidationException::withMessages(['deliveries' => 'Choose deliveries with the same date.']);
        }

        if ($date < UkDate::today()) {
            throw ValidationException::withMessages(['deliveries' => 'The delivery date has passed. Change the date first.']);
        }

        $this->refuseEndedSlot($date, $to);
    }
}
