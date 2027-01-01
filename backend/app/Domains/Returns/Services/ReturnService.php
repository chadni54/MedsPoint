<?php

namespace App\Domains\Returns\Services;

use App\Domains\Deliveries\Models\DeliveryRequest;
use App\Domains\Deliveries\Services\DeliveryService;
use App\Domains\FailedDeliveries\Models\DeliveryFailure;
use App\Domains\Returns\Models\DeliveryReturn;
use App\Domains\Returns\Repositories\ReturnRepository;
use App\Domains\Returns\Support\ReturnFilters;
use App\Models\User;
use App\Shared\Exceptions\ApiException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/** It must not use FailedDeliveryService, which uses this one. The attempt is read through its model. */
class ReturnService
{
    public function __construct(
        private readonly ReturnRepository $returns,
        private readonly DeliveryService $deliveries,
    ) {}

    /** @return LengthAwarePaginator<int, DeliveryReturn> */
    public function search(ReturnFilters $filters, int $page): LengthAwarePaginator
    {
        return $this->returns->page($filters, $page, config('returns.list.per_page'));
    }

    /** @return array{all: int, waiting: int, returned: int} */
    public function tabCounts(ReturnFilters $filters): array
    {
        $counts = $this->returns->counts($filters);

        return ['all' => array_sum($counts), ...$counts];
    }

    /** @return Collection<int, User> */
    public function riders(): Collection
    {
        return $this->returns->riders();
    }

    public function details(string $id): DeliveryReturn
    {
        return $this->returns->detailsOrFail($id);
    }

    /** Call inside the transaction of Failed deliveries, which has the locks and checked the status. */
    public function start(DeliveryFailure $failure, User $user): DeliveryReturn
    {
        return $this->returns->save(new DeliveryReturn, [
            'delivery_failure_id' => $failure->id,
            'started_at' => now(),
            'started_by' => $user->id,
        ]);
    }

    /** RET-15: also when the rider did not record that the package is back. */
    public function confirm(string $id, #[\SensitiveParameter] ?string $comment, User $user): DeliveryReturn
    {
        return DB::transaction(function () use ($id, $comment, $user): DeliveryReturn {
            [$delivery, $return] = $this->lock($id);
            $this->refuseConfirmed($return);

            $this->returns->save($return, ['confirmed_at' => now(), 'confirmed_by' => $user->id, 'staff_comment' => $comment]);
            $this->deliveries->returned($delivery, $return->id, $user);

            return $return;
        }, attempts: 3);
    }

    /**
     * For the rider app, which is not built yet. Only the rider of the failed attempt can do it:
     * for everybody else it looks as if it does not exist.
     */
    public function broughtBack(string $id, #[\SensitiveParameter] ?string $comment, User $rider): DeliveryReturn
    {
        return DB::transaction(function () use ($id, $comment, $rider): DeliveryReturn {
            [$delivery, $return] = $this->lock($id);

            if ($return->failure->assignment->rider_id !== $rider->id) {
                throw (new ModelNotFoundException)->setModel(DeliveryReturn::class, [$id]);
            }

            $this->refuseConfirmed($return);

            if ($return->brought_back_at !== null) {
                throw new ApiException('This return is already recorded.', 409, errorCode: 'WRONG_STATUS');
            }

            $this->returns->save($return, ['brought_back_at' => now(), 'rider_comment' => $comment]);
            $this->deliveries->broughtBack($delivery, $return->id, $rider);

            return $return;
        }, attempts: 3);
    }

    /** @return array{DeliveryRequest, DeliveryReturn} */
    private function lock(string $id): array
    {
        $delivery = $this->deliveries->lockWithOrder($this->returns->deliveryIdOrFail($id), null);

        return [$delivery, $this->returns->lockOrFail($id)];
    }

    private function refuseConfirmed(DeliveryReturn $return): void
    {
        if ($return->confirmed_at !== null) {
            throw new ApiException(
                "This return is already confirmed by {$return->confirmedBy->full_name}.",
                409,
                errorCode: 'WRONG_STATUS',
            );
        }
    }
}
