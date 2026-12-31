<?php

namespace App\Domains\Medicines\Services;

use App\Domains\Medicines\Models\Medicine;
use App\Domains\Medicines\Repositories\MedicineRepository;
use App\Shared\Exceptions\ApiException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use LogicException;

/** One stock number for each medicine. The Inventory module extends this when it is built. */
class StockService
{
    public function __construct(private readonly MedicineRepository $medicines) {}

    /**
     * Saves a new count.
     *
     * @param  int  $seen  The number the person saw. If an order took stock since then, the
     *                     new count would hide that, so it is refused.
     */
    public function change(string $medicineId, int $seen, int $new): Medicine
    {
        return DB::transaction(function () use ($medicineId, $seen, $new): Medicine {
            $this->medicines->findOrFail($medicineId);
            $medicine = $this->medicines->lockMany([$medicineId])->first();

            if ($medicine->stock_quantity !== $seen) {
                throw new ApiException(
                    "The stock changed to {$medicine->stock_quantity} in the meantime. Check your count and save again.",
                    409,
                    ['stock_quantity' => $medicine->stock_quantity],
                    errorCode: 'STOCK_CHANGED',
                );
            }

            return $this->medicines->save($medicine, ['stock_quantity' => $new]);
        });
    }

    /**
     * Call inside a transaction. The rows stay locked until it ends.
     *
     * @param  list<string>  $medicineIds
     * @return Collection<string, Medicine> By ID.
     */
    public function lock(array $medicineIds): Collection
    {
        return $this->medicines->lockMany($medicineIds);
    }

    /** Call after lock() and after checking the number. Returns the stock that is left. */
    public function take(Medicine $medicine, int $quantity): int
    {
        if ($quantity < 1 || $quantity > $medicine->stock_quantity) {
            throw new LogicException('Check the stock before taking it.');
        }

        return $this->medicines
            ->save($medicine, ['stock_quantity' => $medicine->stock_quantity - $quantity])
            ->stock_quantity;
    }
}
