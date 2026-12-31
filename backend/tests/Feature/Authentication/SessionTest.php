<?php

namespace Tests\Feature\Authentication;

use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\Browser;
use Tests\TestCase;

class SessionTest extends TestCase
{
    use RefreshDatabase;

    public function test_logout_ends_the_session_on_the_server(): void
    {
        $user = User::factory()->create();
        $browser = new Browser($this);
        $browser->login($user->email)->assertOk();
        $copy = clone $browser;
        $browser->get('/api/v1/auth/me')->assertOk()->assertJsonPath('data.user.email', $user->email);

        $browser->post('/api/v1/auth/logout')->assertOk();

        $browser->get('/api/v1/auth/me')->assertUnauthorized()->assertJsonPath('code', 'UNAUTHENTICATED');
        $copy->get('/api/v1/auth/me')->assertUnauthorized();
        $this->assertDatabaseHas('auth_events', ['user_id' => $user->id, 'event' => 'logout']);
    }

    public function test_logout_leaves_other_browsers_signed_in(): void
    {
        $user = User::factory()->create();
        [$one, $two] = [new Browser($this), new Browser($this)];
        $one->login($user->email);
        $two->login($user->email);

        $one->post('/api/v1/auth/logout')->assertOk();

        $two->get('/api/v1/auth/me')->assertOk();
    }

    public function test_the_session_id_changes_at_sign_in(): void
    {
        $user = User::factory()->create();
        $browser = new Browser($this);
        $browser->login($user->email, 'wrong');
        $before = DB::table('sessions')->pluck('id');
        $this->assertCount(1, $before);

        $browser->login($user->email)->assertOk();

        $this->assertDatabaseMissing('sessions', ['id' => $before[0]]);
    }

    public function test_the_session_ends_after_30_idle_minutes(): void
    {
        $user = User::factory()->create();
        $browser = new Browser($this);
        $browser->login($user->email);

        $this->travel(29)->minutes();
        $browser->get('/api/v1/auth/me')->assertOk();
        $this->travel(29)->minutes();
        $browser->get('/api/v1/auth/me')->assertOk();
        $this->travel(31)->minutes();
        $browser->get('/api/v1/auth/me')->assertUnauthorized();
    }

    public function test_remember_me_lasts_7_days_and_no_longer(): void
    {
        $user = User::factory()->create();
        $browser = new Browser($this);
        $browser->login($user->email, remember: true);

        foreach (range(1, 3) as $_) {
            $this->travel(2)->days();
            $browser->get('/api/v1/auth/me')->assertOk();
        }

        // Regular use does not extend it.
        $this->travel(25)->hours();
        $browser->get('/api/v1/auth/me')->assertUnauthorized();
    }

    public function test_remember_me_survives_an_idle_week(): void
    {
        $user = User::factory()->create();
        $browser = new Browser($this);
        $browser->login($user->email, remember: true);

        $this->travel(6)->days();

        $browser->get('/api/v1/auth/me')->assertOk();
    }

    public function test_a_deactivated_user_is_out_at_the_next_request(): void
    {
        $user = User::factory()->create();
        $browser = new Browser($this);
        $browser->login($user->email);

        $user->forceFill(['status' => 'inactive'])->save();

        $browser->get('/api/v1/auth/me')->assertUnauthorized();
    }

    public function test_the_cookie_is_hidden_from_scripts(): void
    {
        $user = User::factory()->create();
        $cookie = (new Browser($this))->login($user->email)->getCookie('medspoint_session', false);

        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('lax', $cookie->getSameSite());
    }

    public function test_requests_without_a_csrf_token_are_refused(): void
    {
        config(['sanctum.middleware.validate_csrf_token' => CheckedInTests::class]);
        $user = User::factory()->create();
        $browser = new Browser($this);

        $browser->login($user->email)->assertStatus(419);

        $browser->get('/sanctum/csrf-cookie')->assertNoContent();
        $header = ['HTTP_X_XSRF_TOKEN' => $browser->cookie('XSRF-TOKEN')];
        $browser->post('/api/v1/auth/login', ['email' => $user->email, 'password' => 'correct-horse'], $header)->assertOk();
        $browser->post('/api/v1/auth/logout')->assertStatus(419);
    }

    public function test_sign_in_is_only_for_the_website(): void
    {
        $user = User::factory()->create();

        foreach ([null, 'https://evil.example'] as $origin) {
            (new Browser($this, origin: $origin))->login($user->email)->assertForbidden();
        }
    }

    public function test_an_api_token_does_not_open_staff_endpoints(): void
    {
        $token = User::factory()->create()->createToken('test')->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/auth/me')->assertUnauthorized();
    }

    public function test_guests_get_a_json_401(): void
    {
        $this->get('/api/v1/auth/me')->assertUnauthorized()->assertJsonPath('code', 'UNAUTHENTICATED');
    }
}

/** Laravel skips the CSRF check in tests. This puts it back. */
class CheckedInTests extends ValidateCsrfToken
{
    protected function runningUnitTests(): bool
    {
        return false;
    }
}
