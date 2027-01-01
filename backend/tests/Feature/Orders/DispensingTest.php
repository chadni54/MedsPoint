<?php

namespace Tests\Feature\Orders;

use App\Domains\Inventory\Models\StockBatch;
use Illuminate\Support\Str;

class DispensingTest extends OrdersTestCase
{
    /** OR-08, OR-30 to OR-33 */
    public function test_waits_for_stock_and_starts_when_it_is_added(): void
    {
        $lansoprazole = $this->medicine('Lansoprazole', '30 mg', 10, 'capsules');
        $order = $this->newOrder(['items' => [$this->item($lansoprazole, 28), $this->item($this->amlodipine, 28)]]);
        $shortage = [['medicine' => 'Lansoprazole 30 mg', 'needed' => 28, 'in_stock' => 10]];

        $this->browser->get(self::URL."/{$order->id}")
            ->assertJsonPath('data.order.status', 'received')
            ->assertJsonPath('data.order.shortages', $shortage);
        $this->search(['tab' => 'to_dispense'])->assertJsonPath('data.orders.0.is_short', true);
        $this->act($order, 'start-dispensing')
            ->assertConflict()
            ->assertJsonPath('code', 'NOT_ENOUGH_STOCK')
            ->assertJsonPath('message', 'Lansoprazole 30 mg: 28 needed, 10 in stock')
            ->assertJsonPath('errors.shortages', $shortage);

        [, $administrator] = $this->signIn('administrator');
        $administrator->post("/api/v1/inventory/{$lansoprazole->id}/stock-in", [
            'quantity' => 18, 'batch_number' => 'NEW1', 'expires_on' => '2027-12-31', 'request_id' => (string) Str::uuid(),
        ])->assertOk();

        $this->search()->assertJsonPath('data.orders.0.is_short', false);
        // Said when an order is saved, because the next step depends on it.
        $short = $this->form(['items' => [$this->item($lansoprazole, 29)]]);
        $this->browser->post(self::URL, $short)->assertCreated()->assertJsonPath('data.order.is_short', true);
        $this->act($order, 'start-dispensing')->assertOk()
            ->assertJsonPath('data.order.status', 'dispensing')->assertJsonPath('data.order.is_short', false);
        // The stock is taken at Finish, not here.
        $this->assertSame(28, $lansoprazole->refresh()->usableStock());
    }

    /** OR-35 to OR-39, OR-41, OR-42, OR-49 */
    public function test_checks_finishes_and_packs(): void
    {
        $order = $this->newOrder(['items' => [$this->item($this->amlodipine), $this->item($this->ramipril)]]);
        [$first, $second] = $order->items->modelKeys();
        $this->act($order, 'finish-dispensing')->assertConflict()->assertJsonPath('code', 'WRONG_STATUS');
        $this->tick($order, $first)->assertConflict();

        $this->travelTo('2026-12-22 11:30:00');
        $this->act($order, 'start-dispensing')->assertOk();
        $this->act($order, 'start-dispensing')->assertConflict()->assertJsonPath('code', 'WRONG_STATUS');
        $this->tick($order, $first)->assertOk()->assertJsonPath('data.item.is_checked', true);

        // Another person continues. The tick is still there.
        [$colleague, $browser] = $this->signIn('administrator');
        $browser->get(self::URL."/{$order->id}")
            ->assertJsonPath('data.order.dispensing_started_at', '2026-12-22T11:30:00+00:00')
            ->assertJsonPath('data.order.items.*.is_checked', [true, false]);
        $this->act($order, 'finish-dispensing', $browser)
            ->assertUnprocessable()
            ->assertJsonPath('code', 'MEDICINES_NOT_CHECKED')
            ->assertJsonPath('message', '1 medicine is not checked. Check Ramipril 5 mg before you finish dispensing.')
            ->assertJsonPath('errors.medicines', ['Ramipril 5 mg']);
        $this->act($order, 'pack')->assertConflict()->assertJsonPath('code', 'NOT_DISPENSED');
        $this->assertSame(420, $this->amlodipine->refresh()->usableStock());

        $this->tick($order, $second, browser: $browser)->assertOk();
        $this->tick($order, $first, browser: $browser)->assertOk();
        $this->assertSame([$this->user->id, $colleague->id], $order->refresh()->items->pluck('checked_by')->all());

        $this->travelTo('2026-12-22 11:42:00');
        $this->act($order, 'finish-dispensing', $browser)
            ->assertOk()
            ->assertJsonPath('message', 'Dispensing finished for ORD-1001')
            ->assertJsonPath('data.order.status', 'dispensing');
        $this->assertSame([390, 230], [$this->amlodipine->refresh()->usableStock(), $this->ramipril->refresh()->usableStock()]);

        // OR-53: once, whoever presses it again.
        $this->act($order, 'finish-dispensing')->assertConflict()->assertJsonPath('code', 'WRONG_STATUS');
        $this->tick($order, $first, false)->assertConflict();
        $this->assertSame(390, $this->amlodipine->refresh()->usableStock());

        $this->act($order, 'pack')->assertOk()->assertJsonPath('data.order.status', 'packed');
        $this->act($order, 'pack')->assertConflict();
        $this->browser->get(self::URL."/{$order->id}")
            ->assertJsonPath('data.order.dispensed_at', '2026-12-22T11:42:00+00:00')
            ->assertJsonPath('data.order.items.*.stock_left', [390, 230])
            ->assertJsonPath('data.order.events.*.event', ['received', 'dispensing_started', 'dispensing_finished', 'packed'])
            ->assertJsonPath('data.order.events.2.done_by', $colleague->full_name);
    }

    public function test_a_tick_can_be_removed_and_must_be_of_this_order(): void
    {
        $order = $this->dispensingOrder();
        $item = $order->items->sole()->id;
        $this->checkAll($order);
        $this->tick($order, $item, false)->assertOk()->assertJsonPath('data.item.is_checked', false);
        $this->assertNull($order->refresh()->items->sole()->checked_by);

        $other = $this->dispensingOrder();
        $this->tick($order, $other->items->sole()->id)->assertNotFound();
        $this->assertNull($other->refresh()->items->sole()->checked_at);
        foreach ([[], ['item_id' => ['x'], 'is_checked' => true], ['item_id' => $item, 'is_checked' => 'x']] as $wrong) {
            $this->browser->put(self::URL."/{$order->id}/checks", $wrong)->assertUnprocessable();
        }
    }

    /** OR-40: both started when there was enough for one. */
    public function test_two_orders_cannot_take_the_same_stock(): void
    {
        $medicine = $this->medicine('Metformin', '500 mg', 40);
        $items = ['items' => [$this->item($this->amlodipine), $this->item($medicine)]];
        [$first, $second] = [$this->dispensingOrder($items), $this->dispensingOrder($items)];
        $this->checkAll($first);
        $this->checkAll($second);

        $this->act($first, 'finish-dispensing')->assertOk();
        $this->act($second, 'finish-dispensing')->assertConflict()->assertJsonPath('message', 'Metformin 500 mg: 30 needed, 10 in stock');

        // All or nothing: the other medicine of the second order is still there.
        $this->assertSame([390, 10], [$this->amlodipine->refresh()->usableStock(), $medicine->refresh()->usableStock()]);
        $this->assertNull($second->refresh()->dispensed_at);
        $this->browser->get(self::URL."/{$second->id}")->assertJsonPath('data.order.shortages.0.in_stock', 10);

        StockBatch::query()->where('medicine_id', $medicine->id)->update(['quantity' => 30]);
        $this->act($second, 'finish-dispensing')->assertOk();
        $this->assertSame(0, $medicine->refresh()->usableStock());
    }
}
