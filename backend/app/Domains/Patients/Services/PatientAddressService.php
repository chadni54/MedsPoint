<?php

namespace App\Domains\Patients\Services;

use App\Domains\Patients\Enums\ChangeSource;
use App\Domains\Patients\Models\Patient;
use App\Domains\Patients\Models\PatientAddress;
use App\Domains\Patients\Repositories\PatientAddressRepository;
use App\Models\User;
use App\Shared\Exceptions\ApiException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class PatientAddressService
{
    /** Address column => its name in the change history. */
    private const HISTORY_FIELDS = ['address' => 'address', 'postcode' => 'postcode', 'label' => 'address_label'];

    public function __construct(
        private readonly PatientService $patients,
        private readonly PatientAddressRepository $addresses,
    ) {}

    /** @param array<string, mixed> $input */
    public function add(string $patientId, array $input, User $user): PatientAddress
    {
        return DB::transaction(function () use ($patientId, $input, $user): PatientAddress {
            $patient = $this->patients->lockForEdit($patientId);
            $oldPrimary = $this->addresses->primary($patient);
            // The first address is always the primary one.
            $isPrimary = $oldPrimary === null || ($input['is_primary'] ?? false);

            if ($isPrimary) {
                $this->addresses->clearPrimary($patient);
            }

            $address = $this->addresses->create($patient, [
                ...Arr::only($input, ['address', 'postcode', 'label']),
                'is_primary' => $isPrimary,
            ], $user);

            $changes = ['delivery_address' => [null, $address->summary()]];

            if ($isPrimary && $oldPrimary !== null) {
                $changes['primary_address'] = [$oldPrimary->summary(), $address->summary()];
            }

            $this->patients->saveChanges($patient, $user, ChangeSource::AddAddress, $changes);

            return $address;
        });
    }

    /** @param array<string, mixed> $input */
    public function edit(string $patientId, string $addressId, array $input, User $user): PatientAddress
    {
        return DB::transaction(function () use ($patientId, $addressId, $input, $user): PatientAddress {
            $patient = $this->patients->lockForEdit($patientId);
            $address = $this->addresses->findOrFail($patient, $addressId);
            $makePrimary = $input['is_primary'] ?? $address->is_primary;

            if ($address->is_primary && ! $makePrimary) {
                throw $this->primaryNeeded();
            }

            $address->forceFill(Arr::only($input, ['address', 'postcode', 'label']));
            $changes = $this->fieldChanges($address);

            if ($makePrimary && ! $address->is_primary) {
                $changes['primary_address'] = [$this->addresses->primary($patient)?->summary(), $address->summary()];
                $this->addresses->clearPrimary($patient);
                $address->forceFill(['is_primary' => true]);
            }

            if ($changes !== []) {
                $this->addresses->save($address);
                $this->patients->saveChanges($patient, $user, ChangeSource::EditAddress, $changes);
            }

            return $address;
        });
    }

    /** The only address may be removed. The patient then has the "No address" flag. */
    public function remove(string $patientId, string $addressId, User $user): Patient
    {
        return DB::transaction(function () use ($patientId, $addressId, $user): Patient {
            $patient = $this->patients->lockForEdit($patientId);
            $address = $this->addresses->findOrFail($patient, $addressId);

            if ($address->is_primary && $patient->addresses()->count() > 1) {
                throw $this->primaryNeeded();
            }

            $this->addresses->remove($address);
            $this->patients->saveChanges($patient, $user, ChangeSource::RemoveAddress, [
                'delivery_address' => [$address->summary(), null],
            ]);

            return $patient;
        });
    }

    /** @return array<string, array{0: ?string, 1: ?string}> */
    private function fieldChanges(PatientAddress $address): array
    {
        $changes = [];

        foreach (self::HISTORY_FIELDS as $column => $field) {
            if ($address->isDirty($column)) {
                $changes[$field] = [$address->getOriginal($column), $address->getAttribute($column)];
            }
        }

        return $changes;
    }

    private function primaryNeeded(): ApiException
    {
        return new ApiException('Choose another primary address first.', 409, errorCode: 'PRIMARY_ADDRESS_NEEDED');
    }
}
