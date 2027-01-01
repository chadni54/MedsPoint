<?php

namespace Tests\Feature\Deliveries;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\Support\Browser;

class DeliveryPrivacyTest extends DeliveriesTestCase
{
    public function test_every_route_checks_its_permission(): void
    {
        $delivery = $this->newDelivery();
        $url = self::DELIVERIES."/{$delivery->id}";
        $routes = [
            'deliveries.view' => [['post', self::DELIVERIES.'/search'], ['get', $url]],
            'deliveries.edit' => [
                ['get', self::DELIVERIES."/form/{$this->patient->id}"], ['post', self::DELIVERIES], ['patch', $url], ['post', "{$url}/cancel"],
            ],
        ];

        // A new route must be added above.
        $registered = collect(Route::getRoutes()->getRoutes())->filter(fn ($route) => str_contains($route->getActionName(), 'Domains\\Deliveries\\'));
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

        $this->assertSame('scheduled', $delivery->refresh()->status->value);
    }

    public function test_riders_have_no_permission_here(): void
    {
        $types = DB::table('user_type_permissions')->where('permission_code', 'like', 'deliveries.%')->distinct()->pluck('user_type')->all();

        $this->assertEqualsCanonicalizing(['administrator', 'pharmacy_staff', 'dispatcher'], $types);
    }

    public function test_the_nhs_number_is_masked_and_never_in_the_list(): void
    {
        $delivery = $this->newDelivery();
        [, $dispatcher] = $this->signIn('dispatcher');

        foreach (['delivery' => "/{$delivery->id}", 'form' => "/form/{$this->patient->id}"] as $key => $path) {
            $this->browser->get(self::DELIVERIES.$path)->assertOk()->assertJsonPath("data.{$key}.patient.nhs_number", '9990000018');
            $answer = $dispatcher->get(self::DELIVERIES.$path)->assertOk()->assertJsonPath("data.{$key}.patient.nhs_number", '******0018');
            $this->assertStringNotContainsString('99900000', $answer->getContent());
        }

        $list = $this->browser->post(self::DELIVERIES.'/search')->assertOk()->getContent();
        $this->assertStringNotContainsString('0018', $list);
        $this->assertStringNotContainsString('nhs', $list);
    }

    public function test_an_nhs_number_is_refused_in_every_text(): void
    {
        $order = $this->orderIn('packed');

        foreach (['9990000018', '999 000 0018'] as $number) {
            $this->send($this->deliveryForm($order, ['note' => "For {$number}"]))
                ->assertUnprocessable()->assertJsonPath('errors.note.0', 'Remove the NHS number. Riders see this.');
            $this->send($this->deliveryForm($order, ['address' => "1 Road {$number}"]))
                ->assertUnprocessable()->assertJsonPath('errors.address.0', 'Remove the NHS number. Riders see this.');
            $this->send($this->deliveryForm($order, ['neighbour_name' => $number, 'neighbour_door' => '1']))
                ->assertUnprocessable()->assertJsonValidationErrors('neighbour_name');
        }
        $this->cancelling($this->newDelivery($order), ['reason' => '9990000018'])->assertUnprocessable()->assertJsonValidationErrors('reason');
    }

    public function test_the_medicines_on_the_form_need_the_permission_for_orders(): void
    {
        $this->orderIn('packed');
        DB::table('user_type_permissions')->where(['user_type' => 'dispatcher', 'permission_code' => 'orders.view'])->delete();
        [, $dispatcher] = $this->signIn('dispatcher');

        $this->assertStringNotContainsString(
            'Amlodipine',
            $dispatcher->get(self::DELIVERIES."/form/{$this->patient->id}")->assertOk()->assertJsonCount(1, 'data.form.orders')->getContent(),
        );
    }
}
