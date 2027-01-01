<?php

namespace App\Domains\Packages\Models;

use App\Domains\Orders\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** A packed order with a barcode. Its status is the status of the order. */
class Package extends Model
{
    use HasUuids;

    protected $guarded = ['*'];

    protected static function booted(): void
    {
        static::deleting(fn () => throw new LogicException('Packages are never deleted.'));
    }

    protected function casts(): array
    {
        return ['ready_at' => 'datetime'];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<User, $this> */
    public function packedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'packed_by');
    }
}
