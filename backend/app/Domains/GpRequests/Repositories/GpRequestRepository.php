<?php

namespace App\Domains\GpRequests\Repositories;

use App\Domains\GpRequests\Enums\ItemDecision;
use App\Domains\GpRequests\Enums\RequestStatus;
use App\Domains\GpRequests\Models\GpRequest;
use App\Domains\GpRequests\Models\GpRequestItem;
use App\Domains\GpRequests\Support\GpRequestFilters;
use App\Domains\Patients\Support\PatientNameSearch;
use App\Shared\Support\LikeSearch;
use App\Shared\Support\UkDate;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

/** There is no delete method on purpose: requests stay as they were sent. */
class GpRequestRepository
{
    private const DETAILS = [
        'items', 'surgery', 'gp', 'patient.mainRecord', 'lastSend.sentBy', 'createdBy', 'decidedBy', 'patientToldBy',
        'previousRequest', 'copies', 'order',
    ];

    /**
     * @param  ?list<string>  $patientIds
     * @return LengthAwarePaginator<int, GpRequest>
     */
    public function page(GpRequestFilters $filters, ?array $patientIds, int $page, int $perPage): LengthAwarePaginator
    {
        return $this->filtered($filters, $patientIds)
            ->when($filters->status, fn (Builder $query, RequestStatus $status) => $query->where('status', $status))
            ->when($filters->search !== null, fn (Builder $query) => $query->where(
                fn (Builder $any) => $this->search($any, Str::lower(Str::squish($filters->search))),
            ))
            // GP-05: the longest wait first.
            ->when($filters->status === RequestStatus::Sent, fn (Builder $query) => $query->orderBy('sent_on')->orderBy('code_number'))
            ->when($filters->status !== RequestStatus::Sent, fn (Builder $query) => $query->orderByDesc('requested_at')->orderByDesc('code_number'))
            ->with(['items', 'surgery', 'gp', 'patient.mainRecord', 'lastSend', 'order'])
            ->paginate($perPage, ['*'], 'page', $page);
    }

    /**
     * The search text is left out, so the tabs keep their numbers while staff type.
     *
     * @param  ?list<string>  $patientIds
     * @return array<string, int> Status => number of requests.
     */
    public function countByStatus(GpRequestFilters $filters, ?array $patientIds): array
    {
        return $this->filtered($filters, $patientIds)
            ->toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();
    }

    public function usesMedicine(string $medicineId): bool
    {
        return GpRequestItem::query()->where('medicine_id', $medicineId)->exists();
    }

    public function detailsOrFail(string $id): GpRequest
    {
        return GpRequest::query()->with(self::DETAILS)->findOrFail($id);
    }

    public function findOrFail(string $id): GpRequest
    {
        return GpRequest::query()->findOrFail($id);
    }

    /** Call inside a transaction: the row stays locked until it ends. */
    public function lockOrFail(string $id): GpRequest
    {
        return GpRequest::query()->lockForUpdate()->findOrFail($id);
    }

    /**
     * @param  list<string>  $patientIds
     * @param  ?string  $orderId  An order that does not count.
     * @return Collection<int, GpRequest> Newest first.
     */
    public function approvedWithoutOrder(array $patientIds, ?string $orderId): Collection
    {
        return GpRequest::query()
            ->whereIn('patient_id', $patientIds)
            ->whereIn('status', RequestStatus::WITH_APPROVAL)
            ->whereDoesntHave('order', fn (Builder $order) => $order
                ->when($orderId, fn (Builder $query, string $id) => $query->whereKeyNot($id)))
            ->with('items')
            ->orderByDesc('code_number')
            ->get();
    }

    /**
     * @param  bool  $lock  Inside a transaction. The medicines are locked too, because an
     *                      ordinary read could still see an older decision.
     */
    public function approved(string $id, bool $lock): ?GpRequest
    {
        return GpRequest::query()
            ->whereIn('status', RequestStatus::WITH_APPROVAL)
            ->with(['items' => fn (Relation $items) => $lock ? $items->lockForUpdate() : $items])
            ->when($lock, fn (Builder $query) => $query->lockForUpdate())
            ->find($id);
    }

    /**
     * GP-16: requests of this patient that still wait and already ask for one of the medicines.
     *
     * @param  list<string>  $patientIds
     * @param  list<string>  $medicineKeys
     * @return Collection<int, GpRequest>
     */
    public function askingFor(array $patientIds, array $medicineKeys, ?string $exceptId): Collection
    {
        return GpRequest::query()
            ->whereIn('patient_id', $patientIds)
            ->whereIn('status', RequestStatus::UNDECIDED)
            ->when($exceptId, fn (Builder $query, string $id) => $query->whereKeyNot($id))
            ->whereHas('items', fn (Builder $items) => $items->whereIn('medicine_key', $medicineKeys))
            ->orderBy('code_number')
            ->get();
    }

    /**
     * @param  list<string>  $patientIds
     * @param  list<string>  $medicineKeys
     * @return array<string, string> Medicine key => request ID. See RequestLookup.
     */
    public function openWith(array $patientIds, array $medicineKeys, ?string $exceptId, CarbonInterface $since): array
    {
        return GpRequestItem::query()
            ->whereIn('medicine_key', $medicineKeys)
            ->where('decision', '!=', ItemDecision::Rejected)
            ->whereIn('gp_request_id', GpRequest::query()
                ->select('id')
                ->whereIn('patient_id', $patientIds)
                ->when($exceptId, fn (Builder $query, string $id) => $query->whereKeyNot($id))
                ->where(fn (Builder $either) => $either
                    ->whereIn('status', RequestStatus::UNDECIDED)
                    ->orWhere(fn (Builder $approved) => $approved
                        ->whereIn('status', RequestStatus::WITH_APPROVAL)
                        ->where('requested_at', '>=', $since)
                        ->whereDoesntHave('order'))))
            ->pluck('gp_request_id', 'medicine_key')
            ->all();
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<array<string, mixed>>  $items
     */
    public function create(array $attributes, array $items): GpRequest
    {
        $request = (new GpRequest)->forceFill($attributes);
        $request->save();

        foreach ($items as $position => $item) {
            $this->addItem($request, $position, $item);
        }

        return $request->refresh();
    }

    /**
     * Makes the medicines of the request equal to the list. Only for one that is not sent.
     *
     * @param  list<array<string, mixed>>  $items
     */
    public function replaceItems(GpRequest $request, array $items): void
    {
        // Removed first, so that a new row can have the same medicine as an old one.
        $request->items()->delete();

        foreach ($items as $position => $item) {
            $this->addItem($request, $position, $item);
        }

        $request->unsetRelation('items');
    }

    /** @param array<string, mixed> $attributes */
    public function updateItem(GpRequestItem $item, array $attributes): void
    {
        $item->forceFill($attributes)->save();
    }

    /**
     * Saves the unsaved attributes and raises the version. Returns false, and saves nothing,
     * when somebody else saved since this record was read.
     */
    public function saveNextVersion(GpRequest $request): bool
    {
        $startedFrom = $request->getOriginal('version');
        $request->forceFill(['version' => $startedFrom + 1]);

        $saved = GpRequest::query()
            ->whereKey($request->getKey())
            ->where('version', $startedFrom)
            ->update($request->getDirty());

        if ($saved === 1) {
            $request->syncOriginal();
        }

        return $saved === 1;
    }

    /** @param array<string, mixed> $item */
    private function addItem(GpRequest $request, int $position, array $item): void
    {
        (new GpRequestItem)->forceFill([...$item, 'gp_request_id' => $request->id, 'position' => $position])->save();
    }

    /**
     * Everything except the open tab and the search text.
     *
     * @param  ?list<string>  $patientIds
     * @return Builder<GpRequest>
     */
    private function filtered(GpRequestFilters $filters, ?array $patientIds): Builder
    {
        return GpRequest::query()
            ->when($patientIds !== null, fn (Builder $query) => $query->whereIn('patient_id', $patientIds))
            ->when($filters->gpSurgeryId, fn (Builder $query, string $id) => $query->where('gp_surgery_id', $id))
            ->when($filters->gpId, fn (Builder $query, string $id) => $query->where('gp_id', $id))
            ->when($filters->source, fn (Builder $query, $source) => $query->where('source', $source))
            // GP-06: a request that still waits is shown however old it is. Nothing else reminds
            // staff of it.
            ->when($filters->days, fn (Builder $query, int $days) => $query->where(fn (Builder $either) => $either
                ->whereIn('status', RequestStatus::UNDECIDED)
                ->orWhere('requested_at', '>=', CarbonImmutable::parse(UkDate::today(), 'Europe/London')->subDays($days)->utc())));
    }

    /** @param Builder<GpRequest> $query */
    private function search(Builder $query, string $text): void
    {
        LikeSearch::orContains($query, 'request_code', $text);

        $query->orWhereHas('items', fn (Builder $items) => $items->where(
            fn (Builder $item) => LikeSearch::orContains($item, 'medicine_key', $text),
        ));

        PatientNameSearch::orMatches($query, 'patient_id', $text);
    }
}
