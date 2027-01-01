<?php

namespace Tests\Feature\Patients;

use App\Domains\Patients\Enums\GpSurgeryEventType;
use App\Domains\Patients\Models\GpSurgery;
use App\Domains\Patients\Models\GpSurgeryEvent;
use App\Domains\Patients\Repositories\GpSurgeryEventRepository;
use LogicException;
use RuntimeException;

class GpSurgeryTest extends PatientsTestCase
{
    /** PAT-48 */
    public function test_an_administrator_manages_surgeries_and_gps(): void
    {
        [, $admin] = $this->signIn('administrator');

        $id = $admin->post('/api/v1/gp-surgeries', ['name' => 'Test  Surgery', 'email' => 'Test.Surgery@NHS.net', 'gp_name' => 'Dr.  First'])
            ->assertCreated()
            ->assertJsonPath('data.gp_surgery.name', 'Test Surgery')
            ->assertJsonPath('data.gp_surgery.email', 'test.surgery@nhs.net')
            ->assertJsonPath('data.gp_surgery.is_active', true)
            ->assertJsonPath('data.gp_surgery.version', 1)
            ->assertJsonPath('data.gp_surgery.gps.0.full_name', 'Dr. First')
            ->json('data.gp_surgery.id');

        $gpId = $admin->post("/api/v1/gp-surgeries/{$id}/gps", ['full_name' => 'Dr. Test Example'])->assertCreated()->json('data.gp.id');
        $admin->patch("/api/v1/gps/{$gpId}", ['is_active' => false])->assertOk()->assertJsonPath('data.gp.full_name', 'Dr. Test Example');
        $admin->patch("/api/v1/gp-surgeries/{$id}", ['version' => 1, 'is_active' => false])->assertOk();

        $this->browser->get('/api/v1/gp-surgeries')->assertOk()
            ->assertJsonPath('data.gp_surgeries.0.is_active', false)
            ->assertJsonPath('data.gp_surgeries.0.version', 2)
            ->assertJsonPath('data.gp_surgeries.0.gps.*.is_active', [true, false]);
    }

    public function test_requests_can_only_go_to_an_nhs_net_address(): void
    {
        [, $admin] = $this->signIn('administrator');
        $refused = [
            'x' => 'Enter a valid email address.',
            'gp@example.com' => 'Enter an nhs.net address. Patient details can only be sent there.',
            'gp@fakenhs.net' => 'Enter an nhs.net address. Patient details can only be sent there.',
            'gp@nhs.net.example.com' => 'Enter an nhs.net address. Patient details can only be sent there.',
        ];

        foreach ($refused as $email => $message) {
            $admin->post('/api/v1/gp-surgeries', ['name' => 'Test', 'email' => $email, 'gp_name' => 'Dr. Test'])
                ->assertUnprocessable()->assertJsonPath('errors.email.0', $message);
        }

        $surgery = GpSurgery::factory()->create();
        $admin->patch("/api/v1/gp-surgeries/{$surgery->id}", ['version' => 1, 'email' => 'gp@example.com'])->assertUnprocessable();
        $admin->patch("/api/v1/gp-surgeries/{$surgery->id}", ['version' => 1, 'name' => null])->assertUnprocessable();
    }

    /** SET-14: patient details go to this address, so every change has a name and the old value. */
    public function test_each_change_keeps_who_made_it_and_the_old_value(): void
    {
        [$user, $admin] = $this->signIn('administrator');

        $id = $admin->post('/api/v1/gp-surgeries', ['name' => 'Test Surgery', 'email' => 'old@nhs.net', 'gp_name' => 'Dr. First'])->json('data.gp_surgery.id');
        $gpId = $admin->post("/api/v1/gp-surgeries/{$id}/gps", ['full_name' => 'Dr. Old'])->json('data.gp.id');
        $admin->patch("/api/v1/gp-surgeries/{$id}", ['version' => 1, 'name' => 'Test Surgery', 'email' => 'new@nhs.net'])->assertOk();
        $admin->patch("/api/v1/gps/{$gpId}", ['full_name' => 'Dr. New', 'is_active' => false])->assertOk();

        $events = GpSurgeryEvent::query()->orderBy('id')->get();

        $this->assertSame(
            [GpSurgeryEventType::SurgeryAdded, GpSurgeryEventType::GpAdded, GpSurgeryEventType::GpAdded, GpSurgeryEventType::SurgeryEdited, GpSurgeryEventType::GpEdited],
            $events->pluck('event')->all(),
        );
        $this->assertSame([$id], $events->pluck('gp_surgery_id')->unique()->all());
        $this->assertSame([null, GpSurgery::query()->sole()->gps->firstWhere('full_name', 'Dr. First')->id, $gpId, null, $gpId], $events->pluck('gp_id')->all());
        $this->assertSame([$user->id], $events->pluck('done_by')->unique()->all());
        $this->assertSame(['old' => null, 'new' => 'old@nhs.net'], $events[0]->details['email']);
        $this->assertEquals(['email' => ['old' => 'old@nhs.net', 'new' => 'new@nhs.net']], $events[3]->details);
        $this->assertEquals([
            'full_name' => ['old' => 'Dr. Old', 'new' => 'Dr. New'],
            'is_active' => ['old' => true, 'new' => false],
        ], $events[4]->details);
    }

    public function test_a_surgery_needs_a_gp_name(): void
    {
        [, $admin] = $this->signIn('administrator');

        $admin->post('/api/v1/gp-surgeries', ['name' => 'Test', 'email' => 'gp@nhs.net', 'gp_name' => ' '])
            ->assertUnprocessable()->assertJsonPath('errors.gp_name.0', 'Enter the GP name.');

        $this->assertSame(0, GpSurgery::query()->count());
    }

    public function test_an_old_page_cannot_undo_the_change_of_somebody_else(): void
    {
        [, $admin] = $this->signIn('administrator');
        $surgery = GpSurgery::factory()->create(['email' => 'old@nhs.net']);
        $url = "/api/v1/gp-surgeries/{$surgery->id}";

        $admin->patch($url, ['email' => 'new@nhs.net'])->assertUnprocessable();
        $admin->patch($url, ['version' => 1, 'email' => 'new@nhs.net'])->assertOk()->assertJsonPath('data.gp_surgery.version', 2);
        $admin->patch($url, ['version' => 1, 'email' => 'old@nhs.net'])->assertConflict()->assertJsonPath('code', 'VERSION_CONFLICT');

        $this->assertSame('new@nhs.net', $surgery->refresh()->email);
    }

    public function test_the_same_surgery_cannot_be_added_twice(): void
    {
        [, $admin] = $this->signIn('administrator');
        $surgery = GpSurgery::factory()->create(['name' => 'Test Surgery', 'email' => 'one@nhs.net']);
        $form = ['name' => 'Test Surgery', 'email' => 'one@nhs.net', 'gp_name' => 'Dr. Test'];

        $admin->post('/api/v1/gp-surgeries', $form)->assertUnprocessable()->assertJsonValidationErrorFor('name');
        $other = $admin->post('/api/v1/gp-surgeries', [...$form, 'email' => 'two@nhs.net'])->assertCreated()->json('data.gp_surgery.id');
        $admin->patch("/api/v1/gp-surgeries/{$other}", ['version' => 1, 'email' => 'one@nhs.net'])->assertUnprocessable();
        $admin->patch("/api/v1/gp-surgeries/{$surgery->id}", ['version' => 1, 'is_active' => false])->assertOk();
    }

    public function test_saving_without_a_change_records_nothing(): void
    {
        [, $admin] = $this->signIn('administrator');
        $surgery = GpSurgery::factory()->create();

        $admin->patch("/api/v1/gp-surgeries/{$surgery->id}", ['version' => 1, 'name' => $surgery->name, 'is_active' => true])->assertOk();
        $admin->patch("/api/v1/gp-surgeries/{$surgery->id}", ['version' => 1, 'email' => 'gp@example.com'])->assertUnprocessable();

        $this->assertSame(0, GpSurgeryEvent::query()->count());
    }

    public function test_a_change_is_not_saved_without_its_record(): void
    {
        [, $admin] = $this->signIn('administrator');
        $surgery = GpSurgery::factory()->create(['email' => 'old@nhs.net']);
        $this->mock(GpSurgeryEventRepository::class)->shouldReceive('record')->andThrow(new RuntimeException('no record'));

        $admin->patch("/api/v1/gp-surgeries/{$surgery->id}", ['version' => 1, 'email' => 'new@nhs.net'])->assertServerError();

        $this->assertSame('old@nhs.net', $surgery->refresh()->email);
    }

    public function test_the_record_cannot_be_changed_or_deleted(): void
    {
        [, $admin] = $this->signIn('administrator');
        $admin->post('/api/v1/gp-surgeries', ['name' => 'Test Surgery', 'email' => 'old@nhs.net', 'gp_name' => 'Dr. First'])->assertCreated();
        $event = GpSurgeryEvent::query()->orderBy('id')->first();

        foreach ([fn () => $event->forceFill(['details' => null])->save(), fn () => $event->delete()] as $change) {
            try {
                $change();
                $this->fail('The record was changed.');
            } catch (LogicException) {
                $this->assertSame('old@nhs.net', GpSurgeryEvent::query()->orderBy('id')->first()->details['email']['new']);
            }
        }
    }
}
