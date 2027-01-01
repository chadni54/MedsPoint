<?php

namespace Tests\Feature\ActivityLogs;

use App\Domains\ActivityLogs\Models\ActivityLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Tests\Feature\Schedule\ScheduleTestCase;
use Tests\Support\Browser;
use Tests\Support\ReadsActivityLog;

/** Account, users, roles and riders. */
class AccountActivityTest extends ScheduleTestCase
{
    use ReadsActivityLog;

    public function test_logging_in_and_out(): void
    {
        $user = User::factory()->pharmacyStaff()->create(['full_name' => 'Pat Example']);
        $browser = new Browser($this, '10.0.0.9');

        $entry = $this->assertLogs('account.logged_in', null, fn () => $browser->login($user->email)->assertOk());
        $this->assertSame([$user->id, 'Pat Example', 'pharmacy_staff'], [$entry->user_id, $entry->user_name, $entry->user_type]);
        $this->assertLogs('account.logged_out', null, fn () => $browser->post('/api/v1/auth/logout')->assertOk());
        $this->assertLogs('account.login_failed', null, fn () => $browser->login($user->email, 'wrong-password'));
    }

    /** People type a password in the email field by mistake. */
    public function test_an_unknown_address_is_not_saved(): void
    {
        $entry = $this->assertLogs('account.login_failed', null, fn () => (new Browser($this, '10.0.0.9'))->login('secret@example.com', 'wrong-password'));

        $this->assertSame([null, 'Unknown user', null], [$entry->user_id, $entry->user_name, $entry->user_type]);
        $this->assertStringNotContainsString('secret', $entry->toJson());
    }

    public function test_own_profile(): void
    {
        $entry = $this->assertLogs('account.profile_changed', null, fn () => $this->browser->patch('/api/v1/auth/me', ['full_name' => 'New Name'])->assertOk());

        $this->assertSame("{$this->user->full_name} > New Name", $this->changesOf($entry)['Name']);
    }

    public function test_users_and_roles(): void
    {
        Queue::fake();
        [$admin, $browser] = $this->signIn('administrator');
        $form = ['full_name' => 'New User', 'email' => 'new.user@example.com', 'role' => 'dispatcher', 'status' => 'active'];
        $id = null;

        $entry = $this->assertLogs('users.added', 'New User', function () use ($browser, $form, &$id): void {
            $id = $browser->post('/api/v1/users', $form)->assertCreated()->json('data.user.id');
        });
        $this->assertSame([$admin->id, 'user', $id], [$entry->user_id, $entry->record_type, $entry->record_id]);
        $this->assertSame(['Role' => '- > Dispatcher'], $this->changesOf($entry));

        $this->assertLogs('users.invited', 'New User', fn () => $browser->post("/api/v1/users/{$id}/invite")->assertSuccessful());

        $version = fn () => ['version' => User::query()->find($id)->version];
        $entry = $this->assertLogs('users.role_changed', 'New User', fn () => $browser->patch("/api/v1/users/{$id}", [...$form, ...$version(), 'role' => 'pharmacy_staff', 'status' => null])->assertOk());
        $this->assertSame(['Role' => 'Dispatcher > Pharmacy staff'], $this->changesOf($entry));
        $entry = $this->assertLogs('users.made_inactive', 'New User', fn () => $browser->post("/api/v1/users/{$id}/deactivate", $version())->assertOk());
        $this->assertSame(['Status' => 'Invited > Inactive'], $this->changesOf($entry));
        $entry = $this->assertLogs('users.made_active', 'New User', fn () => $browser->post("/api/v1/users/{$id}/activate", $version())->assertOk());
        $this->assertSame(['Status' => 'Inactive > Invited'], $this->changesOf($entry));
    }

    public function test_permissions_by_their_names(): void
    {
        [, $browser] = $this->signIn('administrator');
        $role = $browser->get('/api/v1/roles/dispatcher')->assertOk()->json('data.role');
        $modules = array_map(fn () => [], array_flip(array_column($role['modules'], 'code')));
        foreach ($role['modules'] as $module) {
            $modules[$module['code']] = $module['allowed'];
        }
        $this->assertNotContains('view', $modules['medicines']);
        $modules['medicines'] = ['view'];

        $entry = $this->assertLogs('users.permissions_changed', 'Dispatcher', fn () => $browser
            ->put('/api/v1/roles/dispatcher', ['version' => $role['version'], 'modules' => $modules])->assertOk());

        $this->assertSame(['role', 'dispatcher'], [$entry->record_type, $entry->record_id]);
        $name = DB::table('permissions')->where('code', 'medicines.view')->value('description');
        $this->assertSame([$name => 'No > Yes'], $this->changesOf($entry));
    }

    public function test_riders(): void
    {
        $rider = $this->newRider('Sam Carter');
        $code = $rider->riderProfile->rider_code;
        $url = self::RIDERS."/{$rider->id}";

        $entry = $this->assertLogs('riders.pin_reset', $code, fn () => $this->browser->post("{$url}/reset-pin", ['version' => $rider->riderProfile()->sole()->version])->assertOk());
        $this->assertSame(['rider', $rider->id, null], [$entry->record_type, $entry->record_id, $entry->changes]);
        $entry = $this->assertLogs('riders.made_inactive', $code, fn () => $this->browser->post("{$url}/deactivate", ['version' => $rider->riderProfile()->sole()->version])->assertOk());
        $this->assertSame(['Status' => 'Active > Inactive'], $this->changesOf($entry));
        $this->assertLogs('riders.made_active', $code, fn () => $this->browser->post("{$url}/activate", ['version' => $rider->riderProfile()->sole()->version])->assertOk());
    }

    public function test_no_secret_is_in_the_log(): void
    {
        $this->newRider();
        $this->signIn('administrator');
        $all = ActivityLog::query()->get()->toJson();

        $this->assertStringNotContainsString('correct-horse', $all);
        $this->assertStringNotContainsString('10.0.0.1', $all);
    }
}
