<?php

namespace Tests\Feature\Inventory;

use App\Domains\Inventory\Models\StockBatch;
use App\Domains\Inventory\Models\StockMovement;
use App\Domains\Medicines\Models\Medicine;
use App\Domains\Orders\Models\Order;
use App\Domains\Patients\Models\Patient;
use App\Shared\Support\UkDate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Feature\Orders\OrdersTestCase;
use Tests\Support\Browser;

/** Orders are needed too, because they say when a patient needs a medicine again. The time is 22/12/2026, 11:15. */
abstract class InventoryTestCase extends OrdersTestCase
{
    protected Medicine $medicine;

    protected function setUp(): void
    {
        parent::setUp();
        config(['inventory.limits.writes_per_minute' => 1000]);
        $this->medicine = $this->medicine('Paracetamol', '500 mg', 0);
        $this->medicine->forceFill(['pack_size' => 28])->save();
    }

    protected function url(string $action = '', ?Medicine $medicine = null): string
    {
        return '/api/v1/inventory/'.($medicine ?? $this->medicine)->id.($action === '' ? '' : "/{$action}");
    }

    /** @param array<string, mixed> $changes */
    protected function stockIn(int $quantity, string $batch = 'A1', string $expiresOn = '2027-12-31', array $changes = []): TestResponse
    {
        return $this->browser->post($this->url('stock-in'), [
            'quantity' => $quantity, 'batch_number' => $batch, 'expires_on' => $expiresOn, 'happened_on' => UkDate::today(), 'request_id' => (string) Str::uuid(), ...$changes,
        ]);
    }

    /** @param array<string, mixed> $changes */
    protected function stockOut(StockBatch $batch, int $quantity, array $changes = []): TestResponse
    {
        return $this->browser->post($this->url('stock-out'), [
            'batch_id' => $batch->id, 'quantity' => $quantity, 'reason' => 'damaged', 'happened_on' => UkDate::today(), 'request_id' => (string) Str::uuid(), ...$changes,
        ]);
    }

    /** @param array<string, mixed> $changes */
    protected function adjust(StockBatch $batch, int $seen, int $counted, array $changes = []): TestResponse
    {
        return $this->browser->post($this->url('adjustments'), [
            'batch_id' => $batch->id, 'seen_quantity' => $seen, 'counted_quantity' => $counted, 'reason' => 'count',
            'happened_on' => UkDate::today(), 'request_id' => (string) Str::uuid(), ...$changes,
        ]);
    }

    /**
     * A repeat supply that left the pharmacy and ends on a day.
     *
     * @param  array<string, mixed>  $order  Changed afterwards, without the form.
     */
    protected function supply(string $endsOn, int $quantity = 28, ?Patient $patient = null, array $order = [], ?Medicine $medicine = null): Order
    {
        $supply = $this->orderIn('packed', [
            'patient_id' => ($patient ?? $this->newPatient())->id,
            'items' => [$this->item($medicine ?? $this->medicine, $quantity)],
        ]);
        $supply->forceFill(['prescription_type' => 'repeat', ...$order])->save();
        DB::table('order_items')->where('order_id', $supply->id)->update(['ends_on' => $endsOn]);

        return $supply;
    }

    protected function batch(string $number = 'A1'): StockBatch
    {
        return StockBatch::query()->where('medicine_id', $this->medicine->id)->where('batch_number', $number)->sole();
    }

    /** Signs in again, because the session ends after a while without work. */
    protected function moveTo(string $time): void
    {
        $this->travelTo($time);
        $this->browser = new Browser($this);
        $this->browser->login($this->user->email)->assertOk();
    }

    /** Dispenses an order on the day that the test is on. */
    protected function dispense(int $quantity): void
    {
        $order = $this->dispensingOrder(['prescription_date' => UkDate::today(), 'items' => [$this->item($this->medicine, $quantity)]]);
        $this->checkAll($order);
        $this->act($order, 'finish-dispensing')->assertOk();
    }

    /** INV-14: every number is explained by the history. */
    protected function assertHistoryExplainsTheStock(): void
    {
        foreach (StockBatch::query()->where('medicine_id', $this->medicine->id)->get() as $batch) {
            $this->assertSame($batch->quantity, (int) StockMovement::query()->where('batch_id', $batch->id)->sum('quantity_change'));
        }

        $stock = 0;
        foreach (StockMovement::query()->where('medicine_id', $this->medicine->id)->orderBy('id')->get() as $movement) {
            $stock += $movement->quantity_change;
            $this->assertSame($stock, $movement->stock_after);
        }
    }
}
