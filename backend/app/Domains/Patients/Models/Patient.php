<?php

namespace App\Domains\Patients\Models;

use App\Domains\Patients\Enums\PatientStatus;
use App\Domains\Patients\Enums\PrescriptionType;
use App\Models\User;
use Database\Factories\PatientFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use LogicException;

/** Patients are marked inactive, never deleted. */
#[UseFactory(PatientFactory::class)]
class Patient extends Model
{
    /** @use HasFactory<PatientFactory> */
    use HasFactory, HasUuids;

    protected $guarded = ['*'];

    /** Only NhsNumber::for() decides how much of the number leaves the server. */
    protected $hidden = ['nhs_number'];

    protected static function booted(): void
    {
        static::deleting(fn () => throw new LogicException('Patients are never deleted.'));
    }

    protected function casts(): array
    {
        return [
            'prescription_type' => PrescriptionType::class,
            'status' => PatientStatus::class,
            'reminders_allowed' => 'boolean',
        ];
    }

    /** @return Attribute<string, string> */
    protected function fullName(): Attribute
    {
        return Attribute::set(fn (string $value) => ['full_name' => $value, 'name_key' => self::nameKey($value)]);
    }

    /** Names are compared without letter case or extra spaces. */
    public static function nameKey(string $name): string
    {
        return Str::lower(Str::squish($name));
    }

    public function isActive(): bool
    {
        return $this->status === PatientStatus::Active;
    }

    public function isLinked(): bool
    {
        return $this->linked_to_patient_id !== null;
    }

    /** @return list<string> The main record first, then the records linked to it. */
    public function recordIds(): array
    {
        $main = $this->mainRecord ?? $this;

        return [$main->id, ...$main->linkedRecords()->pluck('id')];
    }

    /** @return BelongsTo<GpSurgery, $this> */
    public function surgery(): BelongsTo
    {
        return $this->belongsTo(GpSurgery::class, 'gp_surgery_id');
    }

    /** @return BelongsTo<Gp, $this> */
    public function gp(): BelongsTo
    {
        return $this->belongsTo(Gp::class);
    }

    /** @return HasMany<PatientAddress, $this> Without removed ones, the primary first. */
    public function addresses(): HasMany
    {
        return $this->hasMany(PatientAddress::class)
            ->where('is_active', true)
            ->orderByDesc('is_primary')
            ->orderBy('created_at')
            ->orderBy('id');
    }

    /** @return BelongsTo<User, $this> */
    public function addedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsTo<Patient, $this> */
    public function mainRecord(): BelongsTo
    {
        return $this->belongsTo(self::class, 'linked_to_patient_id');
    }

    /** @return HasMany<Patient, $this> */
    public function linkedRecords(): HasMany
    {
        return $this->hasMany(self::class, 'linked_to_patient_id')->orderBy('code_number');
    }
}
