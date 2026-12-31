<?php

namespace App\Domains\Patients\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/** Removing an address sets is_active to false. */
class PatientAddress extends Model
{
    use HasUuids;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['is_primary' => 'boolean', 'is_active' => 'boolean'];
    }

    /** "Work: 1 Test Street, Manchester, M1 1AE", for the change history. */
    public function summary(): string
    {
        return ($this->label === null ? '' : "{$this->label}: ")."{$this->address}, {$this->postcode}";
    }
}
