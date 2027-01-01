<?php

namespace App\Domains\Inventory\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** The one row of forecast settings. */
class InventorySettings extends Model
{
    public const CREATED_AT = null;

    public $incrementing = false;

    protected $table = 'inventory_settings';

    protected $guarded = ['*'];

    protected static function booted(): void
    {
        static::deleting(fn () => throw new LogicException('The settings are never deleted.'));
    }

    protected function casts(): array
    {
        return ['safety_buffer_percent' => 'integer'];
    }

    /** @return BelongsTo<User, $this> */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
