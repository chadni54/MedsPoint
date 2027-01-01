<?php

namespace Tests\Feature\Inventory;

use App\Domains\Medicines\Models\Medicine;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\Support\Browser;

class OverviewTest extends InventoryTestCase
{
    /** INV-06, INV-40, INV-42 to INV-47 */
    public function test_lists_low_medicines_first_then_the_largest_demand(): void
    {
        Medicine::factory()->inactive()->create(['name' => 'Gone', 'pack_size' => 28]);
        $retired = Medicine::factory()->withStock(5)->create(['name' => 'Retired', 'strength' => '1 mg', 'pack_size' => 28]);
        Medicine::query()->whereKey($this->amlodipine->id)->update(['pack_size' => 28]);
        $this->stockIn(10, 'OLD', '2026-12-22');
        $this->supply('2026-12-24');
        $this->supply('2026-12-24', medicine: $this->amlodipine);
        $this->supply('2026-12-24', medicine: $retired);
        $retired->forceFill(['is_active' => false])->save();
        $this->moveTo('2026-12-23 10:00:00');

        $this->browser->get('/api/v1/inventory')->assertOk()
            // Ramipril has no pack size. An inactive medicine is never low.
            ->assertJsonPath('data.medicines.*.label', ['Paracetamol 500 mg', 'Ramipril 5 mg', 'Amlodipine 5 mg', 'Retired 1 mg'])
            ->assertJsonPath('data.medicines.*.status', ['low', 'no_pack_size', 'in_stock', 'in_stock'])
            ->assertJsonPath('data.counts', ['all' => 4, 'low' => 1])
            ->assertJsonPath('data.safety_buffer_percent', 20)
            ->assertJsonPath('data.medicines.0.stock_quantity', 0)
            ->assertJsonPath('data.medicines.0.expired_quantity', 10)
            ->assertJsonPath('data.medicines.0.demand', ['days' => 14, 'patients' => 1, 'boxes' => 1, 'buffer' => 1, 'total' => 2, 'to_order' => 2])
            ->assertJsonPath('data.medicines.1.demand', null)
            ->assertJsonPath('data.medicines.3.demand.to_order', 0);

        $found = fn (string $query) => $this->browser->get("/api/v1/inventory?{$query}")->assertOk()
            ->assertJsonPath('data.counts.all', 4)->json('data.medicines.*.label');
        $this->assertSame(['Ramipril 5 mg'], $found('search=RAMI'));
        $this->assertSame(['Paracetamol 500 mg'], $found('search='.strtolower($this->medicine->product_code)));
        $this->assertSame(['Paracetamol 500 mg'], $found('status=low'));
        $this->assertSame(['Paracetamol 500 mg'], $found('status=expired'));
        $this->assertSame(['Ramipril 5 mg'], $found('status=no_pack_size'));
        $this->assertSame([], $found('status=in_stock&search=para'));
        $this->browser->get('/api/v1/inventory?status=x')->assertUnprocessable();
        $this->browser->get('/api/v1/inventory?search[]=x')->assertUnprocessable();
    }

    /** INV-45: "In stock" would be wrong for an empty shelf. */
    public function test_an_empty_shelf_without_demand_is_not_in_stock(): void
    {
        $this->browser->get($this->url())->assertJsonPath('data.medicine.status', 'no_stock');
        $this->browser->get('/api/v1/inventory?status=no_stock')->assertJsonPath('data.medicines.*.label', ['Paracetamol 500 mg']);
        $this->browser->get('/api/v1/inventory/alerts')->assertJsonPath('data.count', 0);
    }

    /** INV-43: two products with one name must not look the same. */
    public function test_marks_products_that_share_a_name(): void
    {
        $this->medicine('Amlodipine', '5 mg', 10, 'capsules');
        $this->browser->get('/api/v1/inventory?search=amlo')->assertJsonPath('data.medicines.*.is_shared', [true, true]);
        $this->browser->get('/api/v1/inventory?search=rami')->assertJsonPath('data.medicines.*.is_shared', [false]);
    }

    public function test_the_list_does_not_ask_the_database_for_each_medicine(): void
    {
        $count = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->browser->get('/api/v1/inventory')->assertOk();

            return count(DB::getQueryLog());
        };
        $this->stockIn(5);
        $before = $count();
        Medicine::factory()->withStock(5)->count(15)->create();
        $this->assertSame($before, $count());
    }

    /** INV-36 */
    public function test_every_route_checks_its_permission(): void
    {
        $batch = $this->amlodipine->batches->sole()->id;
        $routes = [
            'inventory.view' => [['get', '/api/v1/inventory'], ['get', '/api/v1/inventory/alerts'], ['get', $this->url()], ['get', $this->url('movements')],
                ['get', '/api/v1/inventory/forecast'], ['get', '/api/v1/inventory/settings'], ['get', $this->url('patients-due')]],
            'inventory.edit' => [['post', $this->url('stock-in')], ['post', $this->url('stock-out')]],
            'inventory.adjust' => [['post', $this->url('adjustments')], ['patch', $this->url("batches/{$batch}")], ['put', '/api/v1/inventory/settings']],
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

        // The names of patients need their own permission.
        DB::table('user_type_permissions')->where('user_type', 'administrator')->where('permission_code', 'patients.view')->delete();
        DB::table('user_type_permissions')->insertOrIgnore(['user_type' => 'administrator', 'permission_code' => 'inventory.view']);
        [, $browser] = $this->signIn('administrator');
        $browser->get($this->url('patients-due').'?days=7')->assertForbidden();
        $browser->get('/api/v1/inventory/forecast?days=7')->assertOk();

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
