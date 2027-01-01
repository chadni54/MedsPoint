<?php

namespace App\Domains\Reminders\Models;

use App\Domains\Medicines\Enums\MedicineUnit;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/** One medicine of a reminder, copied from the order. */
class ReminderMedicine extends Model
{
    use HasUuids;

    public $timestamps = false;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'quantity_unit' => MedicineUnit::class,
            'days_of_supply' => 'integer',
        ];
    }

    /** "Omeprazole 20 mg" */
    public function label(): string
    {
        return trim("{$this->medicine_name} {$this->strength}");
    }

    /** "30 tablets" */
    public function quantityLabel(): string
    {
        return $this->quantity_unit->quantity($this->quantity);
    }
}
