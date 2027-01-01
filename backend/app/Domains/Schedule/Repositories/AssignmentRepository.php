<?php

namespace App\Domains\Schedule\Repositories;

use App\Domains\Deliveries\Enums\DeliveryStatus;
use App\Domains\Deliveries\Models\DeliveryRequest;
use App\Domains\Schedule\Enums\AssignmentEnd;
use App\Domains\Schedule\Models\DeliveryAssignment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class AssignmentRepository
{
    /** SCH-07: what needs a rider comes first, and of these the ones a rider cancelled. */
    private const ORDER_OF_THE_DAY = "case
        when delivery_requests.status <> 'scheduled' then 2
        when (select end_kind from delivery_assignments
            where delivery_assignments.delivery_request_id = delivery_requests.id
            order by assigned_at desc, id desc limit 1) = 'rider_cancelled' then 0
        else 1 end";

    public function start(DeliveryRequest $delivery, User $rider, User $user): DeliveryAssignment
    {
        $assignment = (new DeliveryAssignment)->forceFill([
            'delivery_request_id' => $delivery->id,
            'rider_id' => $rider->id,
            'assigned_at' => now(),
            'assigned_by' => $user->id,
        ]);
        $assignment->save();

        return $assignment;
    }

    public function end(DeliveryAssignment $assignment, AssignmentEnd $kind, User $user, ?string $reason = null): void
    {
        $assignment->forceFill([
            'ended_at' => now(),
            'end_kind' => $kind,
            'end_reason' => $reason,
            'ended_by' => $user->id,
        ])->save();
    }

    /** Call inside a transaction, after locking the request: a normal read could be an old one. */
    public function lockCurrent(DeliveryRequest $delivery): ?DeliveryAssignment
    {
        return DeliveryAssignment::query()->where('current_request_id', $delivery->id)->lockForUpdate()->first();
    }

    public function openCount(string $riderId): int
    {
        return DeliveryRequest::query()
            ->whereNotNull('open_order_id')
            ->whereIn('id', $this->currentRequestIds($riderId))
            ->count();
    }

    /** The assignment stays current until the delivery is rescheduled, and the request is failed until the return is confirmed. */
    public function failedCount(string $riderId): int
    {
        return DeliveryRequest::query()
            ->where('status', DeliveryStatus::Failed)
            ->whereIn('id', $this->currentRequestIds($riderId))
            ->count();
    }

    /**
     * @param  ?list<string>  $riderIds  Null for every rider.
     * @return array<string, array{count: int, from: ?string, to: ?string}> By rider ID.
     */
    public function countsFor(?array $riderIds, string $date): array
    {
        return DeliveryAssignment::query()
            ->toBase()
            ->join('delivery_requests', 'delivery_requests.id', '=', 'delivery_assignments.current_request_id')
            ->where('delivery_requests.delivery_date', $date)
            ->when($riderIds !== null, fn ($query) => $query->whereIn('rider_id', $riderIds))
            ->selectRaw('rider_id, count(*) as total, min(slot_from) as first_from, max(slot_to) as last_to')
            ->groupBy('rider_id')
            ->get()
            ->mapWithKeys(fn (object $row) => [$row->rider_id => [
                'count' => (int) $row->total,
                'from' => $row->first_from === null ? null : substr($row->first_from, 0, 5),
                'to' => $row->last_to === null ? null : substr($row->last_to, 0, 5),
            ]])
            ->all();
    }

    /**
     * @param  ?string  $date  Null for the unfinished deliveries of every date.
     * @return LengthAwarePaginator<int, DeliveryRequest>
     */
    public function ofRider(string $riderId, ?string $date, int $page, int $perPage): LengthAwarePaginator
    {
        return DeliveryRequest::query()
            ->whereIn('id', $this->currentRequestIds($riderId))
            ->when(
                $date === null,
                fn (Builder $query) => $query->whereNotNull('open_order_id')->orderBy('delivery_date'),
                fn (Builder $query) => $query->where('delivery_date', $date),
            )
            ->orderBy('slot_from')
            ->orderBy('request_number')
            ->with(DeliveryRequest::ROW)
            ->paginate($perPage, ['*'], 'page', $page);
    }

    /** @return LengthAwarePaginator<int, DeliveryRequest> */
    public function day(string $date, int $page, int $perPage): LengthAwarePaginator
    {
        return DeliveryRequest::query()
            ->where('delivery_date', $date)
            ->where('status', '!=', DeliveryStatus::Cancelled)
            ->orderByRaw(self::ORDER_OF_THE_DAY)
            ->orderBy('slot_from')
            ->orderBy('request_number')
            ->with(DeliveryRequest::ROW)
            ->paginate($perPage, ['*'], 'page', $page);
    }

    /** @return Collection<int, DeliveryRequest> On every date, so that nobody misses one of tomorrow. */
    public function cancelledByRiders(): Collection
    {
        return DeliveryRequest::query()
            ->where('status', DeliveryStatus::Scheduled)
            ->whereRaw('('.self::ORDER_OF_THE_DAY.') = 0')
            ->orderBy('delivery_date')
            ->orderBy('request_number')
            ->with(DeliveryRequest::ROW)
            ->get();
    }

    /** @return Builder<DeliveryAssignment> */
    private function currentRequestIds(string $riderId): Builder
    {
        return DeliveryAssignment::query()
            ->select('current_request_id')
            ->where('rider_id', $riderId)
            ->whereNotNull('current_request_id');
    }
}
