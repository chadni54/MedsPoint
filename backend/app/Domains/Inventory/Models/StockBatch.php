<?php

namespace App\Domains\Inventory\Models;

use App\Shared\Support\UkDate;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/** "expires_on" stays "YYYY-MM-DD" text, so no time zone moves it. */
class StockBatch extends Model
{
    use HasUuids;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['quantity' => 'integer'];
    }

    /** It may still be used on the expiry date itself. */
    public function isExpired(): bool
    {
        return $this->expires_on !== null && $this->expires_on < UkDate::today();
    }

    public function expiresSoon(): bool
    {
        $limit = CarbonImmutable::parse(UkDate::today())->addDays(config('inventory.expiring_days'))->toDateString();

        return $this->expires_on !== null && ! $this->isExpired() && $this->expires_on <= $limit;
    }

    /** "Batch AB123" */
    public function label(): string
    {
        return $this->batch_number === '' ? 'Stock without a batch number' : "Batch {$this->batch_number}";
    }
}
