<?php

namespace App\Domains\Medicines\Models;

use App\Domains\Inventory\Models\StockBatch;
use App\Domains\Medicines\Enums\MedicineUnit;
use Database\Factories\MedicineFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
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
        return [
            'unit' => MedicineUnit::class,
            'pack_size' => 'integer',
            'is_active' => 'boolean',
            'minimum_stock' => 'integer',
            'reorder_level' => 'integer',
        ];
    }

    /** @return HasMany<StockBatch, $this> The ones with stock. Without an expiry date first, then the earliest. */
    public function batches(): HasMany
    {
        return $this->hasMany(StockBatch::class)->where('quantity', '>', 0)->orderBy('expires_on')->orderBy('batch_number');
    }

    /** @return Collection<int, StockBatch> What may be dispensed today. */
    public function usableBatches(): Collection
    {
        return $this->batches->toBase()->reject(fn (StockBatch $batch) => $batch->isExpired() || $batch->quantity === 0)->values();
    }

    /** What "in stock" means everywhere: expired batches never count. */
    public function usableStock(): int
    {
        return $this->usableBatches()->sum('quantity');
    }

    /** Expired batches included. */
    public function stockOnShelf(): int
    {
        return $this->batches->sum('quantity');
    }

    public function expiredStock(): int
    {
        return $this->stockOnShelf() - $this->usableStock();
    }

    public function expiringStock(): int
    {
        return $this->batches->filter(fn (StockBatch $batch) => $batch->expiresSoon())->sum('quantity');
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
