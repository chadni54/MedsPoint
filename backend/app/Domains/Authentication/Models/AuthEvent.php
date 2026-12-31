<?php

namespace App\Domains\Authentication\Models;

use App\Domains\Authentication\Enums\AuthEventType;
use Illuminate\Database\Eloquent\Model;

/** One line of the activity log. Rows are only ever added. */
class AuthEvent extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['event' => AuthEventType::class, 'details' => 'array'];
    }
}
