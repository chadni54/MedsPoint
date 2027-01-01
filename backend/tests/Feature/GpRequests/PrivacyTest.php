<?php

namespace Tests\Feature\GpRequests;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use LogicException;
use Tests\Support\Browser;

class PrivacyTest extends GpRequestsTestCase
{
    public function test_a_dispatcher_never_receives_a_full_nhs_number_but_the_gp_does(): void
    {
        [, $dispatcher] = $this->signIn('dispatcher');
        $request = $this->newRequest();
        $this->act($request, 'send', [], $dispatcher)->assertAccepted();
        $this->runJob();
        // The email keeps the old number after a correction, and that one is hidden too.
        $this->patient->forceFill(['nhs_number' => '9990000026'])->save();

        $responses = [
            $this->search([], $dispatcher),
            $dispatcher->get(self::URL."/{$request->id}")->assertJsonPath('data.gp_request.patient.nhs_number', '******0026'),
            $dispatcher->get(self::URL."/{$request->id}/sends")->assertOk(),
        ];

        foreach ($responses as $response) {
            $this->assertDoesNotMatchRegularExpression('/999 ?000/', $response->getContent());
        }
        $this->assertStringContainsString('NHS number: ******0018', $responses[2]->json('data.sends.0.message_text'));
        $this->assertStringContainsString('NHS number: 999 000 0018', $this->browser->get(self::URL."/{$request->id}/sends")->json('data.sends.0.message_text'));
        $this->assertStringNotContainsString('9990000', DB::table('gp_request_events')->get()->toJson());
    }

    public function test_every_route_checks_its_permission(): void
    {
        $url = self::URL."/{$this->newRequest()->id}";
        $routes = [
            'gp_requests.view' => [['post', self::URL.'/search'], ['get', $url], ['get', "{$url}/sends"]],
            'gp_requests.edit' => [
                ['post', self::URL], ['patch', $url], ['post', "{$url}/send"], ['post', "{$url}/mark-sent"], ['post', "{$url}/copy"],
            ],
            'gp_requests.decide' => [['put', "{$url}/decision"], ['post', "{$url}/patient-told"]],
            'medicines.view' => [['get', "/api/v1/medicines/{$this->medicine->id}"]],
            'medicines.manage' => [
                ['post', '/api/v1/medicines'], ['patch', "/api/v1/medicines/{$this->medicine->id}"],
            ],
        ];

        // A new route must be added above. GET /medicines has its own test, in MedicineTest.
        $registered = collect(Route::getRoutes()->getRoutes())->filter(
            fn ($route) => preg_match('/Domains\\\\(GpRequests|Medicines)\\\\/', $route->getActionName()) === 1,
        );
        $this->assertCount(count(array_merge(...array_values($routes))) + 1, $registered);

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

        $this->assertDatabaseCount('gp_requests', 1);
    }

    /** Even if somebody gives riders the permission by mistake. */
    public function test_the_rider_app_is_refused(): void
    {
        $request = $this->newRequest();
        $token = User::factory()->rider()->create()->createToken('app')->plainTextToken;
        DB::table('user_type_permissions')->insert(['user_type' => 'delivery_rider', 'permission_code' => 'gp_requests.view']);

        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson(self::URL."/{$request->id}")->assertUnauthorized();
    }

    public function test_writing_is_limited(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->browser->post(self::URL)->assertUnprocessable();
        }

        $this->browser->post(self::URL)->assertTooManyRequests();
        $this->search();
    }

    public function test_nothing_is_deleted_or_doubled(): void
    {
        $request = $this->sentRequest();

        foreach ([$request, $request->lastSend] as $record) {
            try {
                $record->delete();
                $this->fail('It was deleted.');
            } catch (LogicException) {
                $this->assertModelExists($record);
            }
        }

        $queued = [
            'gp_request_id' => $request->id, 'method' => 'nhsmail', 'result' => 'queued', 'to_email' => 'a@nhs.net',
            'message_text' => 'x', 'sent_by' => $this->user->id, 'created_at' => now(),
        ];
        DB::table('gp_request_sends')->insert($queued);
        $this->expectException(QueryException::class);
        DB::table('gp_request_sends')->insert($queued);
    }

    public function test_unknown_and_malformed_ids_are_not_found(): void
    {
        $this->browser->get(self::URL.'/019b7400-0000-7000-8000-000000000000')->assertNotFound();
        $this->browser->get(self::URL.'/GPR-0001')->assertNotFound();
        $this->browser->post(self::URL.'/019b7400-0000-7000-8000-000000000000/send', ['version' => 1])->assertNotFound();
    }
}
