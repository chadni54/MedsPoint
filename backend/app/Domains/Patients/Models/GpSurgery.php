<?php

namespace App\Domains\Patients\Models;

use Database\Factories\GpSurgeryFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[UseFactory(GpSurgeryFactory::class)]
class GpSurgery extends Model
{
    /** @use HasFactory<GpSurgeryFactory> */
    use HasFactory, HasUuids;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'version' => 'integer'];
    }

    /** @return HasMany<Gp, $this> */
    public function gps(): HasMany
    {
        return $this->hasMany(Gp::class)->orderBy('full_name');
    }
}
