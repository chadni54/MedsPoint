<?php

namespace Tests\Feature\Authentication;

use App\Domains\Authentication\Notifications\PasswordChanged;
use App\Domains\Authentication\Notifications\PasswordResetLink;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Tests\Support\Browser;
use Tests\TestCase;

/** AUTH-17, AUTH-18 and the password part of AUTH-41. */
class MyAccountTest extends TestCase
{
    use RefreshDatabase;

    private const NEW = 'a-brand-new-one';

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
    }

    public function test_every_staff_type_can_edit_their_own_name_and_phone(): void
    {
        foreach (['administrator', 'pharmacyStaff', 'dispatcher'] as $type) {
            $user = User::factory()->{$type}()->create(['full_name' => 'Old Name']);
            $other = User::factory()->create(['full_name' => 'Somebody Else']);

            $this->signIn($user)->patch('/api/v1/auth/me', ['full_name' => ' New Name ', 'phone' => '020 7946 0000'])
                ->assertOk()
                ->assertJsonPath('data.user.full_name', 'New Name')
                ->assertJsonPath('data.user.phone', '020 7946 0000');

            $this->assertDatabaseHas('users', ['id' => $user->id, 'full_name' => 'New Name', 'phone' => '020 7946 0000']);
            $this->assertSame('Somebody Else', $other->refresh()->full_name);
        }
    }

    public function test_a_profile_change_is_logged_with_old_and_new_values(): void
    {
        $user = User::factory()->create(['full_name' => 'Old Name', 'phone' => null]);
        $browser = $this->signIn($user);

        $browser->patch('/api/v1/auth/me', ['full_name' => 'New Name', 'phone' => ''])->assertOk();
        // Nothing changed, so nothing is logged.
        $browser->patch('/api/v1/auth/me', ['full_name' => 'New Name', 'phone' => ''])->assertOk();

        $events = DB::table('auth_events')->where('event', 'user_updated')->get();
        $this->assertCount(1, $events);
        $this->assertSame([$user->id, $user->id], [$events[0]->user_id, $events[0]->done_by]);
        $this->assertSame(['full_name' => ['old' => 'Old Name', 'new' => 'New Name']], json_decode($events[0]->details, true));
    }

    public function test_the_phone_can_be_removed(): void
    {
        $user = User::factory()->create(['phone' => '020 7946 0000']);

        $this->signIn($user)->patch('/api/v1/auth/me', ['full_name' => 'Name', 'phone' => ''])->assertOk();

        $this->assertNull($user->refresh()->phone);
    }

    public function test_email_user_type_status_and_password_cannot_be_changed_in_the_profile(): void
    {
        $user = User::factory()->create();
        $before = $user->only(['email', 'user_type', 'status', 'password']);

        $this->signIn($user)->patch('/api/v1/auth/me', [
            'full_name' => 'Name', 'email' => 'new@example.com', 'user_type' => 'administrator', 'status' => 'inactive', 'password' => self::NEW,
        ])->assertOk();

        $this->assertEquals($before, $user->refresh()->only(array_keys($before)));
    }

    public function test_wrong_profile_values_are_refused(): void
    {
        $browser = $this->signIn(User::factory()->create());

        $browser->patch('/api/v1/auth/me', ['full_name' => ' '])->assertUnprocessable()->assertJsonPath('errors.full_name', ['Enter your name.']);
        $browser->patch('/api/v1/auth/me', ['full_name' => str_repeat('a', 121)])->assertJsonPath('errors.full_name', ['Use 120 characters or fewer.']);

        foreach (['abc', '123', '020 7946 0000 000 000', ['x']] as $phone) {
            $browser->patch('/api/v1/auth/me', ['full_name' => 'Name', 'phone' => $phone])
                ->assertUnprocessable()->assertJsonPath('errors.phone', ['Enter a valid phone number.']);
        }
    }

    public function test_changing_the_password_keeps_only_this_browser_signed_in(): void
    {
        $user = User::factory()->create();
        $colleague = User::factory()->create();
        [$this_, $other, $theirs] = [$this->signIn($user), $this->signIn($user), $this->signIn($colleague)];
        $copy = clone $this_;

        $this->change($this_)->assertOk();

        $this_->get('/api/v1/auth/me')->assertOk();
        $this_->get('/api/v1/auth/me')->assertOk();
        $other->get('/api/v1/auth/me')->assertUnauthorized();
        $copy->get('/api/v1/auth/me')->assertUnauthorized();
        $theirs->get('/api/v1/auth/me')->assertOk();
        (new Browser($this))->login($user->email)->assertUnauthorized();
        (new Browser($this))->login($user->email, self::NEW)->assertOk();
        Notification::assertSentTo($user, PasswordChanged::class);
        $this->assertDatabaseHas('auth_events', ['user_id' => $user->id, 'done_by' => $user->id, 'event' => 'password_changed', 'details' => null]);
    }

    public function test_an_open_reset_link_stops_working(): void
    {
        $user = User::factory()->create();
        $browser = $this->signIn($user);
        $browser->post('/api/v1/auth/forgot-password', ['email' => $user->email])->assertOk();
        $token = Notification::sent($user, PasswordResetLink::class)->first()->token;

        $this->change($browser)->assertOk();

        $browser->post('/api/v1/auth/reset-password/check', ['token' => $token])->assertUnprocessable();
    }

    public function test_refused_passwords_change_nothing(): void
    {
        $user = User::factory()->create();
        $browser = $this->signIn($user);

        $this->change($browser, '')->assertJsonPath('errors.current_password', ['Enter your current password.']);
        $this->change($browser, 'wrong')->assertUnprocessable()->assertJsonPath('errors.current_password', ['Your current password is incorrect.']);
        $this->change($browser, new: 'short')->assertJsonPath('errors.password', ['Use at least 8 characters.']);
        $this->change($browser, confirmation: 'different')->assertJsonPath('errors.password_confirmation', ['The passwords do not match.']);
        $this->change($browser, new: 'correct-horse')->assertJsonPath('errors.password', ['Choose a password you have not used before.']);
        $this->change($browser, new: 'leaked-password')->assertJsonPath('errors.password', ['This password is too common. Choose a different one.']);

        $this->assertTrue(Hash::check('correct-horse', $user->refresh()->password));
        $browser->get('/api/v1/auth/me')->assertOk();
        Notification::assertNothingSent();
    }

    public function test_guesses_at_the_current_password_are_limited(): void
    {
        $user = User::factory()->create();
        $browser = $this->signIn($user);

        foreach (range(1, 5) as $_) {
            $this->change($browser, 'wrong')->assertUnprocessable();
        }

        $this->change($browser)->assertTooManyRequests()->assertHeader('Retry-After');
        $this->change($this->signIn(User::factory()->create()))->assertOk();
        $this->travel(16)->minutes();
        $this->change($browser)->assertOk();
    }

    public function test_guests_are_refused(): void
    {
        $browser = new Browser($this);

        $browser->patch('/api/v1/auth/me', ['full_name' => 'Name'])->assertUnauthorized();
        $this->change($browser)->assertUnauthorized();
    }

    private function signIn(User $user): Browser
    {
        $browser = new Browser($this);
        $browser->login($user->email)->assertOk();

        return $browser;
    }

    private function change(Browser $browser, string $current = 'correct-horse', string $new = self::NEW, ?string $confirmation = null): TestResponse
    {
        return $browser->post('/api/v1/auth/change-password', [
            'current_password' => $current,
            'password' => $new,
            'password_confirmation' => $confirmation ?? $new,
        ]);
    }
}
