<?php

namespace Tests\Feature\Orders;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use LogicException;
use Tests\Support\Browser;

class OrderPrivacyTest extends OrdersTestCase
{
    public function test_every_route_checks_its_permission(): void
    {
        $order = $this->newOrder();
        $url = self::URL."/{$order->id}";
        $routes = [
            'orders.view' => [['post', self::URL.'/search'], ['get', $url]],
            'orders.edit' => [['post', self::URL], ['patch', $url], ['get', self::URL."/approved-gp-requests/{$this->patient->id}"]],
            'orders.dispense' => [
                ['post', "{$url}/start-dispensing"], ['put', "{$url}/checks"], ['post', "{$url}/finish-dispensing"], ['post', "{$url}/pack"],
            ],
        ];

        // A new route must be added above.
        $registered = collect(Route::getRoutes()->getRoutes())->filter(fn ($route) => str_contains($route->getActionName(), 'Domains\\Orders\\'));
        $this->assertCount(count(array_merge(...array_values($routes))), $registered);

        $guest = new Browser($this);
        $guest->get('/sanctum/csrf-cookie');

        foreach ($routes as $permission => $list) {
            DB::table('user_type_permissions')->where('user_type', 'administrator')->delete();
            $all = DB::table('permissions')->where('code', '!=', $permission)->pluck('code');
            DB::table('user_type_permissions')->insert($all->map(fn ($code) => ['user_type' => 'administrator', 'permission_code' => $code])->all());
            [, $browser] = $this->signIn('administrator');

            foreach ($list as [$method, $uri]) {
                $browser->{$method}($uri)->assertForbidden()->assertJsonPath('message', 'You do not have access to this page.');
                $guest->{$method}($uri)->assertUnauthorized();
            }
        }

        $this->assertSame('received', $order->refresh()->status->value);
    }

    public function test_a_dispatcher_sees_a_masked_number_and_cannot_dispense(): void
    {
        [, $dispatcher] = $this->signIn('dispatcher');
        $order = $this->newOrder();
        $details = $dispatcher->get(self::URL."/{$order->id}")->assertJsonPath('data.order.patient.nhs_number', '******0018');

        foreach ([$details, $this->search([], $dispatcher)] as $response) {
            $this->assertStringNotContainsString('99900000', $response->getContent());
        }
        $this->act($order, 'start-dispensing', $dispatcher)->assertForbidden();
        $dispatcher->post(self::URL, $this->form())->assertCreated();
        $this->assertStringNotContainsString('99900000', DB::table('order_events')->get()->toJson());
    }

    /** OR-54. Even if somebody gives riders the permission by mistake. */
    public function test_the_rider_app_is_refused(): void
    {
        $order = $this->newOrder();
        $token = User::factory()->rider()->create()->createToken('app')->plainTextToken;
        DB::table('user_type_permissions')->insert(['user_type' => 'delivery_rider', 'permission_code' => 'orders.view']);

        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson(self::URL."/{$order->id}")->assertUnauthorized();
        $this->withToken($token)->postJson(self::URL.'/search')->assertUnauthorized();
    }

    public function test_writing_is_limited(): void
    {
        config(['orders.limits.writes_per_minute' => 3]);
        for ($i = 0; $i < 3; $i++) {
            $this->browser->post(self::URL)->assertUnprocessable();
        }

        $this->browser->post(self::URL)->assertTooManyRequests();
        $this->search();
    }

    /** OR-49, OR-50 */
    public function test_nothing_is_deleted_and_the_history_stays(): void
    {
        $order = $this->newOrder();
        $event = $order->events->sole();

        foreach ([fn () => $order->delete(), fn () => $event->delete(), fn () => $event->forceFill(['event' => 'packed'])->save()] as $change) {
            try {
                $change();
                $this->fail('It was changed.');
            } catch (LogicException) {
                $this->assertDatabaseHas('order_events', ['id' => $event->id, 'event' => 'received']);
            }
        }
        $this->assertModelExists($order);
        $this->browser->delete(self::URL."/{$order->id}")->assertMethodNotAllowed();
    }

    public function test_refusals_write_no_patient_details_to_the_log(): void
    {
        Log::spy();
        $this->newOrder(['rxweb_order_ref' => 'RX-1']);
        $this->browser->post(self::URL, $this->form(['rxweb_order_ref' => 'RX-1']))->assertUnprocessable();

        Log::shouldNotHaveReceived('error');
    }

    public function test_unknown_and_malformed_ids_are_not_found(): void
    {
        $unknown = '019b7400-0000-7000-8000-000000000000';
        $this->browser->get(self::URL."/{$unknown}")->assertNotFound();
        $this->browser->get(self::URL.'/ORD-1001')->assertNotFound();
        $this->browser->patch(self::URL."/{$unknown}", $this->form(['version' => 1]))->assertNotFound();
        $this->browser->get(self::URL."/approved-gp-requests/{$unknown}")->assertNotFound();
        $this->browser->post(self::URL, $this->form(['patient_id' => $unknown]))->assertNotFound();
        foreach (['start-dispensing', 'finish-dispensing', 'pack'] as $action) {
            $this->browser->post(self::URL."/{$unknown}/{$action}")->assertNotFound();
        }
    }
}
