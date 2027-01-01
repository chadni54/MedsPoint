<?php

namespace App\Domains\Medicines\Models;

use App\Domains\Inventory\Models\StockBatch;
use App\Domains\Medicines\Enums\DosageForm;
use App\Domains\Medicines\Enums\MedicineUnit;
use App\Models\User;
use Database\Factories\MedicineFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

#[UseFactory(MedicineFactory::class)]
class Medicine extends Model
{
    /** @use HasFactory<MedicineFactory> */
    use HasFactory, HasUuids;

    /** What medicines from before these fields may not have. Each one tells two products apart. */
    public const DETAILS = ['product_name', 'dosage_form', 'pack_size'];

    protected $guarded = ['*'];

    protected static function booted(): void
    {
        static::saving(function (Medicine $medicine): void {
            $medicine->unique_key = $medicine->uniqueKey();
        });
    }

    /**
     * MED-09: two medicines with the same key are the same one.
     *
     * @param  list<string>  $without  Of DETAILS, as if they were not filled in.
     */
    public function uniqueKey(array $without = []): string
    {
        $details = ['product_name' => $this->product_name, 'dosage_form' => $this->dosage_form?->value, 'pack_size' => $this->pack_size];
        $parts = [
            $this->name, $this->strength, $this->unit->value,
            ...array_values([...$details, ...array_fill_keys($without, null)]),
        ];

        // A "|" in a name must not look like the next part.
        return implode('|', array_map(self::plain(...), $parts));
    }

    /** Without letter case and spaces, so "20mg" is "20 mg". */
    public static function plain(string|int|null $text): string
    {
        return str_replace('|', '/', preg_replace('/\s+/u', '', Str::lower((string) $text)));
    }

    protected function casts(): array
    {
        return [
            'dosage_form' => DosageForm::class,
            'unit' => MedicineUnit::class,
            'pack_size' => 'integer',
            'is_active' => 'boolean',
            'minimum_stock' => 'integer',
            'reorder_level' => 'integer',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function addedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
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

    /**
     * How many of the unit are in one box. Null when nobody entered the pack size. Something that
     * is counted in packs has one in each box, whatever the pack holds.
     */
    public function boxSize(): ?int
    {
        return $this->unit === MedicineUnit::Packs ? 1 : $this->pack_size;
    }

    /**
     * Where two products must not be mixed up: "Atorvastatin 20 mg tablets", or with a brand
     * "Omeprazole 20 mg (Losec 20 mg capsules)".
     */
    public function fullLabel(): string
    {
        return self::describe($this->name, $this->strength, $this->product_name, $this->dosage_form);
    }

    public static function describe(string $name, string $strength, ?string $productName, ?DosageForm $form): string
    {
        $label = trim("{$name} {$strength}");
        $product = self::plain($productName);
        // The name on the pack often says all of it. Then nothing is written twice.
        $isFullName = $product !== '' && str_starts_with($product, self::plain($label));
        $details = implode(', ', array_filter([
            $isFullName ? null : $productName,
            $form !== null && str_contains($product, self::plain($form->label())) ? null : $form?->label(),
        ]));

        return ($isFullName ? $productName : $label).($details === '' ? '' : " ({$details})");
    }

    /**
     * Without the product name on purpose: a brand and its generic are the same treatment.
     * The same for "Omeprazole 20 mg" as tablets and as capsules.
     */
    public function nameKey(): string
    {
        return Str::lower(Str::squish($this->label()));
    }
}
