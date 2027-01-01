<?php

namespace App\Domains\Settings\Models;

use App\Domains\Settings\Enums\PatientMessage;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PatientMessageSetting extends Model
{
    public const CREATED_AT = null;

    public $incrementing = false;

    protected $primaryKey = 'message';

    protected $keyType = 'string';

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['by_email' => 'boolean', 'version' => 'integer'];
    }

    public function message(): PatientMessage
    {
        return PatientMessage::from($this->getKey());
    }

    /** @return BelongsTo<User, $this> */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
