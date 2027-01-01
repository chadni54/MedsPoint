<?php

namespace Tests\Feature\Packages;

use App\Domains\Orders\Models\Order;
use App\Domains\Packages\Models\Package;
use Illuminate\Testing\TestResponse;
use Tests\Feature\Orders\OrdersTestCase;
use Tests\Support\Browser;

/** It is 22 December 2026 in every test, as in the Orders tests. */
abstract class PackagesTestCase extends OrdersTestCase
{
    protected const PACKAGES = '/api/v1/packages';

    protected function setUp(): void
    {
        parent::setUp();

        config(['packages.limits.writes_per_minute' => 1000]);
    }

    /**
     * An order whose medicines are all checked, but that is not packed.
     *
     * @param  array<string, mixed>  $changes
     */
    protected function dispensedOrder(array $changes = []): Order
    {
        $order = $this->dispensingOrder($changes);
        $this->checkAll($order);
        $this->act($order, 'finish-dispensing')->assertOk();

        return $order->refresh();
    }

    /** @param array<string, mixed> $changes */
    protected function packing(Order $order, array $changes = [], ?Browser $browser = null): TestResponse
    {
        return ($browser ?? $this->browser)->post(self::PACKAGES, [
            'order_id' => $order->id, 'item_ids' => $order->items->modelKeys(), 'barcode' => '7805001', ...$changes,
        ]);
    }

    protected function packed(string $barcode = '7805001', ?Order $order = null): Package
    {
        $id = $this->packing($order ?? $this->dispensedOrder(), ['barcode' => $barcode])->assertCreated()->json('data.package.id');

        return Package::query()->findOrFail($id);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return list<string> The order codes, in the order of the list.
     */
    protected function found(array $filters = []): array
    {
        return $this->browser->post(self::PACKAGES.'/search', $filters)->assertOk()->json('data.packages.*.order.order_code');
    }
}
