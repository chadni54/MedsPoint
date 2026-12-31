<?php

namespace App\Domains\GpRequests\Models;

use App\Domains\GpRequests\Enums\ItemDecision;
use App\Domains\Medicines\Enums\MedicineUnit;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/** One medicine of a request, copied from the medicines list. */
class GpRequestItem extends Model
{
    use HasUuids;

    public $timestamps = false;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'quantity_unit' => MedicineUnit::class,
            'decision' => ItemDecision::class,
        ];
    }

    /** "Omeprazole 20 mg" */
    public function label(): string
    {
        return trim("{$this->medicine_name} {$this->strength}");
    }

    /** "28 tablets" */
    public function quantityLabel(): string
    {
        return $this->quantity_unit->quantity($this->quantity);
    }
}
