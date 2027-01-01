<?php

namespace App\Domains\Authentication\Models;

use Illuminate\Database\Eloquent\Model;

class UserType extends Model
{
    public const ADMINISTRATOR = 'administrator';

    public const DELIVERY_RIDER = 'delivery_rider';

    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = 'code';

    protected $keyType = 'string';

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function signsInToWebPanel(): bool
    {
        return $this->is_active && $this->channel === 'web' && $this->login_method === 'password';
    }
}
