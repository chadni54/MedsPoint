<?php

namespace Tests\Feature\Inventory;

use App\Domains\Medicines\Models\Medicine;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\Support\Browser;

class OverviewTest extends InventoryTestCase
{
    /** INV-05, INV-30 to INV-33 */
    public function test_the_forecast_counts_only_dispensed_stock_without_today(): void
    {
        $this->moveTo('2026-12-02 10:00:00');
        $this->stockIn(1000);
        $this->dispense(300);
        $this->moveTo('2026-12-31 10:00:00');
        $this->stockOut($this->batch(), 500, ['reason' => 'expired'])->assertOk();
        $this->moveTo('2027-01-01 10:00:00');
        $this->dispense(100);
        $this->newOrder(['items' => [$this->item($this->medicine, 40)]]);
        $this->browser->put($this->url('levels'), ['minimum_stock' => 20, 'reorder_level' => 90])->assertOk();

        $this->browser->get($this->url())
            ->assertJsonPath('data.medicine.stock_quantity', 100)
            ->assertJsonPath('data.medicine.state', 'in_stock')
            ->assertJsonPath('data.medicine.waiting_quantity', 40)
            ->assertJsonPath('data.medicine.forecast', [
                'history_days' => 30, 'average_daily_use' => 10, 'days_left' => 10, 'runs_out_on' => '2027-01-11',
                'projected_demand' => 300, 'cover_days' => 30, 'suggested_quantity' => 220, 'missing_reason' => null,
            ]);

        $usage = $this->browser->get($this->url('usage'))->assertJsonCount(30, 'data.usage')->json('data.usage');
        // The 2nd is 30 days before, so only today's use is in the last 30 days of the chart.
        $this->assertSame(['from' => '2027-01-01', 'to' => '2027-01-01', 'quantity' => 100], end($usage));
        $weeks = $this->browser->get($this->url('usage').'?by=week')->assertJsonCount(12, 'data.usage')->json('data.usage');
        $this->assertSame(400, array_sum(array_column($weeks, 'quantity')));
    }

    /** In summer, 00:30 in the UK is the day before in UTC. */
    public function test_usage_belongs_to_the_uk_day(): void
    {
        $this->moveTo('2026-07-01 10:00:00');
        $this->stockIn(100);
        $this->moveTo('2026-07-09 23:30:00');
        $this->dispense(10);

        $usage = $this->browser->get($this->url('usage'))->json('data.usage');
        $this->assertSame(['from' => '2026-07-10', 'to' => '2026-07-10', 'quantity' => 10], end($usage));
        $this->browser->get($this->url('movements').'?from=2026-07-10')->assertJsonPath('data.meta.total', 1);
        $this->browser->get($this->url('movements').'?to=2026-07-09')->assertJsonPath('data.meta.total', 1);
        $this->browser->get($this->url('movements').'?from=2026-07-10&to=2026-07-09')->assertUnprocessable();
    }

    /** INV-34 */
    public function test_no_forecast_without_history(): void
    {
        $this->stockIn(100);
        $this->browser->get($this->url())
            ->assertJsonPath('data.medicine.state', 'levels_not_set')
            ->assertJsonPath('data.medicine.forecast.missing_reason', 'not_enough_history')
            ->assertJsonPath('data.medicine.forecast.runs_out_on', null);
        $this->moveTo('2027-01-05 10:00:00');
        $this->browser->get($this->url())->assertJsonPath('data.medicine.forecast.missing_reason', 'no_usage');
    }

    /** INV-22 to INV-24, INV-27 */
    public function test_levels_start_an_alert_and_stock_ends_it(): void
    {
        $this->stockIn(50);
        foreach ([['minimum_stock' => 20, 'reorder_level' => 19], ['minimum_stock' => -1, 'reorder_level' => 5], ['minimum_stock' => 20], ['minimum_stock' => 'x', 'reorder_level' => null]] as $wrong) {
            $this->browser->put($this->url('levels'), $wrong)->assertUnprocessable();
        }
        $this->browser->put($this->url('levels'), ['minimum_stock' => 20, 'reorder_level' => 50])->assertOk()
            ->assertJsonPath('data.medicine.state', 'reorder')->assertJsonPath('data.medicine.is_alert', true);
        $this->browser->get('/api/v1/inventory/alerts')->assertJsonPath('data.count', 1);
        $this->stockIn(1)->assertJsonPath('data.medicine.state', 'in_stock');
        $this->browser->get('/api/v1/inventory/alerts')->assertJsonPath('data.count', 0);
        $this->browser->put($this->url('levels'), ['minimum_stock' => null, 'reorder_level' => null])->assertJsonPath('data.medicine.state', 'levels_not_set');
    }

    /** INV-01 to INV-06, INV-40 */
    public function test_lists_what_needs_attention_first(): void
    {
        Medicine::factory()->inactive()->create(['name' => 'Gone']);
        Medicine::factory()->inactive()->withStock(5)->create(['name' => 'Retired']);
        $this->stockIn(10, 'OLD', '2026-12-22');
        $this->moveTo('2026-12-23 10:00:00');

        $list = $this->browser->get('/api/v1/inventory')->assertOk()
            ->assertJsonPath('data.medicines.*.name', ['Paracetamol', 'Amlodipine', 'Ramipril', 'Retired'])
            ->assertJsonPath('data.medicines.0.state', 'out_of_stock')
            ->assertJsonPath('data.medicines.0.expired_quantity', 10);
        $this->assertSame([4, 1, 1, 3], array_values(array_intersect_key($list->json('data.counts'), array_flip(['all', 'attention', 'expired', 'levels_not_set']))));

        $this->browser->get('/api/v1/inventory?search=RAMI')->assertJsonPath('data.medicines.*.name', ['Ramipril']);
        $this->browser->get('/api/v1/inventory?view=expired')->assertJsonPath('data.medicines.*.name', ['Paracetamol']);
        $this->browser->get('/api/v1/inventory?view=in_stock')->assertJsonPath('data.meta.total', 0);
        $this->browser->get('/api/v1/inventory?view=x')->assertUnprocessable();
        $this->browser->get('/api/v1/inventory?search[]=x')->assertUnprocessable();
    }

    public function test_the_list_does_not_ask_the_database_for_each_medicine(): void
    {
        $count = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->browser->get('/api/v1/inventory')->assertOk();

            return count(DB::getQueryLog());
        };
        $before = $count();
        Medicine::factory()->withStock(5)->count(15)->create();
        $this->assertSame($before, $count());
    }

    /** INV-36 */
    public function test_every_route_checks_its_permission(): void
    {
        $batch = $this->amlodipine->batches->sole()->id;
        $routes = [
            'inventory.view' => [['get', '/api/v1/inventory'], ['get', '/api/v1/inventory/alerts'], ['get', $this->url()], ['get', $this->url('movements')], ['get', $this->url('usage')]],
            'inventory.edit' => [['post', $this->url('stock-in')], ['post', $this->url('stock-out')]],
            'inventory.adjust' => [['post', $this->url('adjustments')], ['patch', $this->url("batches/{$batch}")], ['put', $this->url('levels')]],
        ];
        $registered = collect(Route::getRoutes()->getRoutes())->filter(fn ($route) => str_contains($route->getActionName(), 'Domains\\Inventory\\'));
        $this->assertCount(count(array_merge(...array_values($routes))), $registered);

        $guest = new Browser($this);
        $guest->get('/sanctum/csrf-cookie');

        foreach ($routes as $permission => $list) {
            DB::table('user_type_permissions')->where('user_type', 'administrator')->delete();
            $all = DB::table('permissions')->where('code', '!=', $permission)->pluck('code');
            DB::table('user_type_permissions')->insert($all->map(fn ($code) => ['user_type' => 'administrator', 'permission_code' => $code])->all());
            [, $browser] = $this->signIn('administrator');

            foreach ($list as [$method, $uri]) {
                $browser->{$method}($uri)->assertForbidden();
                $guest->{$method}($uri)->assertUnauthorized();
            }
        }

        [, $dispatcher] = $this->signIn('dispatcher');
        $dispatcher->get('/api/v1/inventory')->assertOk();
        $dispatcher->post($this->url('stock-in'))->assertForbidden();
        $this->assertFalse(User::factory()->rider()->create()->hasPermission('inventory.view'));
    }

    /** INV-37 */
    public function test_the_history_has_no_patient(): void
    {
        $this->stockIn(100);
        $this->dispense(30);
        $response = $this->browser->get($this->url('movements'))
            ->assertJsonPath('data.movements.0.kind', 'dispensed')
            ->assertJsonPath('data.movements.0.order.order_code', 'ORD-1001');
        $this->assertStringNotContainsString('Ann Example', $response->getContent());
        $this->assertStringNotContainsString($this->patient->id, $response->getContent());
    }
}
