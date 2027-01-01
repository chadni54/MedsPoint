<?php

namespace Tests\Feature\Users;

use App\Domains\Authentication\Notifications\PasswordResetLink;
use App\Domains\Users\Jobs\SendInviteLink;
use App\Domains\Users\Notifications\InviteLink;
use App\Domains\Users\Services\InviteService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use Tests\Support\Browser;
use Tests\TestCase;

class InviteTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'a-brand-new-one';

    private Browser $administrator;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->administrator = new Browser($this);
        $this->administrator->login(User::factory()->administrator()->create()->email)->assertOk();
    }

    public function test_choosing_a_password_makes_the_user_active(): void
    {
        $user = $this->invited();
        $token = $this->token($user);

        $this->check($token)->assertOk();
        $this->choose($token)->assertOk();

        $this->assertSame('active', $user->refresh()->status->value);
        $this->assertDatabaseHas('auth_events', ['user_id' => $user->id, 'event' => 'user_activated']);
        $browser = new Browser($this);
        $browser->login($user->email, self::PASSWORD)->assertOk();
        $this->assertContains('orders.view', $browser->get('/api/v1/auth/me')->json('data.user.permissions'));
        $this->assertRefused($this->check($token));
        $this->assertRefused($this->choose($token, 'yet-another-one'));
    }

    public function test_a_link_works_for_72_hours(): void
    {
        $token = $this->token($this->invited());

        $this->travel(71)->hours();
        $this->check($token)->assertOk();
        $this->travel(2)->hours();
        $this->assertRefused($this->check($token));
        $this->assertRefused($this->choose($token));
    }

    public function test_a_new_link_ends_the_old_one(): void
    {
        $user = $this->invited();
        $old = $this->token($user);
        $this->administrator->post("/api/v1/users/{$user->id}/invite")->assertOk();

        $this->assertRefused($this->choose($old));
        $this->choose($this->token($user))->assertOk();
        $this->administrator->post("/api/v1/users/{$user->id}/invite")->assertConflict()->assertJsonPath('code', 'WRONG_STATUS');
    }

    public function test_invite_and_reset_links_are_not_exchangeable(): void
    {
        $invited = $this->invited();
        $active = User::factory()->create();
        (new Browser($this))->post('/api/v1/auth/forgot-password', ['email' => $active->email])->assertOk();
        $reset = Notification::sent($active, PasswordResetLink::class)->last()->token;

        $this->assertRefused($this->choose($reset));
        (new Browser($this))->post('/api/v1/auth/reset-password', [
            'token' => $this->token($invited), 'password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD,
        ])->assertUnprocessable()->assertJsonPath('code', 'LINK_INVALID');

        $this->assertSame('invited', $invited->refresh()->status->value);
        (new Browser($this))->post('/api/v1/auth/forgot-password', ['email' => $invited->email])->assertOk();
        Notification::assertNotSentTo($invited, PasswordResetLink::class);
    }

    public function test_an_inactive_user_cannot_use_the_link(): void
    {
        $user = $this->invited();
        $token = $this->token($user);
        $this->administrator->post("/api/v1/users/{$user->id}/deactivate", ['version' => 1])->assertOk();

        $this->assertRefused($this->choose($token));
        $this->assertSame('inactive', $user->refresh()->status->value);
    }

    public function test_a_refused_password_does_not_use_up_the_link(): void
    {
        $user = User::factory()->inactive()->create();
        $this->administrator->post("/api/v1/users/{$user->id}/activate", ['version' => 1])->assertOk();
        $token = $this->token($user);

        $this->choose($token, 'short')->assertJsonPath('errors.password', ['Use at least 8 characters.']);
        $this->choose($token, 'leaked-password')->assertJsonPath('errors.password', ['This password is too common. Choose a different one.']);
        $this->choose($token, 'correct-horse')->assertJsonPath('errors.password', ['Choose a password you have not used before.']);
        $this->choose($token)->assertOk();
    }

    public function test_the_token_is_only_in_the_email(): void
    {
        $user = $this->invited();
        $token = $this->token($user);
        $page = $this->administrator->get("/api/v1/users/{$user->id}")->assertOk()->getContent();

        $this->assertStringNotContainsString($token, $page.json_encode([DB::table('user_tokens')->get(), DB::table('auth_events')->get()]));
        Notification::assertSentTo($user, InviteLink::class, fn (InviteLink $mail) => $mail->toMail($user)->actionUrl === "http://localhost:5174/auth/invite#token={$token}");

        $job = serialize(new SendInviteLink($user->id, null));
        $this->assertStringNotContainsString($user->email, $job);
    }

    public function test_a_user_stays_saved_when_the_email_cannot_go(): void
    {
        Queue::fake();
        $user = $this->invited();
        Queue::assertPushed(SendInviteLink::class, 1);
        $this->administrator->get("/api/v1/users/{$user->id}")->assertJsonPath('data.invite_works_until', null);

        DB::table('user_tokens')->delete();
        (new SendInviteLink($user->id, null))->handle(app(InviteService::class));
        (new SendInviteLink($user->id, null))->failed();

        $this->administrator->get("/api/v1/users/{$user->id}")
            ->assertJsonPath('data.user.status', 'invited')
            ->assertJsonPath('data.invite_works_until', null);
    }

    private function invited(): User
    {
        $id = $this->administrator->post('/api/v1/users', [
            'full_name' => 'Tom Reeves', 'email' => 'tom@example.com', 'role' => 'pharmacy_staff',
        ])->assertCreated()->json('data.user.id');

        return User::query()->findOrFail($id);
    }

    private function token(User $user): string
    {
        return Notification::sent($user, InviteLink::class)->last()->token;
    }

    private function check(string $token): TestResponse
    {
        return (new Browser($this))->post('/api/v1/auth/invite/check', ['token' => $token]);
    }

    private function choose(string $token, string $password = self::PASSWORD): TestResponse
    {
        return (new Browser($this))->post('/api/v1/auth/invite', [
            'token' => $token, 'password' => $password, 'password_confirmation' => $password,
        ]);
    }

    private function assertRefused(TestResponse $response): void
    {
        $response->assertUnprocessable()->assertExactJson([
            'success' => false,
            'message' => 'This link no longer works. Ask an Administrator for a new one.',
            'code' => 'LINK_INVALID',
        ]);
    }
}
