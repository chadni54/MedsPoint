<?php

namespace App\Domains\ActivityLogs\Models;

use App\Domains\ActivityLogs\Enums\ActivityAction;
use App\Domains\ActivityLogs\Enums\ActivityModule;
use App\Domains\Authentication\Models\UserType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** One thing that somebody did. Rows are only ever added. */
class ActivityLog extends Model
{
    public $timestamps = false;

    protected $guarded = ['*'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Activity logs cannot be edited.'));
        static::deleting(fn () => throw new LogicException('Activity logs cannot be deleted.'));
    }

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'module' => ActivityModule::class,
            'action' => ActivityAction::class,
            'changes' => 'array',
        ];
    }

    /** @return BelongsTo<UserType, $this> The role at that time. */
    public function role(): BelongsTo
    {
        return $this->belongsTo(UserType::class, 'user_type', 'code');
    }
}
