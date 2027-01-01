<?php

namespace App\Domains\Inventory\Support;

use App\Domains\Inventory\Models\StockBatch;
use Illuminate\Support\Collection;

class BatchPicker
{
    /**
     * The batch that expires first is used first. Stock without a date is older than batches,
     * so it goes before them. Stops early when there is not enough.
     *
     * @param  Collection<int, StockBatch>  $usable
     * @return list<array{batch_id: string, quantity: int}>
     */
    public static function suggest(Collection $usable, int $needed): array
    {
        $picks = [];

        foreach ($usable->sortBy(fn (StockBatch $batch) => [$batch->expires_on ?? '', $batch->batch_number]) as $batch) {
            if ($needed === 0) {
                break;
            }

            $quantity = min($needed, $batch->quantity);
            $picks[] = ['batch_id' => $batch->id, 'quantity' => $quantity];
            $needed -= $quantity;
        }

        return $picks;
    }
}
