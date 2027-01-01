<?php

namespace App\Domains\DeliveryLists\Services;

use App\Domains\Deliveries\Enums\DeliveryType;
use App\Domains\Deliveries\Models\DeliveryRequest;
use App\Domains\Deliveries\Services\DeliveryService;
use App\Domains\DeliveryLists\Enums\DeliveryListEventType;
use App\Domains\DeliveryLists\Models\DeliveryList;
use App\Domains\DeliveryLists\Repositories\DeliveryListRepository;
use App\Domains\DeliveryLists\Support\DeliveryListFilters;
use App\Models\User;
use App\Shared\Exceptions\ApiException;
use App\Shared\Support\NumberSequence;
use App\Shared\Support\UkDate;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeliveryListService
{
    public function __construct(
        private readonly DeliveryListRepository $lists,
        private readonly DeliveryService $deliveries,
    ) {}

    /** @return LengthAwarePaginator<int, DeliveryList> */
    public function search(DeliveryListFilters $filters, int $page): LengthAwarePaginator
    {
        return $this->lists->page($filters, $page, config('delivery_lists.list.per_page'));
    }

    /** @return array<string, int> */
    public function tabCounts(DeliveryListFilters $filters): array
    {
        $found = $this->lists->countByType($filters);
        $counts = ['all' => array_sum($found)];

        foreach (DeliveryType::cases() as $type) {
            $counts[$type->value] = $found[$type->value] ?? 0;
        }

        return $counts;
    }

    /** @return Collection<int, User> */
    public function riders(): Collection
    {
        return $this->lists->riders();
    }

    public function details(string $id): DeliveryList
    {
        return $this->lists->detailsOrFail($id);
    }

    /** @return Collection<int, DeliveryRequest> One more than the limit, so that the page can say so. */
    public function choices(DeliveryType $type, string $date): Collection
    {
        return $this->lists->choices($type, $date, config('delivery_lists.deliveries.max_choices') + 1);
    }

    /** @param list<string> $deliveryIds */
    public function create(DeliveryType $type, ?string $date, array $deliveryIds, User $user): DeliveryList
    {
        // A same-day list is for today, whatever date was sent.
        $date = $type === DeliveryType::SameDay ? UkDate::today() : $date;

        return DB::transaction(function () use ($type, $date, $deliveryIds, $user): DeliveryList {
            $chosen = $this->deliveries->lockForList($deliveryIds, $type, $date);
            $number = NumberSequence::next('delivery_lists');
            $list = $this->lists->create([
                'list_number' => $number,
                'list_code' => "DL-{$number}",
                'delivery_type' => $type,
                'delivery_date' => $date,
                'created_by' => $user->id,
            ]);
            $this->put($chosen, $list, DeliveryListEventType::Created, $user);

            return $list;
        }, attempts: 3);
    }

    /** @param list<string> $deliveryIds */
    public function add(string $id, array $deliveryIds, User $user): DeliveryList
    {
        return DB::transaction(function () use ($id, $deliveryIds, $user): DeliveryList {
            $list = $this->lists->lockOrFail($id);
            $max = config('delivery_lists.deliveries.max_in_list');

            if ($this->deliveries->lockOfList($list->id)->count() + count($deliveryIds) > $max) {
                throw ValidationException::withMessages(['delivery_ids' => "A list can have {$max} deliveries."]);
            }

            $chosen = $this->deliveries->lockForList($deliveryIds, $list->delivery_type, $list->delivery_date);
            $this->put($chosen, $list, DeliveryListEventType::DeliveriesAdded, $user);

            return $list;
        }, attempts: 3);
    }

    /** The request itself stays scheduled. Returns it with the list it was in. */
    public function remove(string $id, string $deliveryId, User $user): DeliveryRequest
    {
        return DB::transaction(function () use ($id, $deliveryId, $user): DeliveryRequest {
            $list = $this->lists->lockOrFail($id);
            $inList = $this->deliveries->lockOfList($list->id);
            $delivery = $inList->find($deliveryId)
                ?? throw (new ModelNotFoundException)->setModel(DeliveryRequest::class, [$deliveryId]);

            $this->deliveries->removeFromList($delivery, $user);

            if ($inList->count() === 1) {
                throw new ApiException(
                    'A list needs at least one delivery. Add another one first, or cancel the request.',
                    409,
                    errorCode: 'LAST_DELIVERY',
                );
            }

            $this->lists->record($list, DeliveryListEventType::DeliveryRemoved, $user, [$delivery->id]);

            return $delivery->setRelation('deliveryList', $list);
        }, attempts: 3);
    }

    /** @param Collection<int, DeliveryRequest> $deliveries */
    private function put(Collection $deliveries, DeliveryList $list, DeliveryListEventType $event, User $user): void
    {
        foreach ($deliveries as $delivery) {
            $this->deliveries->addToList($delivery, $list->id, $user);
        }

        $this->lists->record($list, $event, $user, $deliveries->modelKeys());
    }
}
