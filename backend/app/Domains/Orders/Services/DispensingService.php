<?php

namespace App\Domains\Orders\Services;

use App\Domains\Inventory\Services\StockService;
use App\Domains\Orders\Enums\OrderEventType;
use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Models\OrderItem;
use App\Domains\Orders\Repositories\OrderEventRepository;
use App\Domains\Orders\Repositories\OrderRepository;
use App\Models\User;
use App\Shared\Exceptions\ApiException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Every step locks the order first, so a second click or a second person is refused. */
class DispensingService
{
    public function __construct(
        private readonly OrderRepository $orders,
        private readonly OrderEventRepository $events,
        private readonly OrderAccess $access,
        private readonly StockService $stock,
    ) {}

    /** OR-32, OR-35. The stock is only looked at. Finish takes it. */
    public function start(string $id, User $user): Order
    {
        return DB::transaction(function () use ($id, $user): Order {
            $order = $this->orders->lockOrFail($id);

            if ($order->status !== OrderStatus::Received) {
                throw $this->access->wrongStatus($order);
            }

            $shortages = $order->load('items.medicine.batches')->shortages();

            if ($shortages !== []) {
                throw $this->access->notEnoughStock($shortages);
            }

            $order->forceFill([
                'status' => OrderStatus::Dispensing,
                'dispensing_started_at' => now(),
                'dispensing_started_by' => $user->id,
            ]);
            $this->access->save($order);
            $this->events->record($order, OrderEventType::DispensingStarted, $user);

            return $order;
        });
    }

    /** OR-36: one medicine at a time, so that two people never undo each other's ticks. */
    public function check(string $id, string $itemId, bool $isChecked, User $user): OrderItem
    {
        return DB::transaction(function () use ($id, $itemId, $isChecked, $user): OrderItem {
            $order = $this->lockWhileDispensing($id);
            $item = $order->items->firstWhere('id', $itemId)
                ?? throw (new ModelNotFoundException)->setModel(OrderItem::class);

            // A second tick keeps the person who checked it first.
            if (($item->checked_at !== null) !== $isChecked) {
                $this->orders->updateItem($item, [
                    'checked_at' => $isChecked ? now() : null,
                    'checked_by' => $isChecked ? $user->id : null,
                ]);
            }

            return $item;
        });
    }

    /**
     * OR-38 to OR-40: all or nothing.
     *
     * @param  array<string, list<array{batch_id: string, quantity: int}>>  $picks  Order item ID =>
     *                                                                              the batches that were used. Without them, those that expire first.
     */
    public function finish(string $id, array $picks, User $user): Order
    {
        return DB::transaction(function () use ($id, $picks, $user): Order {
            $order = $this->lockWhileDispensing($id);
            $this->refuseUnchecked($order);

            if (array_diff(array_keys($picks), $order->items->modelKeys()) !== []) {
                throw ValidationException::withMessages(['batches' => 'Choose batches only for medicines of this order.']);
            }

            // From here nobody else can take this stock.
            $stock = $this->stock->lock($order->items->pluck('medicine_id')->all());
            $shortages = $order->shortages($stock);

            if ($shortages !== []) {
                throw $this->access->notEnoughStock($shortages);
            }

            foreach ($order->items as $item) {
                $left = $this->stock->dispense($stock[$item->medicine_id], $item->id, $item->quantity, $picks[$item->id] ?? null, $user);
                $this->orders->updateItem($item, ['stock_left' => $left]);
            }

            $order->forceFill(['dispensed_at' => now(), 'dispensed_by' => $user->id]);
            $this->access->save($order);
            $this->events->record($order, OrderEventType::DispensingFinished, $user);

            return $order;
        }, OrderAccess::TRIES);
    }

    /** Only the status. The Packages module adds the barcode when it is built. */
    public function pack(string $id, User $user): Order
    {
        return DB::transaction(function () use ($id, $user): Order {
            $order = $this->orders->lockOrFail($id);

            if ($order->status !== OrderStatus::Dispensing) {
                throw $this->access->wrongStatus($order);
            }

            if (! $order->isDispensed()) {
                throw new ApiException('Finish dispensing before you pack this order.', 409, errorCode: 'NOT_DISPENSED');
            }

            $order->forceFill(['status' => OrderStatus::Packed]);
            $this->access->save($order);
            $this->events->record($order, OrderEventType::Packed, $user);

            return $order;
        });
    }

    private function lockWhileDispensing(string $id): Order
    {
        $order = $this->orders->lockOrFail($id);

        if ($order->status !== OrderStatus::Dispensing || $order->isDispensed()) {
            throw $this->access->wrongStatus($order);
        }

        return $order;
    }

    private function refuseUnchecked(Order $order): void
    {
        $names = $order->items
            ->filter(fn (OrderItem $item) => $item->checked_at === null)
            ->map(fn (OrderItem $item) => $item->label())
            ->values();

        if ($names->isNotEmpty()) {
            throw new ApiException(
                ($names->count() === 1 ? '1 medicine is' : "{$names->count()} medicines are")
                    ." not checked. Check {$names->join(', ', ' and ')} before you finish dispensing.",
                422,
                ['medicines' => $names->all()],
                errorCode: 'MEDICINES_NOT_CHECKED',
            );
        }
    }
}
