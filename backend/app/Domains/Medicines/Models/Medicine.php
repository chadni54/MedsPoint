<?php

namespace App\Domains\Medicines\Models;

use App\Domains\Medicines\Enums\MedicineUnit;
use Database\Factories\MedicineFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

#[UseFactory(MedicineFactory::class)]
class Medicine extends Model
{
    /** @use HasFactory<MedicineFactory> */
    use HasFactory, HasUuids;

    protected $guarded = ['*'];

    protected static function booted(): void
    {
        static::saving(function (Medicine $medicine): void {
            $parts = [$medicine->name, $medicine->strength, $medicine->unit->value];
            $medicine->unique_key = preg_replace('/\s+/u', '', Str::lower(implode('|', $parts)));
        });
    }

    protected function casts(): array
    {
        return ['unit' => MedicineUnit::class, 'is_active' => 'boolean', 'stock_quantity' => 'integer'];
    }

    /** "Omeprazole 20 mg" */
    public function label(): string
    {
        return trim("{$this->name} {$this->strength}");
    }

    /** The same for "Omeprazole 20 mg" as tablets and as capsules. */
    public function nameKey(): string
    {
        return Str::lower(Str::squish($this->label()));
    }
}
