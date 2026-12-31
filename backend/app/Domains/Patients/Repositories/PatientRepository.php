<?php

namespace App\Domains\Patients\Repositories;

use App\Domains\Patients\Models\Patient;
use App\Domains\Patients\Support\PatientFilters;
use App\Domains\Patients\Support\UkMobile;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\LazyCollection;

/** There is no delete method on purpose: patients are marked inactive. */
class PatientRepository
{
    /** @return LengthAwarePaginator<int, Patient> */
    public function page(PatientFilters $filters, int $page, int $perPage): LengthAwarePaginator
    {
        return $this->matching($filters)
            ->with(['surgery', 'gp'])
            ->withExists('addresses')
            ->orderBy('code_number')
            ->paginate($perPage, ['*'], 'page', $page);
    }

    /**
     * Every match, read in parts to keep memory use low.
     *
     * @return LazyCollection<int, Patient>
     */
    public function each(PatientFilters $filters): LazyCollection
    {
        return $this->matching($filters)->with(['surgery', 'gp'])->lazyById(500, 'code_number');
    }

    public function findOrFail(string $id): Patient
    {
        return Patient::query()->findOrFail($id);
    }

    /**
     * @param  list<string>  $ids
     * @return Collection<int, Patient>
     */
    public function findMany(array $ids): Collection
    {
        return Patient::query()->whereKey($ids)->with('addresses')->orderBy('code_number')->get();
    }

    public function findByNhsNumber(#[\SensitiveParameter] string $nhsNumber): ?Patient
    {
        return Patient::query()->where('nhs_number', $nhsNumber)->first();
    }

    /** Call inside a transaction: the row stays locked until it ends. */
    public function lockOrFail(string $id): Patient
    {
        return Patient::query()->lockForUpdate()->findOrFail($id);
    }

    /**
     * Locks in one fixed order, so that two people linking the same records cannot block
     * each other for good.
     *
     * @return Collection<int, Patient> Oldest first.
     */
    public function lockPair(string $firstId, string $secondId): Collection
    {
        return Patient::query()
            ->whereKey([$firstId, $secondId])
            ->orderBy('code_number')
            ->lockForUpdate()
            ->get();
    }

    /** @param array<string, mixed> $attributes */
    public function create(#[\SensitiveParameter] array $attributes): Patient
    {
        $patient = (new Patient)->forceFill($attributes);
        $patient->save();

        return $patient->refresh();
    }

    /**
     * Saves the unsaved attributes and raises the version. Returns false, and saves nothing,
     * when somebody else saved since this record was read.
     */
    public function saveNextVersion(Patient $patient, User $user): bool
    {
        $startedFrom = $patient->getOriginal('version');

        $patient->forceFill(['version' => $startedFrom + 1, 'updated_by' => $user->id]);

        $saved = Patient::query()
            ->whereKey($patient->getKey())
            ->where('version', $startedFrom)
            ->update($patient->getDirty());

        if ($saved === 1) {
            $patient->syncOriginal();
        }

        return $saved === 1;
    }

    /**
     * Linked records are left out. A search that matches one finds its main record, because
     * the two are one profile.
     *
     * @return Builder<Patient>
     */
    private function matching(PatientFilters $filters): Builder
    {
        return Patient::query()
            ->whereNull('linked_to_patient_id')
            ->when($filters->prescriptionType, fn (Builder $query, $type) => $query->where('prescription_type', $type))
            ->when($filters->gpSurgeryId, fn (Builder $query, $id) => $query->where('gp_surgery_id', $id))
            ->when($filters->gpId, fn (Builder $query, $id) => $query->where('gp_id', $id))
            ->when($filters->status, fn (Builder $query, $status) => $query->where('status', $status))
            ->when($filters->search !== null, function (Builder $query) use ($filters): void {
                $linkedMatches = Patient::query()
                    ->select('linked_to_patient_id')
                    ->whereNotNull('linked_to_patient_id')
                    ->where(fn (Builder $linked) => $this->search($linked, $filters));

                $query->where(fn (Builder $either) => $either
                    ->where(fn (Builder $own) => $this->search($own, $filters))
                    ->orWhereIn('id', $linkedMatches));
            });
    }

    /** @param Builder<Patient> $query */
    private function search(Builder $query, PatientFilters $filters): void
    {
        $text = $this->escapeLike(Patient::nameKey($filters->search));

        $this->orLike($query, 'name_key', "%{$text}%");
        $this->orLike($query, 'email', "%{$text}%");

        $digits = preg_replace('/\D/', '', $filters->search);

        if ($digits === '' || preg_match('/\A[\d\s().+\-]+\z/', $filters->search) !== 1) {
            return;
        }

        foreach (UkMobile::searchPatterns($digits) as $pattern) {
            $this->orLike($query, 'mobile', $pattern);
        }

        if ($filters->searchesNhsNumber) {
            $this->orLike($query, 'nhs_number', "%{$digits}%");
        }
    }

    /**
     * SQLite has no escape character unless one is named.
     *
     * @param  Builder<Patient>  $query
     * @param  'name_key'|'email'|'mobile'|'nhs_number'  $column  Never user input.
     */
    private function orLike(Builder $query, string $column, string $pattern): void
    {
        $query->orWhereRaw("{$column} like ? escape '!'", [$pattern]);
    }

    private function escapeLike(string $text): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $text);
    }
}
