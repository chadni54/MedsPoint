<?php

namespace App\Domains\Riders\Models;

use App\Domains\Riders\Enums\PinStatus;
use App\Domains\Riders\Enums\RiderType;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/** What a rider has besides a user. Every user of the type delivery_rider has one. */
class RiderProfile extends Model
{
    public $incrementing = false;

    protected $primaryKey = 'user_id';

    protected $keyType = 'string';

    protected $guarded = ['*'];

    protected $hidden = ['pin_hash'];

    protected static function booted(): void
    {
        static::deleting(fn () => throw new LogicException('Riders are never deleted.'));
    }

    protected function casts(): array
    {
        return [
            'rider_type' => RiderType::class,
            'must_change_pin' => 'boolean',
            'pin_locked_at' => 'datetime',
            'is_available' => 'boolean',
            'availability_changed_at' => 'datetime',
        ];
    }

    public function pinStatus(): PinStatus
    {
        return match (true) {
            $this->pin_locked_at !== null => PinStatus::Locked,
            $this->must_change_pin => PinStatus::Temporary,
            default => PinStatus::Set,
        };
    }
}
