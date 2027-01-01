<?php

namespace App\Domains\FailedDeliveries\Repositories;

use App\Domains\Deliveries\Models\DeliveryRequest;
use App\Domains\FailedDeliveries\Enums\FailureReason;
use App\Domains\FailedDeliveries\Enums\FailureStatus;
use App\Domains\FailedDeliveries\Models\DeliveryFailure;
use App\Domains\FailedDeliveries\Support\FailureFilters;
use App\Domains\Patients\Support\PatientNameSearch;
use App\Domains\Schedule\Models\DeliveryAssignment;
use App\Models\User;
use App\Shared\Support\LikeSearch;
use App\Shared\Support\UkDate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

/** There is no delete method on purpose: failed attempts are kept. */
class FailureRepository
{
    private const ROW = ['delivery.patient.mainRecord', 'assignment.rider.riderProfile', 'packageReturn'];

    private const DETAILS = [
        ...self::ROW, 'recordedBy', 'rescheduledBy', 'packageReturn.confirmedBy',
        'delivery.order', 'delivery.package', 'delivery.newestAssignment.rider.riderProfile', 'delivery.failures',
    ];

    /** @return LengthAwarePaginator<int, DeliveryFailure> */
    public function page(FailureFilters $filters, int $page, int $perPage): LengthAwarePaginator
    {
        return $this->filtered($filters)
            ->select('delivery_failures.*')
            ->when($filters->tab, fn (Builder $query, FailureStatus $tab) => $query->whereRaw('('.FailureStatus::SQL.') = ?', [$tab->value]))
            ->when($filters->search !== null, fn (Builder $query) => $query->where(
                fn (Builder $any) => $this->search($any, Str::lower(Str::squish($filters->search))),
            ))
            ->orderByRaw('('.FailureStatus::SQL.') = ? desc', [FailureStatus::NeedsReview->value])
            ->orderByDesc('attempted_at')
            ->orderByDesc('delivery_failures.id')
            ->with(self::ROW)
            ->paginate($perPage, ['delivery_failures.*'], 'page', $page);
    }

    /**
     * The search text and the open tab are left out, so the tabs keep their numbers.
     *
     * @return array<string, int> Status => number of attempts.
     */
    public function countByStatus(FailureFilters $filters): array
    {
        return $this->filtered($filters)
            ->toBase()
            ->selectRaw(FailureStatus::SQL.' as badge, count(*) as total')
            ->groupBy('badge')
            ->pluck('total', 'badge')
            ->all();
    }

    /** @return Collection<int, User> Riders with a failed attempt, also inactive ones. */
    public function riders(): Collection
    {
        return User::query()
            ->whereIn('id', DeliveryAssignment::query()->select('rider_id')
                ->whereIn('id', DeliveryFailure::query()->select('assignment_id')))
            ->with('riderProfile')
            ->orderBy('full_name')
            ->orderBy('id')
            ->get();
    }

    public function detailsOrFail(string $id): DeliveryFailure
    {
        return DeliveryFailure::query()->with(self::DETAILS)->findOrFail($id);
    }

    /** The request of an attempt never changes, so it can be read before the locks. */
    public function deliveryIdOrFail(string $id): string
    {
        return DeliveryFailure::query()->select('delivery_request_id')->whereKey($id)->firstOrFail()->delivery_request_id;
    }

    /** Call inside a transaction, after locking the request. Its return is locked too. */
    public function lockOrFail(string $id): DeliveryFailure
    {
        $failure = DeliveryFailure::query()->lockForUpdate()->findOrFail($id);

        return $failure->setRelation('packageReturn', $failure->packageReturn()->lockForUpdate()->first());
    }

    /** @param array<string, mixed> $attributes */
    public function create(#[\SensitiveParameter] array $attributes): DeliveryFailure
    {
        $failure = (new DeliveryFailure)->forceFill($attributes);
        $failure->save();

        return $failure;
    }

    public function setRescheduled(DeliveryFailure $failure, string $assignmentId, User $user): void
    {
        $failure->forceFill([
            'rescheduled_at' => now(),
            'rescheduled_by' => $user->id,
            'new_assignment_id' => $assignmentId,
        ])->save();
    }

    /**
     * Everything except the open tab and the search text. Attempts whose package is back are in Returns.
     *
     * @return Builder<DeliveryFailure>
     */
    private function filtered(FailureFilters $filters): Builder
    {
        return DeliveryFailure::query()
            ->leftJoin('delivery_returns', 'delivery_returns.delivery_failure_id', '=', 'delivery_failures.id')
            ->whereRaw('('.FailureStatus::SQL.') <> ?', [FailureStatus::Returned->value])
            ->when($filters->riderId, fn (Builder $query, string $id) => $query->whereIn(
                'assignment_id', DeliveryAssignment::query()->select('id')->where('rider_id', $id),
            ))
            ->when($filters->reason, fn (Builder $query, FailureReason $reason) => $query->where('reason', $reason))
            // Work that is not finished is shown however old it is.
            ->when($filters->days, fn (Builder $query, int $days) => $query->where(fn (Builder $either) => $either
                ->whereNull('rescheduled_at')
                ->orWhere('attempted_at', '>=', UkDate::startOfDaysAgo($days))));
    }

    /** @param Builder<DeliveryFailure> $query */
    private function search(Builder $query, string $text): void
    {
        $query->whereIn('delivery_request_id', DeliveryRequest::query()->select('id')->where(function (Builder $delivery) use ($text): void {
            LikeSearch::orContains($delivery, 'request_code', $text);
            PatientNameSearch::orMatches($delivery, 'patient_id', $text);
        }))->orWhereIn('assignment_id', DeliveryAssignment::query()->select('id')->whereIn(
            'rider_id',
            User::query()->select('id')->where(fn (Builder $rider) => LikeSearch::orContains($rider, 'full_name', $text)),
        ));
    }
}
