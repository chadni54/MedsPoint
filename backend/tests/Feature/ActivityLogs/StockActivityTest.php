<?php

namespace Tests\Feature\ActivityLogs;

use Tests\Feature\Inventory\InventoryTestCase;
use Tests\Support\ReadsActivityLog;

class StockActivityTest extends InventoryTestCase
{
    use ReadsActivityLog;

    public function test_stock(): void
    {
        $code = $this->medicine->refresh()->product_code;
        $entry = $this->assertLogs('inventory.stock_added', $code, fn () => $this->stockIn(50)->assertSuccessful());
        $this->assertSame(['Stock' => '0 > 50', 'Batch number' => '- > A1', 'Expiry date' => '- > 31/12/2027'], $this->changesOf($entry));
        $entry = $this->assertLogs('inventory.stock_taken', $code, fn () => $this->stockOut($this->batch(), 10)->assertSuccessful());
        $this->assertSame(['50 > 40', '- > Damaged'], [$this->changesOf($entry)['Stock'], $this->changesOf($entry)['Reason']]);
        $entry = $this->assertLogs('inventory.stock_corrected', $code, fn () => $this->adjust($this->batch(), 40, 39)->assertSuccessful());
        $this->assertSame('40 > 39', $this->changesOf($entry)['Stock']);
        $entry = $this->assertLogs('inventory.batch_changed', $code, fn () => $this->browser
            ->patch($this->url("batches/{$this->batch()->id}"), ['batch_number' => 'B2', 'expires_on' => '2027-12-31'])->assertSuccessful());
        $this->assertSame(['Batch number' => 'A1 > B2'], $this->changesOf($entry));
    }

    public function test_forecast_settings_and_medicines(): void
    {
        [, $browser] = $this->signIn('administrator');
        $old = $browser->get('/api/v1/inventory/settings')->json('data.settings.safety_buffer_percent');
        $new = $old === 20 ? 15 : 20;
        $entry = $this->assertLogs('inventory.settings_changed', null, fn () => $browser->put('/api/v1/inventory/settings', ['safety_buffer_percent' => $new])->assertOk());
        $this->assertSame(['Safety buffer in %' => "{$old} > {$new}"], $this->changesOf($entry));
        $this->assertCount(0, $this->logOf(fn () => $browser->put('/api/v1/inventory/settings', ['safety_buffer_percent' => $new])->assertOk()));

        $entry = $this->assertLogs('medicines.changed', $this->medicine->refresh()->product_code, fn () => $browser
            ->patch("/api/v1/medicines/{$this->medicine->id}", ['is_active' => false])->assertOk());
        $this->assertSame(['Status' => 'Active > Inactive'], $this->changesOf($entry));
    }
}
