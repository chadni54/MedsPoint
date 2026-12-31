<?php

namespace Tests\Feature\Authentication;

use App\Domains\Authentication\Jobs\SendPasswordResetLink;
use App\Domains\Authentication\Notifications\PasswordChanged;
use App\Domains\Authentication\Notifications\PasswordResetLink;
use App\Models\User;
use Illuminate\Contracts\Validation\UncompromisedVerifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use Tests\Support\Browser;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private const NEW = 'a-brand-new-one';

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
    }

    public function test_a_reset_changes_the_password_and_signs_out_everywhere(): void
    {
        $user = User::factory()->create(['failed_login_count' => 5, 'locked_until' => now()->addMinutes(10)]);
        $browser = new Browser($this);
        $user->forceFill(['locked_until' => null])->save();
        $browser->login($user->email)->assertOk();
        $user->createToken('phone');
        $user->forceFill(['locked_until' => now()->addMinutes(10)])->save();

        $token = $this->requestLink($user);
        $this->check($token)->assertOk();
        $this->resetWith($token)->assertOk();

        $browser->get('/api/v1/auth/me')->assertUnauthorized();
        $this->assertSame(0, $user->tokens()->count());
        $this->assertNull($user->refresh()->locked_until);
        (new Browser($this))->login($user->email)->assertUnauthorized();
        (new Browser($this))->login($user->email, self::NEW)->assertOk();
        Notification::assertSentTo($user, PasswordChanged::class);
        $this->assertDatabaseHas('auth_events', ['user_id' => $user->id, 'event' => 'password_reset_requested']);
        $this->assertDatabaseHas('auth_events', ['user_id' => $user->id, 'event' => 'password_reset']);
    }

    public function test_known_and_unknown_emails_get_the_same_answer(): void
    {
        $user = User::factory()->create();
        $answers = [];

        foreach ([$user->email, 'nobody@example.com'] as $email) {
            $response = $this->forgot($email)->assertOk();
            $this->assertSame("If an account exists for {$email}, we have sent a password reset link to it.", $response->json('message'));
            $answers[] = str_replace($email, '', $response->getContent());
        }

        $this->assertSame($answers[0], $answers[1]);
        Notification::assertCount(1);
    }

    public function test_every_email_is_queued_so_the_timing_is_the_same(): void
    {
        Queue::fake();

        $this->forgot(User::factory()->create()->email);
        $this->forgot('nobody@example.com');

        Queue::assertPushed(SendPasswordResetLink::class, 2);
        $this->assertDatabaseEmpty('user_tokens');
    }

    public function test_inactive_invited_and_rider_accounts_get_no_email(): void
    {
        foreach (['inactive', 'invited', 'rider'] as $state) {
            $this->forgot(User::factory()->{$state}()->create()->email)->assertOk();
        }

        Notification::assertNothingSent();
    }

    public function test_resend_is_limited_the_same_way_with_and_without_an_account(): void
    {
        foreach ([User::factory()->create()->email, 'nobody@example.com'] as $email) {
            $this->freezeTime();

            foreach (range(1, 5) as $_) {
                $this->forgot($email)->assertOk();
                $this->forgot(strtoupper($email))->assertTooManyRequests()->assertHeader('Retry-After');
                $this->travel(61)->seconds();
            }

            $this->forgot($email)->assertTooManyRequests();
            $this->travel(1)->hours();
            $this->forgot($email)->assertOk();
        }
    }

    public function test_a_link_works_once(): void
    {
        $token = $this->requestLink(User::factory()->create());
        $this->resetWith($token)->assertOk();

        $this->assertLinkRefused($this->check($token));
        $this->assertLinkRefused($this->resetWith($token, 'yet-another-one'));
    }

    public function test_a_link_works_for_60_minutes(): void
    {
        $token = $this->requestLink(User::factory()->create());

        $this->travel(59)->minutes();
        $this->check($token)->assertOk();
        $this->travel(2)->minutes();
        $this->assertLinkRefused($this->resetWith($token));
    }

    public function test_a_new_link_cancels_the_old_one(): void
    {
        $user = User::factory()->create();
        $first = $this->requestLink($user);
        $this->travel(2)->minutes();
        $second = $this->requestLink($user);

        $this->assertLinkRefused($this->resetWith($first));
        $this->resetWith($second)->assertOk();
    }

    public function test_made_up_and_deactivated_links_are_refused(): void
    {
        $this->assertLinkRefused($this->check(str_repeat('a', 64)));

        $user = User::factory()->create();
        $token = $this->requestLink($user);
        $user->forceFill(['status' => 'inactive'])->save();
        $this->assertLinkRefused($this->resetWith($token));
    }

    public function test_a_refused_password_does_not_use_up_the_link(): void
    {
        $user = User::factory()->create();
        $token = $this->requestLink($user);

        $this->resetWith($token, 'short')->assertJsonPath('errors.password', ['Use at least 8 characters.']);
        $this->resetWith($token, self::NEW, 'different')->assertJsonPath('errors.password_confirmation', ['The passwords do not match.']);
        $this->resetWith($token, 'correct-horse')->assertJsonPath('errors.password', ['Choose a password you have not used before.']);
        $this->resetWith($token, 'leaked-password')->assertJsonPath('errors.password', ['This password is too common. Choose a different one.']);
        $this->assertTrue(Hash::check('correct-horse', $user->refresh()->password));

        $this->resetWith($token)->assertOk();
    }

    public function test_the_reset_still_works_when_the_leaked_password_service_is_down(): void
    {
        $real = (new \ReflectionClass($this->app))->getProperty('extenders');
        $extenders = $real->getValue($this->app);
        array_pop($extenders[UncompromisedVerifier::class]);
        $real->setValue($this->app, $extenders);
        $this->app->forgetInstance(UncompromisedVerifier::class);
        Http::fake(['api.pwnedpasswords.com/*' => Http::failedConnection()]);

        $this->resetWith($this->requestLink(User::factory()->create()))->assertOk();

        Http::assertSentCount(1);
    }

    public function test_only_a_hash_of_the_link_is_stored(): void
    {
        $token = $this->requestLink(User::factory()->create());

        $this->assertDatabaseHas('user_tokens', ['token_hash' => hash('sha256', $token)]);
        $this->assertStringNotContainsString($token, json_encode([DB::table('user_tokens')->get(), DB::table('auth_events')->get()]));
    }

    public function test_the_link_goes_to_the_saved_address_and_hides_the_token_from_servers(): void
    {
        $user = User::factory()->create();
        $this->requestLink($user);

        Notification::assertSentTo($user, PasswordResetLink::class, function (PasswordResetLink $mail) use ($user) {
            $url = $mail->toMail($user)->actionUrl;

            return $url === 'http://localhost:5174/auth/reset-password#token='.$mail->token;
        });
    }

    public function test_odd_input_is_refused_cleanly(): void
    {
        $this->post('/api/v1/auth/forgot-password', ['email' => ['x']])->assertUnprocessable();
        $browser = new Browser($this);
        $browser->post('/api/v1/auth/forgot-password', ['email' => 'nope'])->assertJsonPath('errors.email', ['Enter a valid email address.']);
        $browser->post('/api/v1/auth/reset-password', ['token' => ['x'], 'password' => ['x'], 'password_confirmation' => []])->assertUnprocessable();
        $browser->post('/api/v1/auth/reset-password/check')->assertUnprocessable();
    }

    private function forgot(string $email): TestResponse
    {
        return (new Browser($this))->post('/api/v1/auth/forgot-password', ['email' => $email]);
    }

    private function requestLink(User $user): string
    {
        $this->forgot($user->email)->assertOk();
        $token = null;
        Notification::assertSentTo($user, PasswordResetLink::class, function (PasswordResetLink $mail) use (&$token) {
            $token = $mail->token; // Ends as the newest one.

            return true;
        });

        return $token;
    }

    private function check(string $token): TestResponse
    {
        return (new Browser($this))->post('/api/v1/auth/reset-password/check', ['token' => $token]);
    }

    private function resetWith(string $token, string $password = self::NEW, ?string $confirmation = null): TestResponse
    {
        return (new Browser($this))->post('/api/v1/auth/reset-password', [
            'token' => $token,
            'password' => $password,
            'password_confirmation' => $confirmation ?? $password,
        ]);
    }

    private function assertLinkRefused(TestResponse $response): void
    {
        $response->assertUnprocessable()->assertExactJson([
            'success' => false,
            'message' => 'This link no longer works. Request a new one.',
            'code' => 'LINK_INVALID',
        ]);
    }
}
