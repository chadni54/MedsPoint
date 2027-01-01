<?php

namespace Tests\Feature\Inventory;

use App\Domains\Inventory\Models\StockMovement;
use App\Domains\Orders\Models\Order;
use Illuminate\Support\Str;
use LogicException;

class ChangeStockTest extends InventoryTestCase
{
    /** INV-07, INV-13, INV-14 */
    public function test_stock_in_once_for_each_form(): void
    {
        $this->stockIn(100, ' ab 1 ', changes: ['reference' => 'DN-1', 'note' => 'Morning delivery'])
            ->assertOk()
            ->assertJsonPath('message', 'Stock updated')
            ->assertJsonPath('data.medicine.stock_quantity', 100)
            ->assertJsonPath('data.medicine.batches.0.batch_number', 'AB 1');
        $id = ['request_id' => (string) Str::uuid()];
        $this->stockIn(50, 'AB 1', changes: $id)->assertOk();
        $this->stockIn(50, 'AB 1', changes: $id)->assertOk()->assertJsonPath('data.medicine.stock_quantity', 150);
        $this->stockIn(60, 'AB 1', changes: $id)->assertConflict()->assertJsonPath('code', 'REQUEST_ID_USED');

        $this->browser->get($this->url('movements'))
            ->assertJsonPath('data.meta.total', 2)
            ->assertJsonPath('data.movements.0.stock_after', 150)
            ->assertJsonPath('data.movements.1', [
                'id' => StockMovement::query()->min('id'), 'kind' => 'stock_in', 'quantity_change' => 100, 'stock_after' => 100,
                'batch_number' => 'AB 1', 'reason' => null, 'reference' => 'DN-1', 'note' => 'Morning delivery', 'order' => null,
                'done_by' => $this->user->full_name, 'happened_on' => '2026-12-22', 'created_at' => '2026-12-22T11:15:00+00:00',
            ]);
        $this->assertHistoryExplainsTheStock();
    }

    /** INV-38, INV-40 */
    public function test_a_batch_has_one_expiry_date_and_is_not_expired(): void
    {
        $this->stockIn(10)->assertOk();
        $this->stockIn(10, 'a1', '2028-01-31')->assertUnprocessable()
            ->assertJsonPath('errors.expires_on.0', 'This batch was saved with the expiry date 31/12/2027. Check the pack, or correct the batch.');
        $this->stockIn(10, 'B2', '2026-12-21')->assertUnprocessable()->assertJsonPath('errors.expires_on.0', 'This batch has already expired.');
        $this->stockIn(10, 'B2', '2026-12-22')->assertOk()->assertJsonPath('data.medicine.stock_quantity', 20);
    }

    /** INV-08, INV-12 */
    public function test_stock_out_needs_a_reason_and_enough_stock(): void
    {
        $this->stockIn(10);
        $batch = $this->batch();
        $this->stockOut($batch, 11)->assertUnprocessable()->assertJsonPath('errors.quantity.0', 'Only 10 tablets of this batch are in stock.');
        $this->stockOut($batch, 1, ['reason' => 'count'])->assertUnprocessable()->assertJsonValidationErrorFor('reason');
        $this->stockOut($batch, 1, ['reason' => 'other'])->assertUnprocessable()->assertJsonPath('errors.note.0', 'Write what happened.');
        $this->assertSame(10, $batch->refresh()->quantity);

        $this->stockOut($batch, 10)->assertOk()->assertJsonPath('data.medicine.stock_quantity', 0)->assertJsonPath('data.medicine.batches', []);
        // A used up batch can come in again.
        $this->stockIn(5)->assertOk()->assertJsonPath('data.medicine.stock_quantity', 5);
        $this->assertHistoryExplainsTheStock();
    }

    /** INV-10, INV-11, INV-18 */
    public function test_an_adjustment_saves_the_difference(): void
    {
        $this->stockIn(420);
        $batch = $this->batch();
        $this->adjust($batch, 420, 400)->assertOk()->assertJsonPath('data.medicine.stock_quantity', 400);
        $this->assertSame(-20, StockMovement::query()->latest('id')->first()->quantity_change);
        $this->adjust($batch, 400, 400)->assertUnprocessable()->assertJsonPath('errors.counted_quantity.0', 'The stock is already 400.');

        $this->dispense(30);
        $this->adjust($batch, 400, 390)->assertConflict()->assertJsonPath('code', 'STOCK_CHANGED')->assertJsonPath('errors.quantity', 370);
        $this->adjust($batch, 370, 0)->assertOk();
        $this->assertHistoryExplainsTheStock();
    }

    /** INV-53: the day is chosen, but the history keeps the order of typing. */
    public function test_a_change_can_be_typed_in_later(): void
    {
        $this->stockIn(100)->assertOk()->assertJsonPath('data.medicine.last_change', ['on' => '2026-12-22', 'by' => $this->user->full_name]);
        $this->stockOut($this->batch(), 10, ['happened_on' => '2026-12-18'])->assertOk();
        $this->stockIn(1, changes: ['happened_on' => '2026-11-22'])->assertOk();
        $this->browser->get($this->url('movements'))
            ->assertJsonPath('data.movements.*.happened_on', ['2026-11-22', '2026-12-18', '2026-12-22'])
            ->assertJsonPath('data.movements.*.stock_after', [91, 90, 100]);
        $this->browser->get($this->url('movements').'?from=2026-12-18&to=2026-12-18')->assertJsonPath('data.meta.total', 1);

        $this->stockIn(1, changes: ['happened_on' => '2026-12-23'])->assertUnprocessable()->assertJsonPath('errors.happened_on.0', 'Select today or an earlier date.');
        $this->stockIn(1, changes: ['happened_on' => '2026-11-21'])->assertUnprocessable()->assertJsonPath('errors.happened_on.0', 'Select a date in the last 30 days.');
        $this->assertHistoryExplainsTheStock();
    }

    /** INV-27, INV-54 */
    public function test_says_when_the_medicine_is_no_longer_low(): void
    {
        $this->supply('2026-12-24', 56);
        $this->browser->get('/api/v1/inventory/alerts')->assertJsonPath('data.count', 1);
        // 2 boxes and the buffer of 1.
        $this->stockIn(83)->assertOk()->assertJsonPath('data.medicine.status', 'low')->assertJsonPath('data.is_no_longer_low', false);
        $this->stockIn(1)->assertOk()->assertJsonPath('data.medicine.status', 'in_stock')->assertJsonPath('data.is_no_longer_low', true);
        $this->stockIn(1)->assertOk()->assertJsonPath('data.is_no_longer_low', false);
        $this->browser->get('/api/v1/inventory/alerts')->assertJsonPath('data.count', 0);
    }

    /** INV-41 */
    public function test_corrects_a_batch_and_keeps_the_old_values(): void
    {
        $this->stockIn(10);
        $this->stockIn(10, 'B2');
        $url = $this->url("batches/{$this->batch()->id}");
        $this->browser->patch($url, ['batch_number' => 'b2', 'expires_on' => '2027-12-31'])->assertUnprocessable()->assertJsonValidationErrorFor('batch_number');
        $this->browser->patch($url, ['batch_number' => 'A10', 'expires_on' => '2026-12-01'])->assertOk()
            ->assertJsonPath('data.medicine.stock_quantity', 10)
            ->assertJsonPath('data.medicine.expired_quantity', 10);
        $this->browser->patch($url, ['batch_number' => 'A10', 'expires_on' => '2026-12-01'])->assertOk();

        $this->browser->get($this->url('movements').'?kind=batch_corrected')
            ->assertJsonPath('data.meta.total', 1)
            ->assertJsonPath('data.movements.0.note', 'Was: A1, expires on 31/12/2027. Now: A10, expires on 01/12/2026.');
        $this->assertHistoryExplainsTheStock();
    }

    public function test_wrong_input_is_refused(): void
    {
        foreach ([['quantity' => 0], ['quantity' => 1.5], ['quantity' => 'x'], ['quantity' => [1]], ['quantity' => 1_000_001], ['batch_number' => ''], ['batch_number' => ['x']],
            ['batch_number' => str_repeat('a', 51)], ['expires_on' => '31/12/2027'], ['expires_on' => null], ['request_id' => 'x'], ['request_id' => null], ['happened_on' => null], ['happened_on' => '22/12/2026'], ['happened_on' => ['2026-12-22']], ['note' => str_repeat('a', 501)], ['note' => 'For 999 000 0018'], ['reference' => str_repeat('a', 61)]] as $wrong) {
            $this->stockIn(1, changes: $wrong)->assertUnprocessable()->assertJsonValidationErrorFor(array_key_first($wrong));
        }

        $this->stockIn(1_000_000)->assertOk();
        $this->stockIn(1, 'B2')->assertUnprocessable()->assertJsonPath('errors.quantity.0', 'This number is too high.');

        // A batch of another medicine, and a medicine that does not exist.
        $other = $this->amlodipine->batches->sole();
        $this->stockOut($other, 1)->assertNotFound();
        $this->adjust($other, 420, 1)->assertNotFound();
        $this->browser->patch($this->url("batches/{$other->id}"), ['batch_number' => 'X', 'expires_on' => '2027-12-31'])->assertNotFound();
        $this->browser->post('/api/v1/inventory/019b7400-0000-7000-8000-000000000000/stock-in', [
            'quantity' => 1, 'batch_number' => 'A', 'expires_on' => '2027-12-31', 'happened_on' => '2026-12-22', 'request_id' => (string) Str::uuid(),
        ])->assertNotFound();
        $this->assertSame(420, $other->refresh()->quantity);
    }

    /** INV-15 */
    public function test_movements_cannot_be_changed(): void
    {
        $this->stockIn(10);
        $this->expectException(LogicException::class);
        StockMovement::query()->first()->forceFill(['note' => 'x'])->save();
    }

    /** INV-09, INV-39: the batch that expires first, without the expired one. */
    public function test_dispensing_uses_the_batch_that_expires_first(): void
    {
        $this->stockIn(5, 'OLD', '2026-12-22');
        $this->stockIn(20, 'LATE', '2028-01-31');
        $this->stockIn(20, 'SOON', '2027-03-31');
        $this->moveTo('2026-12-23 09:00:00');
        $order = $this->dispensingOrder(['items' => [$this->item($this->medicine, 30)]]);

        $this->browser->get(self::URL."/{$order->id}")
            ->assertJsonPath('data.order.items.0.in_stock', 40)
            ->assertJsonPath('data.order.items.0.batches.*.batch_number', ['SOON', 'LATE'])
            ->assertJsonPath('data.order.items.0.suggested_batches.*.quantity', [20, 10]);
        $this->checkAll($order);
        $this->act($order, 'finish-dispensing')->assertOk();
        $this->act($order, 'finish-dispensing')->assertConflict();

        $this->assertSame([5, 10, 0], [$this->batch('OLD')->quantity, $this->batch('LATE')->quantity, $this->batch('SOON')->quantity]);
        $this->browser->get(self::URL."/{$order->id}")
            ->assertJsonPath('data.order.items.0.stock_left', 10)
            ->assertJsonPath('data.order.items.0.batches', [])
            ->assertJsonPath('data.order.items.0.dispensed_batches', [
                ['batch_number' => 'SOON', 'expires_on' => '2027-03-31', 'quantity' => 20],
                ['batch_number' => 'LATE', 'expires_on' => '2028-01-31', 'quantity' => 10],
            ]);
        $this->assertHistoryExplainsTheStock();
    }

    public function test_only_expired_stock_is_not_enough(): void
    {
        $this->stockIn(50, 'OLD', '2026-12-22');
        $order = $this->dispensingOrder(['items' => [$this->item($this->medicine, 30)]]);
        $this->checkAll($order);
        $this->moveTo('2026-12-23 09:00:00');

        $this->act($order, 'finish-dispensing')->assertConflict()->assertJsonPath('code', 'NOT_ENOUGH_STOCK')
            ->assertJsonPath('message', 'Paracetamol 500 mg: 30 needed, 0 in stock');
    }

    /** INV-39: staff say which batches they took. */
    public function test_staff_choose_the_batches(): void
    {
        $this->stockIn(40, 'SOON', '2027-03-31');
        $this->stockIn(40, 'LATE', '2028-01-31');
        $order = $this->dispensingOrder(['items' => [$this->item($this->medicine, 30), $this->item($this->amlodipine, 30)]]);
        $this->checkAll($order);
        [$item, $other] = $order->items->modelKeys();
        $finish = fn (array $rows) => $this->browser->post(self::URL."/{$order->id}/finish-dispensing", ['batches' => array_map(
            fn (array $row) => ['item_id' => $row[0], 'batch_id' => $row[1], 'quantity' => $row[2]], $rows,
        )]);
        $late = $this->batch('LATE')->id;

        $finish([[$item, $late, 29]])->assertUnprocessable()
            ->assertJsonPath('errors.batches.0', 'Paracetamol 500 mg: choose batches for exactly 30 tablets.');
        $finish([[$item, $this->amlodipine->batches->sole()->id, 30]])->assertConflict()->assertJsonPath('code', 'BATCH_CHANGED');
        $finish([[(string) Str::uuid(), $late, 30]])->assertUnprocessable()->assertJsonValidationErrorFor('batches');
        $finish([[$item, $late, -1], [$item, $late, 31]])->assertUnprocessable();
        $this->assertSame(420, $this->amlodipine->refresh()->usableStock());

        $this->stockOut($this->batch('LATE'), 20)->assertOk();
        $finish([[$item, $late, 30]])->assertConflict()->assertJsonPath('code', 'BATCH_CHANGED');
        $this->assertNull(Order::query()->find($order->id)->dispensed_at);

        // The other medicine has no choice, so its first batch is used.
        $finish([[$item, $late, 20], [$item, $this->batch('SOON')->id, 10]])->assertOk();
        $this->assertSame([0, 30, 390], [$this->batch('LATE')->quantity, $this->batch('SOON')->quantity, $this->amlodipine->refresh()->usableStock()]);
        $this->assertHistoryExplainsTheStock();
    }
}
