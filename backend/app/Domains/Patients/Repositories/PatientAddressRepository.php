<?php

namespace App\Domains\Patients\Repositories;

use App\Domains\Patients\Models\Patient;
use App\Domains\Patients\Models\PatientAddress;
use App\Models\User;

/** Call these inside a transaction that holds the patient's row. */
class PatientAddressRepository
{
    /** An address of another patient, or a removed one, is not found. */
    public function findOrFail(Patient $patient, string $addressId): PatientAddress
    {
        return $patient->addresses()->findOrFail($addressId);
    }

    public function primary(Patient $patient): ?PatientAddress
    {
        return $patient->addresses()->where('is_primary', true)->first();
    }

    /** @param array<string, mixed> $attributes */
    public function create(Patient $patient, array $attributes, User $user): PatientAddress
    {
        $address = (new PatientAddress)->forceFill([
            ...$attributes,
            'patient_id' => $patient->id,
            'is_active' => true,
            'created_by' => $user->id,
        ]);
        $address->save();

        return $address;
    }

    public function save(PatientAddress $address): void
    {
        $address->save();
    }

    /** The old one must be cleared first: the database allows one primary address. */
    public function clearPrimary(Patient $patient): void
    {
        $patient->addresses()->reorder()->where('is_primary', true)->update(['is_primary' => false]);
    }

    public function remove(PatientAddress $address): void
    {
        $address->forceFill(['is_active' => false, 'is_primary' => false])->save();
    }
}
