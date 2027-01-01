<?php

namespace Tests\Feature\Packages;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\Support\Browser;

class PackagePrivacyTest extends PackagesTestCase
{
    public function test_every_route_checks_its_permission(): void
    {
        $package = $this->packed();
        $url = self::PACKAGES."/{$package->id}";
        $routes = [
            'packages.view' => [['post', self::PACKAGES.'/search'], ['get', $url]],
            'orders.dispense' => [['get', self::PACKAGES."/form/{$package->order_id}"], ['post', self::PACKAGES], ['put', "{$url}/barcode"]],
        ];

        // A new route must be added above.
        $registered = collect(Route::getRoutes()->getRoutes())->filter(fn ($route) => str_contains($route->getActionName(), 'Domains\\Packages\\'));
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
    }

    public function test_a_dispatcher_sees_a_masked_number_and_cannot_pack(): void
    {
        $package = $this->packed();
        [, $dispatcher] = $this->signIn('dispatcher');

        $details = $dispatcher->get(self::PACKAGES."/{$package->id}")->assertOk()->assertJsonPath('data.package.patient.nhs_number', '******0018');
        $this->assertStringNotContainsString('99900000', $details->getContent());
        $this->browser->get(self::PACKAGES."/{$package->id}")->assertJsonPath('data.package.patient.nhs_number', '9990000018');

        $this->packing($this->dispensedOrder(), browser: $dispatcher)->assertForbidden();
        $this->assertStringNotContainsString('0018', $this->browser->post(self::PACKAGES.'/search')->getContent());
    }

    public function test_riders_have_no_permission_here(): void
    {
        $types = DB::table('user_type_permissions')->where('permission_code', 'packages.view')->pluck('user_type')->all();

        $this->assertEqualsCanonicalizing(['administrator', 'pharmacy_staff', 'dispatcher'], $types);
    }

    public function test_unknown_and_malformed_ids_are_not_found(): void
    {
        $unknown = '019b7400-0000-7000-8000-000000000000';

        $this->browser->get(self::PACKAGES."/{$unknown}")->assertNotFound();
        $this->browser->get(self::PACKAGES.'/PK-1001')->assertNotFound();
        $this->browser->get(self::PACKAGES."/form/{$unknown}")->assertNotFound();
        $this->browser->put(self::PACKAGES."/{$unknown}/barcode", ['barcode' => 'NEW-1'])->assertNotFound();
        $this->browser->post(self::PACKAGES, ['order_id' => $unknown, 'item_ids' => [], 'barcode' => 'NEW-1'])->assertNotFound();
        $this->browser->post(self::PACKAGES, ['order_id' => 'x', 'item_ids' => [], 'barcode' => 'NEW-1'])->assertUnprocessable();
    }
}
