<?php

namespace App\Domains\Patients\Services;

use App\Domains\Patients\Enums\GpSurgeryEventType;
use App\Domains\Patients\Models\Gp;
use App\Domains\Patients\Models\GpSurgery;
use App\Domains\Patients\Models\Patient;
use App\Domains\Patients\Repositories\GpSurgeryEventRepository;
use App\Domains\Patients\Repositories\GpSurgeryRepository;
use App\Models\User;
use App\Shared\Exceptions\ApiException;
use App\Shared\Support\FieldChanges;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GpSurgeryService
{
    public function __construct(
        private readonly GpSurgeryRepository $surgeries,
        private readonly GpSurgeryEventRepository $events,
    ) {}

    /** @return Collection<int, GpSurgery> */
    public function all(): Collection
    {
        return $this->surgeries->all();
    }

    /**
     * SET-06: a surgery always starts with one GP.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function add(array $attributes, string $gpName, User $user): GpSurgery
    {
        return DB::transaction(function () use ($attributes, $gpName, $user): GpSurgery {
            $surgery = (new GpSurgery)->forceFill($attributes);
            $this->refuseSame($surgery);
            $changes = FieldChanges::of($surgery);
            $saved = $this->surgeries->save($surgery, []);
            $this->events->record(GpSurgeryEventType::SurgeryAdded, $user, $changes, $saved, gpName: $gpName);
            $this->saveGp(
                (new Gp)->forceFill(['gp_surgery_id' => $saved->id]),
                ['full_name' => $gpName],
                GpSurgeryEventType::GpAdded,
                $saved,
                $user,
                isOwnAction: false,
            );

            return $saved->load('gps');
        });
    }

    /** @param array<string, mixed> $attributes */
    public function edit(string $id, int $version, array $attributes, User $user): GpSurgery
    {
        return DB::transaction(function () use ($id, $version, $attributes, $user): GpSurgery {
            $surgery = $this->surgeries->lockOrFail($id);

            if ($surgery->version !== $version) {
                throw new ApiException(
                    'This GP surgery was changed by someone else. Reload the page to see the latest details.',
                    409,
                    errorCode: 'VERSION_CONFLICT',
                );
            }

            $changes = FieldChanges::of($surgery->forceFill($attributes));

            if ($changes !== []) {
                // Only then, so that two old surgeries that are the same can still become inactive.
                if ($surgery->isDirty(['name', 'email'])) {
                    $this->refuseSame($surgery);
                }

                $this->surgeries->save($surgery, ['version' => $version + 1]);
                $this->events->record(GpSurgeryEventType::SurgeryEdited, $user, $changes, $surgery);
            }

            return $surgery->load('gps');
        });
    }

    /** @param array<string, mixed> $attributes */
    public function addGp(string $surgeryId, array $attributes, User $user): Gp
    {
        $surgery = $this->surgeries->findOrFail($surgeryId);
        $gp = (new Gp)->forceFill(['gp_surgery_id' => $surgery->id]);

        return DB::transaction(fn () => $this->saveGp($gp, $attributes, GpSurgeryEventType::GpAdded, $surgery, $user));
    }

    /** @param array<string, mixed> $attributes */
    public function editGp(string $id, array $attributes, User $user): Gp
    {
        return DB::transaction(function () use ($id, $attributes, $user): Gp {
            $gp = $this->surgeries->lockGpOrFail($id);

            return $this->saveGp($gp, $attributes, GpSurgeryEventType::GpEdited, $this->surgeries->findOrFail($gp->gp_surgery_id), $user);
        });
    }

    /** Two branches can share a name or an address, but not both: staff could not tell them apart. */
    private function refuseSame(GpSurgery $surgery): void
    {
        if ($this->surgeries->hasSame($surgery)) {
            throw ValidationException::withMessages(['name' => 'This surgery is already in the list with the same email address.']);
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  bool  $isOwnAction  False for the GP who is added together with the surgery.
     */
    private function saveGp(Gp $gp, array $attributes, GpSurgeryEventType $event, GpSurgery $surgery, User $user, bool $isOwnAction = true): Gp
    {
        $changes = FieldChanges::of($gp->forceFill($attributes));
        $saved = $this->surgeries->saveGp($gp, []);

        if ($changes !== []) {
            $this->events->record($event, $user, $changes, $surgery, $saved->id, $isOwnAction);
        }

        return $saved;
    }

    /**
     * Checks what was chosen on the patient form. An inactive surgery or GP is refused,
     * unless this patient already has it.
     *
     * @return array{gp_surgery_id: string, gp_id: ?string}
     */
    public function checkSelection(string $surgeryId, ?string $gpId, ?Patient $patient = null): array
    {
        $surgery = $this->surgeries->find($surgeryId);

        if ($surgery === null || (! $surgery->is_active && $surgery->id !== $patient?->getOriginal('gp_surgery_id'))) {
            throw ValidationException::withMessages(['gp_surgery_id' => 'Select the GP surgery.']);
        }

        if ($gpId === null) {
            return ['gp_surgery_id' => $surgery->id, 'gp_id' => null];
        }

        $gp = $this->surgeries->findGp($gpId);

        if ($gp === null
            || $gp->gp_surgery_id !== $surgery->id
            || (! $gp->is_active && $gp->id !== $patient?->getOriginal('gp_id'))) {
            throw ValidationException::withMessages(['gp_id' => 'Select a GP of this surgery.']);
        }

        return ['gp_surgery_id' => $surgery->id, 'gp_id' => $gp->id];
    }

    /** Some surgeries have no GP saved. Then a form cannot ask for one. */
    public function hasActiveGp(string $surgeryId): bool
    {
        return $this->surgeries->find($surgeryId)?->gps->contains('is_active', true) ?? false;
    }

    public function surgeryName(?string $id): ?string
    {
        return $id === null ? null : $this->surgeries->find($id)?->name;
    }

    public function surgeryEmail(string $id): ?string
    {
        return $this->surgeries->find($id)?->email;
    }

    public function gpName(?string $id): ?string
    {
        return $id === null ? null : $this->surgeries->findGp($id)?->full_name;
    }
}
