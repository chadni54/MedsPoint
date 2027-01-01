<?php

namespace App\Domains\FailedDeliveries\Services;

use App\Domains\Deliveries\Models\DeliveryRequest;
use App\Domains\Deliveries\Services\DeliveryService;
use App\Domains\FailedDeliveries\Enums\FailureReason;
use App\Domains\FailedDeliveries\Enums\FailureStatus;
use App\Domains\FailedDeliveries\Models\DeliveryFailure;
use App\Domains\FailedDeliveries\Repositories\FailureRepository;
use App\Domains\FailedDeliveries\Support\FailureFilters;
use App\Domains\Returns\Services\ReturnService;
use App\Domains\Riders\Services\RiderLookup;
use App\Domains\Schedule\Models\DeliveryAssignment;
use App\Domains\Schedule\Services\ScheduleService;
use App\Models\User;
use App\Shared\Exceptions\ApiException;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Every change locks the rider, the order, the request and then the attempt, in this order. */
class FailedDeliveryService
{
    public function __construct(
        private readonly FailureRepository $failures,
        private readonly DeliveryService $deliveries,
        private readonly ScheduleService $schedule,
        private readonly RiderLookup $riders,
        private readonly ReturnService $returns,
    ) {}

    /** @return LengthAwarePaginator<int, DeliveryFailure> */
    public function search(FailureFilters $filters, int $page): LengthAwarePaginator
    {
        return $this->failures->page($filters, $page, config('failed_deliveries.list.per_page'));
    }

    /** @return array<string, int> Every tab. They add up to "all". */
    public function tabCounts(FailureFilters $filters): array
    {
        $found = $this->failures->countByStatus($filters);

        return [
            'all' => array_sum($found),
            'needs_review' => $found['needs_review'] ?? 0,
            'rescheduled' => $found['rescheduled'] ?? 0,
            'returning' => $found['returning'] ?? 0,
        ];
    }

    /** @return Collection<int, User> */
    public function riders(): Collection
    {
        return $this->failures->riders();
    }

    public function details(string $id): DeliveryFailure
    {
        return $this->failures->detailsOrFail($id);
    }

    /** @return Collection<int, DeliveryRequest> What staff can record a failure for. */
    public function choices(): Collection
    {
        return $this->deliveries->outForDelivery(config('failed_deliveries.form.max_choices'));
    }

    /** FAIL-15: for a rider who cannot record it in the app. */
    public function record(
        string $deliveryId,
        int $version,
        FailureReason $reason,
        #[\SensitiveParameter] ?string $comment,
        CarbonInterface $attemptedAt,
        User $user,
    ): DeliveryFailure {
        return $this->saving(function () use ($deliveryId, $version, $reason, $comment, $attemptedAt, $user): DeliveryFailure {
            $delivery = $this->deliveries->lockWithOrder($deliveryId, $version);
            $this->deliveries->refuseUnlessOut($delivery);
            $current = $this->schedule->currentOrFail($delivery);

            // While it is out, its status changed when the rider left. The form has no seconds.
            if ($attemptedAt < $delivery->status_changed_at->startOfMinute()) {
                throw ValidationException::withMessages(['attempt_time' => 'The rider had not left yet at this time.']);
            }

            return $this->save($delivery, $current, $reason, $comment, $attemptedAt, $user);
        });
    }

    /**
     * For the rider app, which is not built yet. Only the rider who has the delivery can do it:
     * for everybody else it looks as if it does not exist.
     */
    public function recordByRider(string $deliveryId, FailureReason $reason, #[\SensitiveParameter] ?string $comment, User $rider): DeliveryFailure
    {
        return $this->saving(function () use ($deliveryId, $reason, $comment, $rider): DeliveryFailure {
            $delivery = $this->deliveries->lockWithOrder($deliveryId, null);
            $current = $this->schedule->currentOrFail($delivery);

            if ($current->rider_id !== $rider->id) {
                throw (new ModelNotFoundException)->setModel(DeliveryRequest::class, [$deliveryId]);
            }

            return $this->save($delivery, $current, $reason, $comment, now(), $rider);
        });
    }

    /**
     * @param  int  $version  The version of the request that the person saw.
     * @param  array{delivery_date: string, slot_from: string, slot_to: string, address: string, postcode: string, note: ?string}  $input
     */
    public function reschedule(string $id, int $version, string $riderId, #[\SensitiveParameter] array $input, User $user): DeliveryFailure
    {
        return DB::transaction(function () use ($id, $version, $riderId, $input, $user): DeliveryFailure {
            $rider = $this->riders->lockAssignable($riderId);
            [$delivery, $failure] = $this->lock($id, $version);

            if (! FailureStatus::of($failure)->canBeRescheduled()) {
                throw $this->wrongStatus($failure);
            }

            $current = $this->currentOf($failure, $delivery);
            $this->schedule->refuseEndedSlot($input['delivery_date'], $input['slot_to']);

            $assignment = $this->schedule->startAgain($delivery, $current, $rider, $user);
            $this->deliveries->rescheduled($delivery, [
                ...Arr::only($input, ['delivery_date', 'address', 'postcode', 'note']),
                'slot_from' => "{$input['slot_from']}:00",
                'slot_to' => "{$input['slot_to']}:00",
            ], $failure->id, $assignment->id, $user);
            $this->failures->setRescheduled($failure, $assignment->id, $user);

            return $failure->setRelation('delivery', $delivery);
        }, attempts: 3);
    }

    /** FAIL-33: the request stays failed until staff confirm the return. */
    public function startReturn(string $id, int $version, User $user): DeliveryFailure
    {
        return DB::transaction(function () use ($id, $version, $user): DeliveryFailure {
            [$delivery, $failure] = $this->lock($id, $version);

            if (FailureStatus::of($failure) !== FailureStatus::NeedsReview) {
                throw $this->wrongStatus($failure);
            }

            $this->currentOf($failure, $delivery);
            $return = $this->returns->start($failure, $user);
            $this->deliveries->returnStarted($delivery, $return->id, $user);

            return $failure->setRelation('delivery', $delivery)->setRelation('packageReturn', $return);
        }, attempts: 3);
    }

    /**
     * @param  callable(): DeliveryFailure  $action
     */
    private function saving(callable $action): DeliveryFailure
    {
        try {
            return DB::transaction($action(...), attempts: 3);
        } catch (UniqueConstraintViolationException) {
            // Without the previous exception: its message contains the comment and the address.
            throw new ApiException('This attempt is already recorded.', 409, errorCode: 'WRONG_STATUS');
        }
    }

    private function save(
        DeliveryRequest $delivery,
        DeliveryAssignment $current,
        FailureReason $reason,
        #[\SensitiveParameter] ?string $comment,
        CarbonInterface $attemptedAt,
        User $user,
    ): DeliveryFailure {
        $failure = $this->failures->create([
            'delivery_request_id' => $delivery->id,
            'assignment_id' => $current->id,
            ...$delivery->only(['delivery_date', 'slot_from', 'slot_to', 'address', 'postcode']),
            'reason' => $reason,
            'comment' => $comment,
            'attempted_at' => $attemptedAt->copy()->utc(),
            'recorded_by' => $user->id,
        ]);
        $this->deliveries->failed($delivery, $failure->id, $user);

        return $failure->setRelation('delivery', $delivery);
    }

    /** @return array{DeliveryRequest, DeliveryFailure} */
    private function lock(string $id, int $version): array
    {
        $delivery = $this->deliveries->lockWithOrder($this->failures->deliveryIdOrFail($id), $version);

        return [$delivery, $this->failures->lockOrFail($id)];
    }

    /** The assignment stays current after a failure, so an older attempt has another one. */
    private function currentOf(DeliveryFailure $failure, DeliveryRequest $delivery): DeliveryAssignment
    {
        $current = $this->schedule->currentOrFail($delivery);

        return $current->id === $failure->assignment_id ? $current : throw $this->wrongStatus($failure);
    }

    private function wrongStatus(DeliveryFailure $failure): ApiException
    {
        $message = match (FailureStatus::of($failure)) {
            FailureStatus::Returning => 'The package is on its way back to the pharmacy. Confirm the return first.',
            FailureStatus::Returned => 'The package is already back at the pharmacy.',
            default => 'This failed delivery is already rescheduled.',
        };

        return new ApiException($message, 409, errorCode: 'WRONG_STATUS');
    }
}
