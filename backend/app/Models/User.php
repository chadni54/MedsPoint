<?php

namespace App\Models;

use App\Domains\Authentication\Enums\UserStatus;
use App\Domains\Authentication\Models\UserType;
use App\Domains\Riders\Models\RiderProfile;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;
use LogicException;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasUuids, Notifiable;

    /**
     * User type, status and password decide what a person can do, so they are never
     * mass assignable. Services set them with forceFill().
     *
     * @var list<string>
     */
    protected $fillable = [
        'full_name',
        'email',
        'phone',
    ];

    /** @var list<string> */
    protected $hidden = [
        'password',
    ];

    /** "Remember me" is a longer session, not Laravel's remember cookie. */
    protected $rememberTokenName = '';

    protected static function booted(): void
    {
        static::deleting(fn () => throw new LogicException('Users are never deleted. Make them inactive.'));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'status' => UserStatus::class,
            'status_changed_at' => 'datetime',
            'locked_until' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    /** @return Attribute<?string, ?string> */
    protected function email(): Attribute
    {
        return Attribute::set(fn (?string $value) => $value === null ? null : self::normalizeEmail($value));
    }

    public static function normalizeEmail(string $email): string
    {
        return Str::lower(trim($email));
    }

    /** @return BelongsTo<UserType, $this> */
    public function type(): BelongsTo
    {
        return $this->belongsTo(UserType::class, 'user_type', 'code');
    }

    /** @return BelongsTo<User, $this> Nobody for the first Administrator. */
    public function addedBy(): BelongsTo
    {
        return $this->belongsTo(self::class, 'created_by');
    }

    /** @return HasOne<RiderProfile, $this> Only riders have one. */
    public function riderProfile(): HasOne
    {
        return $this->hasOne(RiderProfile::class);
    }

    public function canUseWebPanel(): bool
    {
        return $this->status === UserStatus::Active && $this->type->signsInToWebPanel();
    }

    public function isSignInBlocked(): bool
    {
        return $this->locked_until?->isFuture() ?? false;
    }

    /** @return list<string> */
    public function permissionCodes(): array
    {
        return DB::table('user_type_permissions')
            ->where('user_type', $this->user_type)
            ->orderBy('permission_code')
            ->pluck('permission_code')
            ->all();
    }

    public function hasPermission(string $code): bool
    {
        return DB::table('user_type_permissions')
            ->where('user_type', $this->user_type)
            ->where('permission_code', $code)
            ->exists();
    }
}
