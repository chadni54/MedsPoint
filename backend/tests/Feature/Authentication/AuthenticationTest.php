<?php

namespace Tests\Feature\Authentication;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_visitor_can_register(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Test Customer',
            'email' => 'Customer@Example.com',
            'password' => 'secret-pass',
            'password_confirmation' => 'secret-pass',
        ])
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.email', 'customer@example.com')
            ->assertJsonStructure(['data' => ['token']])
            ->assertJsonMissingPath('data.user.password');
    }

    public function test_registration_rejects_a_taken_email(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/v1/auth/register', [
            'name' => 'Someone',
            'email' => $user->email,
            'password' => 'secret-pass',
            'password_confirmation' => 'secret-pass',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Validation Failed')
            ->assertJsonStructure(['errors' => ['email']]);
    }

    public function test_login_then_me_then_logout_revokes_the_token(): void
    {
        $user = User::factory()->create();

        $token = $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'password'])
            ->assertOk()
            ->json('data.token');

        $this->withToken($token)->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.user.email', $user->email);

        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();

        $this->app['auth']->forgetGuards();

        $this->withToken($token)->getJson('/api/v1/auth/me')->assertUnauthorized();
    }

    public function test_login_rejects_a_wrong_password(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'wrong'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'Invalid credentials.');
    }

    public function test_guests_get_a_json_401(): void
    {
        $this->get('/api/v1/auth/me')
            ->assertUnauthorized()
            ->assertJsonPath('code', 'UNAUTHENTICATED');
    }

    public function test_repeated_logins_are_throttled(): void
    {
        foreach (range(1, 5) as $_) {
            $this->postJson('/api/v1/auth/login', ['email' => 'a@example.com', 'password' => 'x'])
                ->assertUnprocessable();
        }

        $this->postJson('/api/v1/auth/login', ['email' => 'a@example.com', 'password' => 'x'])
            ->assertTooManyRequests()
            ->assertHeader('Retry-After');
    }
}
