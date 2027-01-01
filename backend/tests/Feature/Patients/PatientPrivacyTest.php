<?php

namespace Tests\Feature\Patients;

use App\Domains\Patients\Models\GpSurgery;
use App\Domains\Patients\Models\Patient;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Tests\Support\Browser;

class PatientPrivacyTest extends PatientsTestCase
{
    /** PAT-45 */
    public function test_a_dispatcher_never_receives_a_full_nhs_number(): void
    {
        $patient = Patient::factory()->create(['nhs_number' => '9990000018', 'mobile' => '+447700900999']);
        $duplicate = Patient::factory()->create(['nhs_number' => '9990000026', 'mobile' => '+447700900999']);
        $linked = Patient::factory()->create(['nhs_number' => '9990000034', 'linked_to_patient_id' => $patient->id]);
        $this->browser->patch("/api/v1/patients/{$patient->id}", ['version' => 1, 'nhs_number' => '9990000042'])->assertOk();

        [, $dispatcher] = $this->signIn('dispatcher');
        $responses = [
            $this->search([], $dispatcher),
            $dispatcher->get("/api/v1/patients/{$patient->id}")->assertOk(),
            $dispatcher->get("/api/v1/patients/{$linked->id}")->assertOk(),
            $dispatcher->get("/api/v1/patients/{$duplicate->id}")->assertOk(),
            $dispatcher->get("/api/v1/patients/{$patient->id}/changes")->assertOk(),
        ];

        foreach ($responses as $response) {
            $this->assertDoesNotMatchRegularExpression('/999000\d{4}/', $response->getContent());
        }

        $responses[1]->assertJsonPath('data.patient.nhs_number', '******0042');
        $responses[4]->assertJsonPath('data.changes.0.old_value', '******0018');
        $this->browser->get("/api/v1/patients/{$patient->id}")->assertJsonPath('data.patient.nhs_number', '9990000042');
    }

    /** PAT-45: otherwise a number could be found by trying digits. */
    public function test_a_dispatcher_cannot_search_by_or_change_an_nhs_number(): void
    {
        $patient = Patient::factory()->create(['full_name' => 'Ann Example', 'nhs_number' => '9990000018', 'mobile' => '+447700900555']);
        Patient::factory()->create(['nhs_number' => '9990000026']);
        [, $dispatcher] = $this->signIn('dispatcher');

        $this->assertSame([], $this->namesFound('9990000018', $dispatcher));
        $this->assertSame([], $this->namesFound('0018', $dispatcher));
        $this->assertSame(['Ann Example'], $this->namesFound('900555', $dispatcher));

        // The same answer for a free, a used and an invalid number.
        foreach (['9990000034', '9990000026', 'x', null] as $number) {
            $dispatcher->patch("/api/v1/patients/{$patient->id}", ['version' => 1, 'nhs_number' => $number])
                ->assertUnprocessable()
                ->assertJsonPath('errors', ['nhs_number' => ['You cannot change the NHS number.']]);
        }

        $dispatcher->patch("/api/v1/patients/{$patient->id}", ['version' => 1, 'full_name' => 'Ann Changed'])->assertOk();
        $this->assertSame('9990000018', $patient->refresh()->nhs_number);
    }

    public function test_every_route_checks_its_permission(): void
    {
        $patient = Patient::factory()->withAddress()->create();
        $other = Patient::factory()->create();
        $surgery = GpSurgery::factory()->withGp()->create();
        $address = $patient->addresses()->sole()->id;
        $base = "/api/v1/patients/{$patient->id}";

        $routes = [
            'patients.view' => [['post', '/api/v1/patients/search'], ['get', $base], ['get', "{$base}/changes"], ['get', '/api/v1/gp-surgeries']],
            'patients.edit' => [
                ['post', '/api/v1/patients'], ['patch', $base], ['post', "{$base}/addresses"],
                ['patch', "{$base}/addresses/{$address}"], ['delete', "{$base}/addresses/{$address}"],
            ],
            'patients.change_status' => [['post', "{$base}/deactivate"], ['post', "{$base}/activate"]],
            'patients.link' => [['post', "{$base}/link"], ['delete', "{$base}/link"], ['post', "{$base}/not-duplicate"]],
            'patients.export' => [['post', '/api/v1/patients/export']],
            'patients.import' => [
                ['get', '/api/v1/patients/import/template'], ['post', '/api/v1/patients/import/check'], ['post', '/api/v1/patients/import'],
            ],
            'settings.manage' => [
                ['post', '/api/v1/gp-surgeries'], ['patch', "/api/v1/gp-surgeries/{$surgery->id}"],
                ['post', "/api/v1/gp-surgeries/{$surgery->id}/gps"], ['patch', "/api/v1/gps/{$surgery->gps->first()->id}"],
            ],
        ];

        // A new route must be added above.
        $registered = collect(Route::getRoutes()->getRoutes())->filter(
            fn ($route) => str_contains($route->getActionName(), 'Domains\\Patients\\'),
        );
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

        $this->assertNull($other->refresh()->linked_to_patient_id);
        $this->assertDatabaseCount('patient_changes', 0);
    }

    public function test_the_rider_app_is_refused(): void
    {
        $patient = Patient::factory()->create();
        $rider = User::factory()->rider()->create();
        $token = $rider->createToken('app')->plainTextToken;
        // Even if somebody gives riders the permission by mistake.
        DB::table('user_type_permissions')->insert(['user_type' => 'delivery_rider', 'permission_code' => 'patients.view']);

        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson("/api/v1/patients/{$patient->id}")->assertUnauthorized();
    }

    public function test_nhs_numbers_stay_out_of_the_log(): void
    {
        $lines = [];
        Event::listen(function (MessageLogged $event) use (&$lines): void {
            $lines[] = $event->message.json_encode($event->context);
        });

        // An expected refusal is not logged at all.
        Patient::factory()->create(['nhs_number' => '9990000018']);
        $this->browser->post('/api/v1/patients', $this->form())->assertConflict();
        $this->assertSame([], $lines);

        // An unexpected database error is logged without its values.
        try {
            DB::table('patients')->insert(['nhs_number' => '9990000018', 'full_name' => 'Secret Name']);
            $this->fail('The insert should fail.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('9990000018', $e->getMessage());
            report($e);
        }

        $this->assertCount(1, $lines);
        $this->assertStringContainsString('Database error', $lines[0]);
        $this->assertStringNotContainsString('9990000018', $lines[0]);
        $this->assertStringNotContainsString('Secret Name', $lines[0]);
    }

    public function test_unknown_and_malformed_ids_are_not_found(): void
    {
        $this->browser->get('/api/v1/patients/019b7400-0000-7000-8000-000000000000')->assertNotFound();
        $this->browser->get('/api/v1/patients/1')->assertNotFound();
        $this->browser->get('/api/v1/patients/PT-1001')->assertNotFound();
    }
}
