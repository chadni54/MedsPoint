<?php

namespace Tests\Feature\Users;

use App\Domains\Patients\Models\Patient;
use App\Domains\Users\Notifications\EmailAddressChanged;
use App\Domains\Users\Notifications\InviteLink;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use LogicException;
use Tests\Support\Browser;
use Tests\TestCase;

class StaffTest extends TestCase
{
    use RefreshDatabase;

    private User $administrator;

    private Browser $browser;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->administrator = User::factory()->administrator()->create(['full_name' => 'Grace Cole']);
        $this->browser = $this->signIn($this->administrator);
    }

    public function test_the_list_has_staff_only_and_keeps_its_total(): void
    {
        User::factory()->create(['full_name' => 'Aaron Inactive', 'status' => 'inactive']);
        User::factory()->create(['full_name' => 'Tom Reeves', 'email' => 'tom@example.com']);
        User::factory()->dispatcher()->invited()->create(['full_name' => 'Hannah Price']);
        User::factory()->rider()->create(['full_name' => 'Sam Carter']);

        $all = $this->search()->assertOk()->assertJsonPath('data.total_users', 4)->assertJsonPath('data.meta.total', 4);
        $this->assertSame(['Grace Cole', 'Hannah Price', 'Tom Reeves', 'Aaron Inactive'], $all->json('data.users.*.full_name'));

        $this->assertFound(['Tom Reeves'], ['search' => '  TOM@ ']);
        $this->assertFound(['Hannah Price'], ['role' => 'dispatcher']);
        $this->assertFound(['Aaron Inactive'], ['status' => 'inactive']);
        $this->assertFound([], ['search' => 'Sam']);
        $this->assertFound([], ['search' => '%']);
        $this->search(['search' => 'nobody'])->assertJsonPath('data.total_users', 4);
        $this->search(['role' => 'delivery_rider'])->assertUnprocessable();
        $this->search(['search' => ['x']])->assertUnprocessable();
    }

    public function test_the_number_of_queries_does_not_grow_with_the_rows(): void
    {
        $count = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->search()->assertOk();

            return count(DB::getQueryLog());
        };
        $one = $count();
        User::factory()->count(30)->create();

        $this->assertSame($one, $count());
        $this->assertCount(25, $this->search()->json('data.users'));
    }

    public function test_add_saves_an_invited_user_and_sends_a_link(): void
    {
        $answer = $this->browser->post('/api/v1/users', [
            'full_name' => '  Tom   Reeves ', 'email' => ' Tom.Reeves@Example.com', 'role' => 'pharmacy_staff',
            'status' => 'active', 'password' => 'chosen-by-admin', 'created_by' => null, 'permissions' => ['users.manage'],
        ])->assertCreated()
            ->assertJsonPath('message', 'Tom Reeves is added')
            ->assertJsonPath('data.user.email', 'tom.reeves@example.com')
            ->assertJsonPath('data.user.status', 'invited')
            ->assertJsonPath('data.user.added_by', 'Grace Cole');

        $user = User::query()->findOrFail($answer->json('data.user.id'));
        $this->assertNull($user->password);
        $this->assertSame($this->administrator->id, $user->created_by);
        $this->assertContains('Patients & customers', $answer->json('data.can_use'));
        $this->assertNotContains('Settings', $answer->json('data.can_use'));
        $this->assertNotNull($answer->json('data.invite_works_until'));
        Notification::assertSentTo($user, InviteLink::class);
        $this->assertDatabaseHas('auth_events', ['user_id' => $user->id, 'event' => 'user_created', 'done_by' => $this->administrator->id]);
        $this->assertDatabaseHas('auth_events', ['user_id' => $user->id, 'event' => 'user_invited', 'done_by' => $this->administrator->id]);
    }

    public function test_wrong_details_are_refused(): void
    {
        $rider = User::factory()->rider()->create(['email' => 'rider@example.com']);

        $this->browser->post('/api/v1/users')->assertUnprocessable()->assertJsonPath('errors', [
            'full_name' => ['Enter the name.'], 'email' => ['Enter a full email address.'], 'role' => ['Choose a role.'],
        ]);

        foreach (['delivery_rider', 'owner', ['administrator']] as $role) {
            $this->add(['role' => $role])->assertUnprocessable()->assertJsonPath('errors.role', ['Choose a role.']);
        }

        foreach (['tom.reeves@', "a@example.com\nBcc: b@example.com", ['a@example.com']] as $email) {
            $this->add(['email' => $email])->assertUnprocessable()->assertJsonPath('errors.email', ['Enter a full email address.']);
        }

        foreach ([strtoupper($this->administrator->email), $rider->email] as $email) {
            $this->add(['email' => $email])->assertUnprocessable()->assertJsonPath('errors.email', ['A user with this email already exists.']);
        }

        $this->assertSame(2, User::query()->count());
    }

    public function test_the_first_administrator_was_added_by_nobody(): void
    {
        $this->browser->get("/api/v1/users/{$this->administrator->id}")->assertOk()
            ->assertJsonPath('data.user.added_by', null)
            ->assertJsonPath('data.invite_works_until', null);
    }

    public function test_edit_changes_details_and_role_at_once(): void
    {
        Patient::factory()->create();
        $user = User::factory()->pharmacyStaff()->create(['full_name' => 'Tom Reeves']);
        $theirs = $this->signIn($user);
        $theirs->post('/api/v1/patients/export', ['format' => 'csv'])->assertOk();

        $this->edit($user, ['full_name' => 'Tom Reeve', 'role' => 'dispatcher'])->assertOk()
            ->assertJsonPath('data.user.role.code', 'dispatcher')
            ->assertJsonPath('data.user.version', 2);

        $theirs->post('/api/v1/patients/export', ['format' => 'csv'])->assertForbidden();
        $this->assertEquals(['full_name' => ['old' => 'Tom Reeves', 'new' => 'Tom Reeve']], $this->details($user, 'user_updated'));
        $this->assertEquals(['user_type' => ['old' => 'pharmacy_staff', 'new' => 'dispatcher']], $this->details($user, 'user_type_changed'));

        // The same again changes nothing.
        $this->edit($user->refresh())->assertOk()->assertJsonPath('data.user.version', 2);
        $this->assertSame(1, DB::table('auth_events')->where('event', 'user_updated')->count());
    }

    public function test_the_second_of_two_edits_is_refused(): void
    {
        $user = User::factory()->create();
        $this->edit($user, ['full_name' => 'First'])->assertOk();
        $this->edit($user, ['full_name' => 'Second'])->assertConflict()->assertJsonPath('code', 'VERSION_CONFLICT');
        $this->assertSame('First', $user->refresh()->full_name);
    }

    public function test_a_profile_change_by_the_user_counts_as_an_edit(): void
    {
        $user = User::factory()->create();
        $this->signIn($user)->patch('/api/v1/auth/me', ['full_name' => 'My New Name'])->assertOk();

        $this->edit($user)->assertConflict();
    }

    public function test_a_new_email_address_ends_sessions_and_tells_both_addresses(): void
    {
        $user = User::factory()->create(['email' => 'old@example.com']);
        $theirs = $this->signIn($user);
        (new Browser($this))->post('/api/v1/auth/forgot-password', ['email' => 'old@example.com']);

        $this->edit($user, ['email' => 'NEW@example.com'])->assertOk()->assertJsonPath('data.user.email', 'new@example.com');

        $theirs->get('/api/v1/auth/me')->assertUnauthorized();
        $this->assertSame(0, DB::table('user_tokens')->whereNull('cancelled_at')->count());
        $told = [];
        Notification::assertSentTo(new AnonymousNotifiable, EmailAddressChanged::class, function ($mail, $channels, $notifiable) use (&$told) {
            $told[] = $notifiable->routes['mail'];

            return true;
        });
        $this->assertSame(['old@example.com', 'new@example.com'], array_values(array_unique($told)));
        $this->edit($user->refresh(), ['email' => $this->administrator->email])->assertJsonPath('errors.email', ['A user with this email already exists.']);
    }

    public function test_an_invited_user_with_a_new_address_gets_a_new_link_there(): void
    {
        $id = $this->add(['email' => 'typo@example.com'])->json('data.user.id');
        $user = User::query()->findOrFail($id);

        $this->edit($user, ['email' => 'right@example.com', 'status' => 'active'])->assertConflict()->assertJsonPath('code', 'WRONG_STATUS');
        $this->edit($user, ['email' => 'right@example.com', 'status' => null])->assertOk();

        Notification::assertSentToTimes($user, InviteLink::class, 2);
        Notification::assertSentOnDemandTimes(EmailAddressChanged::class, 0);
        $this->assertSame(1, DB::table('user_tokens')->whereNull('cancelled_at')->count());
    }

    public function test_an_inactive_user_is_out_at_once_and_keeps_the_record(): void
    {
        $user = User::factory()->create();
        $theirs = $this->signIn($user);
        $user->createToken('phone');
        (new Browser($this))->post('/api/v1/auth/forgot-password', ['email' => $user->email]);

        $this->change($user, 'deactivate')->assertOk()->assertJsonPath('data.user.status', 'inactive');

        $theirs->get('/api/v1/auth/me')->assertUnauthorized();
        $this->assertSame(0, $user->tokens()->count());
        $this->assertSame(0, DB::table('user_tokens')->whereNull('cancelled_at')->count());
        $this->assertNotNull($user->refresh()->status_changed_at);
        $this->assertDatabaseHas('auth_events', ['user_id' => $user->id, 'event' => 'user_deactivated']);
        $this->change($user, 'deactivate')->assertConflict()->assertJsonPath('code', 'WRONG_STATUS');
        $this->edit($user, ['full_name' => 'X'])->assertConflict()->assertJsonPath('code', 'WRONG_STATUS');
        $this->invite($user)->assertConflict()->assertJsonPath('code', 'WRONG_STATUS');
    }

    public function test_edit_can_make_a_user_inactive(): void
    {
        $user = User::factory()->create();
        $theirs = $this->signIn($user);

        $this->edit($user, ['status' => 'inactive'])->assertOk()->assertJsonPath('data.user.status', 'inactive');

        $theirs->get('/api/v1/auth/me')->assertUnauthorized();
        $this->assertDatabaseHas('auth_events', ['user_id' => $user->id, 'event' => 'user_deactivated']);
    }

    public function test_an_active_again_user_must_choose_a_new_password(): void
    {
        $user = User::factory()->inactive()->create();

        $this->change($user, 'activate')->assertOk()->assertJsonPath('data.user.status', 'invited');

        (new Browser($this, '10.0.0.9'))->login($user->email)->assertUnauthorized();
        Notification::assertSentTo($user, InviteLink::class);
        $this->change($user->refresh(), 'activate')->assertConflict();
    }

    public function test_the_last_active_administrator_stays(): void
    {
        User::factory()->administrator()->invited()->create();
        User::factory()->administrator()->inactive()->create();

        $this->change($this->administrator, 'deactivate')->assertConflict()->assertJsonPath('code', 'LAST_ADMINISTRATOR');
        $this->edit($this->administrator, ['role' => 'dispatcher'])->assertConflict()->assertJsonPath('code', 'LAST_ADMINISTRATOR');
        $this->edit($this->administrator, ['status' => 'inactive'])->assertConflict()->assertJsonPath('code', 'LAST_ADMINISTRATOR');
        $this->assertSame(1, $this->administrator->refresh()->version);
        $this->assertSame('administrator', $this->administrator->user_type);

        // With a second one, it works, and the first loses the page at once.
        User::factory()->administrator()->create();
        $this->change($this->administrator, 'deactivate')->assertOk();
        $this->search()->assertUnauthorized();
    }

    public function test_a_sign_in_block_can_be_removed(): void
    {
        $user = User::factory()->create(['failed_login_count' => 5, 'locked_until' => now()->addMinutes(10)]);
        $this->assertNotNull($this->browser->get("/api/v1/users/{$user->id}")->json('data.user.sign_in_blocked_until'));

        $this->browser->post("/api/v1/users/{$user->id}/unblock")->assertOk()->assertJsonPath('data.user.sign_in_blocked_until', null);

        $this->signIn($user);
        $this->browser->post("/api/v1/users/{$user->id}/unblock")->assertOk();
        $this->assertSame(1, DB::table('auth_events')->where('event', 'login_unblocked')->count());
    }

    public function test_a_rider_looks_like_an_unknown_user(): void
    {
        $rider = User::factory()->rider()->create();

        $this->browser->get("/api/v1/users/{$rider->id}")->assertNotFound();
        $this->edit($rider, ['email' => 'x@example.com', 'role' => 'dispatcher'])->assertNotFound();
        $this->change($rider, 'deactivate')->assertNotFound();
        $this->change($rider, 'activate')->assertNotFound();
        $this->invite($rider)->assertNotFound();
        $this->browser->post("/api/v1/users/{$rider->id}/unblock")->assertNotFound();
    }

    public function test_only_administrators_get_in(): void
    {
        $user = User::factory()->create();
        $calls = [
            ['post', '/users/search'], ['post', '/users'], ['get', "/users/{$user->id}"], ['patch', "/users/{$user->id}"],
            ['post', "/users/{$user->id}/deactivate"], ['post', "/users/{$user->id}/activate"], ['post', "/users/{$user->id}/invite"],
            ['post', "/users/{$user->id}/unblock"], ['get', '/roles'], ['get', '/roles/dispatcher'], ['put', '/roles/dispatcher'],
        ];

        foreach (['pharmacyStaff', 'dispatcher'] as $type) {
            $browser = $this->signIn(User::factory()->{$type}()->create());

            foreach ($calls as [$method, $uri]) {
                $browser->{$method}("/api/v1{$uri}")->assertForbidden();
            }
        }

        $token = User::factory()->rider()->create()->createToken('app')->plainTextToken;

        foreach ($calls as [$method, $uri]) {
            (new Browser($this))->{$method}("/api/v1{$uri}")->assertUnauthorized();
            app('auth')->forgetGuards();
            $this->withToken($token)->json($method, "/api/v1{$uri}")->assertUnauthorized();
        }
    }

    public function test_users_are_never_deleted(): void
    {
        $this->expectException(LogicException::class);
        $this->administrator->delete();
    }

    private function signIn(User $user): Browser
    {
        $browser = new Browser($this);
        $browser->login($user->email)->assertOk();

        return $browser;
    }

    /** @param array<string, mixed> $filters */
    private function search(array $filters = []): TestResponse
    {
        return $this->browser->post('/api/v1/users/search', $filters);
    }

    /**
     * @param  list<string>  $names
     * @param  array<string, mixed>  $filters
     */
    private function assertFound(array $names, array $filters): void
    {
        $this->assertSame($names, $this->search($filters)->assertOk()->json('data.users.*.full_name'));
    }

    /** @param array<string, mixed> $values */
    private function add(array $values): TestResponse
    {
        return $this->browser->post('/api/v1/users', ['full_name' => 'Tom Reeves', 'email' => 'tom@example.com', 'role' => 'dispatcher', ...$values]);
    }

    /** @param array<string, mixed> $values */
    private function edit(User $user, array $values = []): TestResponse
    {
        return $this->browser->patch("/api/v1/users/{$user->id}", [
            'version' => $user->version ?? 1, 'full_name' => $user->full_name, 'email' => $user->email, 'role' => $user->user_type, ...$values,
        ]);
    }

    private function change(User $user, string $action): TestResponse
    {
        return $this->browser->post("/api/v1/users/{$user->id}/{$action}", ['version' => $user->version ?? 1]);
    }

    private function invite(User $user): TestResponse
    {
        return $this->browser->post("/api/v1/users/{$user->id}/invite");
    }

    /** @return array<string, mixed> */
    private function details(User $user, string $event): array
    {
        return json_decode(DB::table('auth_events')->where(['user_id' => $user->id, 'event' => $event])->value('details'), true);
    }
}
