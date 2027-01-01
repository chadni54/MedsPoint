<?php

namespace App\Domains\DeliveryLists\Repositories;

use App\Domains\ActivityLogs\Enums\ActivityAction;
use App\Domains\ActivityLogs\Services\ActivityRecorder;
use App\Domains\ActivityLogs\Support\ActivityRecord;
use App\Domains\Deliveries\Enums\DeliveryStatus;
use App\Domains\Deliveries\Enums\DeliveryType;
use App\Domains\Deliveries\Models\DeliveryRequest;
use App\Domains\DeliveryLists\Enums\DeliveryListEventType;
use App\Domains\DeliveryLists\Enums\DeliveryListStatus;
use App\Domains\DeliveryLists\Models\DeliveryList;
use App\Domains\DeliveryLists\Models\DeliveryListEvent;
use App\Domains\DeliveryLists\Support\DeliveryListFilters;
use App\Domains\Schedule\Models\DeliveryAssignment;
use App\Models\User;
use App\Shared\Support\LikeSearch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

/** There is no delete method on purpose: delivery lists are kept. */
class DeliveryListRepository
{
    public function __construct(private readonly ActivityRecorder $activity) {}

    /** @return LengthAwarePaginator<int, DeliveryList> */
    public function page(DeliveryListFilters $filters, int $page, int $perPage): LengthAwarePaginator
    {
        return $this->filtered($filters)
            ->when($filters->type, fn (Builder $query, DeliveryType $type) => $query->where('delivery_type', $type))
            ->when($filters->search !== null, fn (Builder $query) => $query->where(
                fn (Builder $any) => $this->search($any, Str::squish($filters->search)),
            ))
            ->orderByDesc('list_number')
            ->with('deliveries.newestAssignment.rider.riderProfile')
            ->paginate($perPage, ['*'], 'page', $page);
    }

    /**
     * The search text and the open tab are left out, so the tabs keep their numbers.
     *
     * @return array<string, int> Type => number of lists.
     */
    public function countByType(DeliveryListFilters $filters): array
    {
        return $this->filtered($filters)
            ->toBase()
            ->selectRaw('delivery_type, count(*) as total')
            ->groupBy('delivery_type')
            ->pluck('total', 'delivery_type')
            ->all();
    }

    /** @return Collection<int, User> Riders who are in a list, also inactive ones. */
    public function riders(): Collection
    {
        return User::query()
            ->whereIn('id', $this->assignmentsInLists()->select('rider_id'))
            ->with('riderProfile')
            ->orderBy('full_name')
            ->orderBy('id')
            ->get();
    }

    public function detailsOrFail(string $id): DeliveryList
    {
        return DeliveryList::query()
            ->with(['createdBy', 'deliveries' => fn ($query) => $query->with([
                ...DeliveryRequest::ROW, 'package', 'newestAssignment.assignedBy',
            ])])
            ->findOrFail($id);
    }

    /** Call inside a transaction: the row stays locked until it ends. */
    public function lockOrFail(string $id): DeliveryList
    {
        return DeliveryList::query()->lockForUpdate()->findOrFail($id);
    }

    /**
     * LIST-10. DeliveryService::lockForList() checks the same again when staff save.
     *
     * @return Collection<int, DeliveryRequest>
     */
    public function choices(DeliveryType $type, string $date, int $limit): Collection
    {
        return DeliveryRequest::query()
            ->where('status', DeliveryStatus::Scheduled)
            ->where('delivery_type', $type)
            ->where('delivery_date', $date)
            ->whereNull('delivery_list_id')
            ->whereHas('package')
            ->orderBy('request_number')
            ->with([...DeliveryRequest::ROW, 'package'])
            ->limit($limit)
            ->get();
    }

    /** @param array<string, mixed> $attributes */
    public function create(array $attributes): DeliveryList
    {
        $list = (new DeliveryList)->forceFill($attributes);
        $list->save();

        return $list;
    }

    /** @param list<string> $deliveryIds */
    public function record(DeliveryList $list, DeliveryListEventType $event, User $user, array $deliveryIds): void
    {
        (new DeliveryListEvent)->forceFill([
            'delivery_list_id' => $list->id,
            'event' => $event,
            'details' => ['delivery_ids' => $deliveryIds],
            'done_by' => $user->id,
        ])->save();

        $action = match ($event) {
            DeliveryListEventType::Created => ActivityAction::DeliveryListsCreated,
            DeliveryListEventType::DeliveriesAdded => ActivityAction::DeliveryListsDeliveriesAdded,
            DeliveryListEventType::DeliveryRemoved => ActivityAction::DeliveryListsDeliveryRemoved,
        };
        $codes = DeliveryRequest::query()->whereKey($deliveryIds)->orderBy('request_number')->pluck('request_code')->all();
        $this->activity->record(
            $action,
            $user,
            new ActivityRecord($list->list_code, 'delivery_list', $list->id),
            ['deliveries' => $event === DeliveryListEventType::DeliveryRemoved ? [$codes, null] : [null, $codes]],
        );
    }

    /**
     * Everything except the open tab and the search text. A list without deliveries is closed.
     *
     * @return Builder<DeliveryList>
     */
    private function filtered(DeliveryListFilters $filters): Builder
    {
        return DeliveryList::query()
            ->whereHas('deliveries')
            ->when($filters->date, fn (Builder $query, string $date) => $query->where('delivery_date', $date))
            ->when($filters->riderId, fn (Builder $query, string $id) => $query->whereHas(
                'deliveries',
                fn (Builder $delivery) => $delivery->whereIn('id', $this->assignmentsInLists()->select('current_request_id')->where('rider_id', $id)),
            ))
            ->when($filters->status, fn (Builder $query, DeliveryListStatus $status) => $this->withStatus($query, $status));
    }

    /**
     * The rule of DeliveryListStatus::of(): not one of the statuses before it, and one of its own.
     *
     * @param  Builder<DeliveryList>  $query
     */
    private function withStatus(Builder $query, DeliveryListStatus $status): void
    {
        $order = [
            [DeliveryListStatus::OutForDelivery, DeliveryStatus::OutForDelivery],
            [DeliveryListStatus::Scheduled, DeliveryStatus::Scheduled],
            [DeliveryListStatus::RiderAssigned, DeliveryStatus::RiderAssigned],
        ];

        foreach ($order as [$listStatus, $deliveryStatus]) {
            $isInList = fn (Builder $delivery) => $delivery->where('status', $deliveryStatus);

            if ($listStatus === $status) {
                $query->whereHas('deliveries', $isInList);

                return;
            }

            $query->whereDoesntHave('deliveries', $isInList);
        }
    }

    /** @return Builder<DeliveryAssignment> Current ones only. */
    private function assignmentsInLists(): Builder
    {
        return DeliveryAssignment::query()->whereIn(
            'current_request_id',
            DeliveryRequest::query()->select('id')->whereNotNull('delivery_list_id'),
        );
    }

    /** @param Builder<DeliveryList> $query */
    private function search(Builder $query, string $text): void
    {
        LikeSearch::orContains($query, 'list_code', $text);

        $query->orWhereIn('id', DeliveryRequest::query()
            ->select('delivery_list_id')
            ->whereNotNull('delivery_list_id')
            ->where(function (Builder $delivery) use ($text): void {
                LikeSearch::orContains($delivery, 'request_code', $text);
                $delivery->orWhereIn('id', DeliveryAssignment::query()
                    ->select('current_request_id')
                    ->whereNotNull('current_request_id')
                    ->whereIn('rider_id', User::query()->select('id')
                        ->where(fn (Builder $rider) => LikeSearch::orContains($rider, 'full_name', $text))));
            }));
    }
}
