<?php

namespace App\Domains\Patients\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** One line of the change history. Rows are only ever added. */
class PatientChange extends Model
{
    public const UPDATED_AT = null;

    public const BY_USER = 'user';

    public const BY_PATIENT = 'patient';

    protected $guarded = ['*'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('The change history cannot be edited.'));
        static::deleting(fn () => throw new LogicException('The change history cannot be deleted.'));
    }

    /** @return BelongsTo<Patient, $this> */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
