<?php

namespace App\Domains\Inventory\Services;

use App\Domains\ActivityLogs\Enums\ActivityAction;
use App\Domains\ActivityLogs\Services\ActivityRecorder;
use App\Domains\ActivityLogs\Support\ActivityRecord;
use App\Domains\Inventory\Enums\MovementKind;
use App\Domains\Inventory\Enums\MovementReason;
use App\Domains\Inventory\Models\StockBatch;
use App\Domains\Inventory\Repositories\StockRepository;
use App\Domains\Inventory\Support\BatchPicker;
use App\Domains\Medicines\Models\Medicine;
use App\Models\User;
use App\Shared\Exceptions\ApiException;
use App\Shared\Support\UkDate;
use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;

/**
 * The only code that changes stock. Each change locks the medicine, and saves the batch and one
 * movement together. Orders uses it, so it must not use Orders.
 */
class StockService
{
    public function __construct(
        private readonly StockRepository $stock,
        private readonly ActivityRecorder $activity,
    ) {}

    /**
     * INV-07. A batch that is already known gets the quantity added.
     *
     * @param  array{batch_number: string, expires_on: string, quantity: int, reference: ?string, note: ?string, happened_on: string, request_id: string}  $input
     */
    public function receive(string $medicineId, array $input, User $user): Medicine
    {
        return $this->change($medicineId, function (Medicine $medicine) use ($input, $user): void {
            $batch = $this->stock->batchByNumber($medicine->id, $input['batch_number']);

            if ($this->isRepeated($input['request_id'], $medicine, MovementKind::StockIn, $input['quantity'], $batch)) {
                return;
            }

            if ($batch !== null && $batch->expires_on !== $input['expires_on']) {
                throw ValidationException::withMessages([
                    'expires_on' => $batch->expires_on === null
                        ? 'This batch has no expiry date yet. Correct the batch first.'
                        : 'This batch was saved with the expiry date '.$this->ukDate($batch->expires_on).'. Check the pack, or correct the batch.',
                ]);
            }

            $this->refuseTooMuch($medicine, $input['quantity'], 'quantity');
            $this->move(
                $medicine,
                $batch ?? (new StockBatch)->forceFill([
                    'medicine_id' => $medicine->id,
                    'batch_number' => $input['batch_number'],
                    'expires_on' => $input['expires_on'],
                    'quantity' => 0,
                ]),
                MovementKind::StockIn,
                $input['quantity'],
                $user,
                ['reference' => $input['reference'], 'note' => $input['note'], 'happened_on' => $input['happened_on'], 'request_id' => $input['request_id']],
            );
        });
    }

    /**
     * INV-08. Expired stock leaves this way too.
     *
     * @param  array{batch_id: string, quantity: int, reason: MovementReason, note: ?string, happened_on: string, request_id: string}  $input
     */
    public function remove(string $medicineId, array $input, User $user): Medicine
    {
        return $this->change($medicineId, function (Medicine $medicine) use ($input, $user): void {
            $batch = $this->stock->batchOrFail($medicine->id, $input['batch_id']);

            if ($this->isRepeated($input['request_id'], $medicine, MovementKind::StockOut, -$input['quantity'], $batch)) {
                return;
            }

            if ($input['quantity'] > $batch->quantity) {
                throw ValidationException::withMessages([
                    'quantity' => "Only {$medicine->unit->quantity($batch->quantity)} of this batch ".($batch->quantity === 1 ? 'is' : 'are').' in stock.',
                ]);
            }

            $this->move($medicine, $batch, MovementKind::StockOut, -$input['quantity'], $user, [
                'reason' => $input['reason'], 'note' => $input['note'], 'happened_on' => $input['happened_on'], 'request_id' => $input['request_id'],
            ]);
        });
    }

    /**
     * INV-10, INV-11
     *
     * @param  array{batch_id: string, counted_quantity: int, seen_quantity: int, reason: MovementReason, note: ?string, happened_on: string, request_id: string}  $input
     */
    public function adjust(string $medicineId, array $input, User $user): Medicine
    {
        return $this->change($medicineId, function (Medicine $medicine) use ($input, $user): void {
            $batch = $this->stock->batchOrFail($medicine->id, $input['batch_id']);
            $change = $input['counted_quantity'] - $input['seen_quantity'];

            if ($this->isRepeated($input['request_id'], $medicine, MovementKind::Adjustment, $change, $batch)) {
                return;
            }

            // If an order took stock since the person looked, their count would hide that.
            if ($batch->quantity !== $input['seen_quantity']) {
                throw new ApiException(
                    "The stock changed to {$batch->quantity} in the meantime. Check your count and save again.",
                    409,
                    ['quantity' => $batch->quantity],
                    errorCode: 'STOCK_CHANGED',
                );
            }

            if ($change === 0) {
                throw ValidationException::withMessages(['counted_quantity' => "The stock is already {$batch->quantity}."]);
            }

            $this->refuseTooMuch($medicine, $change, 'counted_quantity');
            $this->move($medicine, $batch, MovementKind::Adjustment, $change, $user, [
                'reason' => $input['reason'], 'note' => $input['note'], 'happened_on' => $input['happened_on'], 'request_id' => $input['request_id'],
            ]);
        });
    }

    /**
     * INV-41: another number or date, such as after a typing mistake. The history keeps the old one.
     *
     * @param  array{batch_number: string, expires_on: string}  $input
     */
    public function correctBatch(string $medicineId, string $batchId, array $input, User $user): Medicine
    {
        return $this->change($medicineId, function (Medicine $medicine) use ($batchId, $input, $user): void {
            $batch = $this->stock->batchOrFail($medicine->id, $batchId);
            $other = $this->stock->batchByNumber($medicine->id, $input['batch_number']);

            if ($other !== null && $other->id !== $batch->id) {
                throw ValidationException::withMessages(['batch_number' => 'This medicine already has a batch with this number.']);
            }

            $before = $this->describe($batch);
            $batch->forceFill($input);

            if (! $batch->isDirty()) {
                return;
            }

            $this->move($medicine, $batch, MovementKind::BatchCorrected, 0, $user, [
                'note' => "Was: {$before}. Now: {$this->describe($batch)}.",
            ]);
        });
    }

    /**
     * Call inside a transaction. The medicines and their batches stay locked until it ends.
     *
     * @param  list<string>  $medicineIds
     * @return Collection<string, Medicine> By ID.
     */
    public function lock(array $medicineIds): Collection
    {
        return $this->stock->lock($medicineIds);
    }

    /**
     * INV-09. Call after lock() and after checking that there is enough.
     *
     * @param  ?list<array{batch_id: string, quantity: int}>  $picks  What the person took. Null
     *                                                                for the batches that expire first.
     * @return int The stock that is left to dispense.
     */
    public function dispense(Medicine $medicine, string $orderItemId, int $quantity, ?array $picks, User $user): int
    {
        if ($quantity < 1 || $quantity > $medicine->usableStock()) {
            throw new LogicException('Check the stock before taking it.');
        }

        $batches = $medicine->usableBatches()->keyBy('id');
        $picks ??= BatchPicker::suggest($batches, $quantity);

        if (array_sum(array_column($picks, 'quantity')) !== $quantity) {
            throw ValidationException::withMessages([
                'batches' => "{$medicine->fullLabel()}: choose batches for exactly {$medicine->unit->quantity($quantity)}.",
            ]);
        }

        foreach ($picks as $pick) {
            $batch = $batches->get($pick['batch_id']);

            // Used up or changed by somebody else since the page was opened, or expired.
            if ($batch === null || $batch->quantity < $pick['quantity']) {
                throw new ApiException(
                    "{$medicine->fullLabel()}: a chosen batch does not have enough stock any more. Check the batches and finish again.",
                    409,
                    errorCode: 'BATCH_CHANGED',
                );
            }

            $this->move($medicine, $batch, MovementKind::Dispensed, -$pick['quantity'], $user, ['order_item_id' => $orderItemId]);
        }

        return $medicine->usableStock();
    }

    /** @param Closure(Medicine): void $change */
    private function change(string $medicineId, Closure $change): Medicine
    {
        return DB::transaction(function () use ($medicineId, $change): Medicine {
            // Locked before anything else is read, so that what follows is not out of date.
            $medicine = $this->stock->lock([$medicineId])->first()
                ?? throw (new ModelNotFoundException)->setModel(Medicine::class);
            $change($medicine);

            return $medicine;
        });
    }

    /** @param array<string, mixed> $details */
    private function move(Medicine $medicine, StockBatch $batch, MovementKind $kind, int $change, User $user, array $details): void
    {
        // Counted from the rows that lock() read. This batch may not be one of them.
        $stockBefore = $medicine->stockOnShelf();
        $batchBefore = $kind === MovementKind::BatchCorrected ? $batch->getOriginal() : [];
        $this->stock->saveBatch($batch, ['quantity' => $batch->quantity + $change]);
        $this->stock->addMovement([
            'medicine_id' => $medicine->id,
            'batch_id' => $batch->id,
            'kind' => $kind,
            'quantity_change' => $change,
            'stock_after' => $stockBefore + $change,
            'done_by' => $user->id,
            'happened_on' => UkDate::today(),
            ...$details,
        ]);

        $action = match ($kind) {
            MovementKind::StockIn => ActivityAction::InventoryStockAdded,
            MovementKind::StockOut => ActivityAction::InventoryStockTaken,
            MovementKind::Adjustment => ActivityAction::InventoryStockCorrected,
            MovementKind::BatchCorrected => ActivityAction::InventoryBatchChanged,
            // Part of finishing an order, which has an entry.
            MovementKind::Dispensed, MovementKind::Opening => null,
        };

        if ($action !== null) {
            $this->activity->record($action, $user, new ActivityRecord($medicine->product_code, 'stock', $medicine->id), [
                'stock' => [$stockBefore, $stockBefore + $change],
                'batch_number' => [$batchBefore['batch_number'] ?? null, $batch->batch_number],
                'expires_on' => [$batchBefore['expires_on'] ?? null, $batch->expires_on],
                'reason' => [null, $details['reason'] ?? null],
            ]);
        }

        $others = $medicine->batches->reject(fn (StockBatch $known) => $known->id === $batch->id);
        $medicine->setRelation('batches', $others->push($batch)->values());
    }

    /**
     * INV-13: true when this form was saved already, for example after a double click.
     */
    private function isRepeated(string $requestId, Medicine $medicine, MovementKind $kind, int $change, ?StockBatch $batch): bool
    {
        $movement = $this->stock->movementOfRequest($requestId);

        if ($movement === null) {
            return false;
        }

        if ($movement->medicine_id !== $medicine->id || $movement->kind !== $kind
            || $movement->quantity_change !== $change || $movement->batch_id !== $batch?->id) {
            throw new ApiException('This form was already saved with other values. Close it and start again.', 409, errorCode: 'REQUEST_ID_USED');
        }

        return true;
    }

    private function refuseTooMuch(Medicine $medicine, int $change, string $field): void
    {
        if ($medicine->stockOnShelf() + $change > config('inventory.max_stock')) {
            throw ValidationException::withMessages([$field => 'This number is too high.']);
        }
    }

    private function describe(StockBatch $batch): string
    {
        $number = $batch->batch_number === '' ? 'no batch number' : $batch->batch_number;

        return $number.', '.($batch->expires_on === null ? 'no expiry date' : 'expires on '.$this->ukDate($batch->expires_on));
    }

    private function ukDate(string $date): string
    {
        return implode('/', array_reverse(explode('-', $date)));
    }
}
