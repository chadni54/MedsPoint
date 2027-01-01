<?php

namespace App\Domains\Inventory\Models;

use App\Domains\Inventory\Enums\MovementKind;
use App\Domains\Inventory\Enums\MovementReason;
use App\Domains\Orders\Models\OrderItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** One change of the stock. A mistake is corrected with a new movement. "happened_on" stays "YYYY-MM-DD" text. */
class StockMovement extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['*'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Stock movements are never changed.'));
        static::deleting(fn () => throw new LogicException('Stock movements are never deleted.'));
    }

    protected function casts(): array
    {
        return [
            'kind' => MovementKind::class,
            'reason' => MovementReason::class,
            'quantity_change' => 'integer',
            'stock_after' => 'integer',
        ];
    }

    /** @return BelongsTo<StockBatch, $this> */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(StockBatch::class, 'batch_id');
    }

    /** @return BelongsTo<OrderItem, $this> */
    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    /** @return BelongsTo<User, $this> */
    public function doneBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'done_by');
    }
}
