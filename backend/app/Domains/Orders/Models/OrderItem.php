<?php

namespace App\Domains\Orders\Models;

use App\Domains\Medicines\Enums\MedicineUnit;
use App\Domains\Medicines\Models\Medicine;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One medicine of an order, copied from the medicines list. */
class OrderItem extends Model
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
            'checked_at' => 'datetime',
            'stock_left' => 'integer',
        ];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<Medicine, $this> Only for the stock. The name comes from the copy. */
    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class);
    }

    /** "Metformin 500 mg" */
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
