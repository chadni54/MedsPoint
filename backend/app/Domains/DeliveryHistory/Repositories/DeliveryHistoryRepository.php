<?php

namespace App\Domains\DeliveryHistory\Repositories;

use App\Domains\Deliveries\Enums\DeliveryStatus;
use App\Domains\Deliveries\Enums\DeliveryType;
use App\Domains\Deliveries\Models\DeliveryRequest;
use App\Domains\DeliveryHistory\Support\HistoryFilters;
use App\Domains\Orders\Models\Order;
use App\Domains\Patients\Support\PatientNameSearch;
use App\Domains\Schedule\Models\DeliveryAssignment;
use App\Models\User;
use App\Shared\Support\LikeSearch;
use App\Shared\Support\UkDate;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

/** Only reads. Everything here is saved by the other modules. */
class DeliveryHistoryRepository
{
    /** @return LengthAwarePaginator<int, DeliveryRequest> */
    public function page(HistoryFilters $filters, int $page, int $perPage): LengthAwarePaginator
    {
        return DeliveryRequest::query()
            ->when($filters->search !== null, fn (Builder $query) => $query->where(
                fn (Builder $any) => $this->search($any, Str::lower(Str::squish($filters->search))),
            ))
            // Everyone who had it, so also the rider of an earlier attempt.
            ->when($filters->riderId, fn (Builder $query, string $id) => $query->whereIn(
                'id', DeliveryAssignment::query()->select('delivery_request_id')->where('rider_id', $id),
            ))
            ->when($filters->status, fn (Builder $query, DeliveryStatus $status) => $query->whereIn(
                'status',
                $status === DeliveryStatus::Delivered ? [$status, DeliveryStatus::DeliveredToNeighbour] : [$status],
            ))
            ->when($filters->type, fn (Builder $query, DeliveryType $type) => $query->where('delivery_type', $type))
            ->when($filters->days, fn (Builder $query, int $days) => $query->whereBetween('delivery_date', [
                CarbonImmutable::parse(UkDate::today())->subDays($days)->toDateString(), UkDate::today(),
            ]))
            ->orderByDesc('delivery_date')
            ->orderByDesc('status_changed_at')
            ->orderByDesc('request_number')
            ->with(['patient.mainRecord', 'order', 'newestAssignment.rider.riderProfile'])
            ->paginate($perPage, ['*'], 'page', $page);
    }

    /** @return Collection<int, User> Riders who had a delivery, also inactive ones. */
    public function riders(): Collection
    {
        return User::query()
            ->whereIn('id', DeliveryAssignment::query()->select('rider_id'))
            ->with('riderProfile')
            ->orderBy('full_name')
            ->orderBy('id')
            ->get();
    }

    public function detailsOrFail(string $id): DeliveryRequest
    {
        return DeliveryRequest::query()->with([
            'patient.mainRecord', 'order.events.doneBy', 'order.items', 'package', 'events.doneBy',
            'newestAssignment.rider.riderProfile', 'assignments.rider',
            'failures.assignment.rider', 'failures.recordedBy', 'failures.packageReturn',
        ])->findOrFail($id);
    }

    /** @param Builder<DeliveryRequest> $query */
    private function search(Builder $query, string $text): void
    {
        LikeSearch::orContains($query, 'request_code', $text);
        $query->orWhereIn('order_id', Order::query()->select('id')
            ->where(fn (Builder $order) => LikeSearch::orContains($order, 'order_code', $text)));
        PatientNameSearch::orMatches($query, 'patient_id', $text);
    }
}
