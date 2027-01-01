<?php

namespace App\Domains\Returns\Repositories;

use App\Domains\Deliveries\Models\DeliveryRequest;
use App\Domains\FailedDeliveries\Models\DeliveryFailure;
use App\Domains\Packages\Models\Package;
use App\Domains\Patients\Support\PatientNameSearch;
use App\Domains\Returns\Enums\ReturnStatus;
use App\Domains\Returns\Models\DeliveryReturn;
use App\Domains\Returns\Support\ReturnFilters;
use App\Domains\Schedule\Models\DeliveryAssignment;
use App\Models\User;
use App\Shared\Support\LikeSearch;
use App\Shared\Support\UkDate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

/** There is no delete method on purpose: returns are kept. */
class ReturnRepository
{
    private const ROW = [
        'failure.assignment.rider.riderProfile', 'failure.delivery.patient.mainRecord', 'failure.delivery.package',
    ];

    /** @return LengthAwarePaginator<int, DeliveryReturn> */
    public function page(ReturnFilters $filters, int $page, int $perPage): LengthAwarePaginator
    {
        return $this->filtered($filters)
            ->when($filters->tab, fn (Builder $query, ReturnStatus $tab) => $query->whereNull('confirmed_at', not: $tab === ReturnStatus::Returned))
            ->when($filters->search !== null, fn (Builder $query) => $query->where(
                fn (Builder $any) => $this->search($any, Str::lower(Str::squish($filters->search))),
            ))
            ->orderByRaw('confirmed_at is null desc')
            ->orderByDesc('confirmed_at')
            // Of those that wait, the longest wait first.
            ->orderBy('started_at')
            ->orderBy('id')
            ->with(self::ROW)
            ->paginate($perPage, ['*'], 'page', $page);
    }

    /**
     * The search text and the open tab are left out, so the tabs keep their numbers.
     *
     * @return array{waiting: int, returned: int}
     */
    public function counts(ReturnFilters $filters): array
    {
        $all = $this->filtered($filters)->count();
        $waiting = $this->filtered($filters)->whereNull('confirmed_at')->count();

        return ['waiting' => $waiting, 'returned' => $all - $waiting];
    }

    /** @return Collection<int, User> Riders with a return, also inactive ones. */
    public function riders(): Collection
    {
        return User::query()
            ->whereIn('id', DeliveryAssignment::query()->select('rider_id')->whereIn(
                'id',
                DeliveryFailure::query()->select('assignment_id')
                    ->whereIn('id', DeliveryReturn::query()->select('delivery_failure_id')),
            ))
            ->with('riderProfile')
            ->orderBy('full_name')
            ->orderBy('id')
            ->get();
    }

    public function detailsOrFail(string $id): DeliveryReturn
    {
        return DeliveryReturn::query()
            ->with([...self::ROW, 'failure.recordedBy', 'failure.delivery.order', 'startedBy', 'confirmedBy'])
            ->findOrFail($id);
    }

    /** The request of a return never changes, so it can be read before the locks. */
    public function deliveryIdOrFail(string $id): string
    {
        return DeliveryFailure::query()
            ->select('delivery_request_id')
            ->where('id', DeliveryReturn::query()->select('delivery_failure_id')->whereKey($id))
            ->firstOrFail()
            ->delivery_request_id;
    }

    /** Call inside a transaction, after locking the request. */
    public function lockOrFail(string $id): DeliveryReturn
    {
        return DeliveryReturn::query()->lockForUpdate()->findOrFail($id);
    }

    /** @param array<string, mixed> $attributes */
    public function save(DeliveryReturn $return, #[\SensitiveParameter] array $attributes): DeliveryReturn
    {
        $return->forceFill($attributes)->save();

        return $return;
    }

    /**
     * Everything except the open tab and the search text.
     *
     * @return Builder<DeliveryReturn>
     */
    private function filtered(ReturnFilters $filters): Builder
    {
        return DeliveryReturn::query()
            ->when($filters->riderId, fn (Builder $query, string $id) => $this->ofRiders(
                $query, DeliveryAssignment::query()->select('id')->where('rider_id', $id),
            ))
            // A package that is not back is shown however old it is.
            ->when($filters->days, fn (Builder $query, int $days) => $query->where(fn (Builder $either) => $either
                ->whereNull('confirmed_at')
                ->orWhere('confirmed_at', '>=', UkDate::startOfDaysAgo($days))));
    }

    /** @param Builder<DeliveryReturn> $query */
    private function search(Builder $query, string $text): void
    {
        $deliveries = DeliveryRequest::query()->select('id')->where(function (Builder $delivery) use ($text): void {
            $delivery->whereIn('order_id', Package::query()->select('order_id')
                ->where(fn (Builder $package) => LikeSearch::orContains($package, 'package_code', $text)));
            PatientNameSearch::orMatches($delivery, 'patient_id', $text);
        });

        $query->whereIn('delivery_failure_id', DeliveryFailure::query()->select('id')->whereIn('delivery_request_id', $deliveries))
            ->orWhere(fn (Builder $either) => $this->ofRiders($either, DeliveryAssignment::query()->select('id')->whereIn(
                'rider_id',
                User::query()->select('id')->where(fn (Builder $rider) => LikeSearch::orContains($rider, 'full_name', $text)),
            )));
    }

    /**
     * @param  Builder<DeliveryReturn>  $query
     * @param  Builder<DeliveryAssignment>  $assignments
     */
    private function ofRiders(Builder $query, Builder $assignments): void
    {
        $query->whereIn('delivery_failure_id', DeliveryFailure::query()->select('id')->whereIn('assignment_id', $assignments));
    }
}
