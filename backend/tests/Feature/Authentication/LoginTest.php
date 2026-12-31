<?php

namespace Tests\Feature\Authentication;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Browser;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    private const REFUSED = 'Email or password is incorrect. Please try again.';

    public function test_staff_sign_in_and_get_their_type_and_permissions(): void
    {
        $user = User::factory()->pharmacyStaff()->create();

        $response = (new Browser($this))->login($user->email)
            ->assertOk()
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.user.full_name', $user->full_name)
            ->assertJsonPath('data.user.user_type', ['code' => 'pharmacy_staff', 'name' => 'Pharmacy staff'])
            ->assertJsonMissingPath('data.token')
            ->assertJsonMissingPath('data.user.password');

        $this->assertContains('patients.export', $response->json('data.user.permissions'));
        $this->assertNotContains('users.manage', $response->json('data.user.permissions'));
        $this->assertNotNull($user->refresh()->last_login_at);
        $this->assertDatabaseHas('auth_events', ['user_id' => $user->id, 'event' => 'login_ok', 'ip_address' => '10.0.0.1']);
    }

    public function test_the_email_is_matched_whatever_the_letter_case(): void
    {
        User::factory()->create(['email' => 'ella@example.com']);

        (new Browser($this))->login('  Ella@Example.COM ')->assertOk();
    }

    /** @return array<string, array{string, string}> */
    public static function refusedSignIns(): array
    {
        return [
            'wrong password' => ['active', 'wrong'],
            'unknown email' => ['unknown', 'correct-horse'],
            'inactive' => ['inactive', 'correct-horse'],
            'invited' => ['invited', 'correct-horse'],
            'rider' => ['rider', 'correct-horse'],
            'blocked' => ['blocked', 'correct-horse'],
        ];
    }

    #[DataProvider('refusedSignIns')]
    public function test_every_refusal_looks_the_same(string $account, string $password): void
    {
        $user = match ($account) {
            'unknown' => null,
            'active' => User::factory()->create(),
            'inactive' => User::factory()->inactive()->create(),
            'invited' => User::factory()->invited()->create(),
            'rider' => User::factory()->rider()->create(),
            'blocked' => User::factory()->create(['locked_until' => now()->addMinutes(5)]),
        };
        $email = $user->email ?? 'nobody@example.com';

        $browser = new Browser($this);
        $browser->login($email, $password)
            ->assertUnauthorized()
            ->assertExactJson(['success' => false, 'message' => self::REFUSED, 'code' => 'INVALID_CREDENTIALS']);
        $browser->get('/api/v1/auth/me')->assertUnauthorized();
    }

    public function test_an_unknown_email_costs_a_password_hash_too(): void
    {
        Hash::spy();

        (new Browser($this))->login('nobody@example.com');

        Hash::shouldHaveReceived('make')->once();
    }

    public function test_every_refusal_takes_a_minimum_time(): void
    {
        config(['authentication.sign_in.refusal_milliseconds' => 200]);

        foreach ([User::factory()->create()->email, 'nobody@example.com'] as $email) {
            $start = microtime(true);
            (new Browser($this))->login($email, 'wrong')->assertUnauthorized();
            // Windows can wake a little early. Without the wait this takes about 0.01 seconds.
            $this->assertGreaterThan(0.15, microtime(true) - $start);
        }
    }

    public function test_five_wrong_tries_block_the_account_for_15_minutes(): void
    {
        $this->freezeTime();
        $user = User::factory()->create();

        // Different addresses: the block belongs to the account.
        foreach (range(1, 5) as $n) {
            (new Browser($this, "10.0.1.{$n}"))->login($user->email, 'wrong')->assertUnauthorized();
        }

        (new Browser($this))->login($user->email)->assertUnauthorized()->assertJsonPath('message', self::REFUSED);
        $this->assertDatabaseHas('auth_events', ['user_id' => $user->id, 'event' => 'login_blocked']);

        $this->travel(14)->minutes();
        (new Browser($this))->login($user->email)->assertUnauthorized();

        $this->travel(61)->seconds();
        (new Browser($this))->login($user->email)->assertOk();
        $this->assertSame(0, $user->refresh()->failed_login_count);
    }

    public function test_the_count_starts_again_when_a_block_ends(): void
    {
        $user = User::factory()->create(['failed_login_count' => 5, 'locked_until' => now()->subSecond()]);

        (new Browser($this))->login($user->email, 'wrong')->assertUnauthorized();

        $this->assertSame(1, $user->refresh()->failed_login_count);
        $this->assertNull($user->locked_until);
    }

    public function test_a_correct_sign_in_clears_earlier_wrong_tries(): void
    {
        $user = User::factory()->create(['failed_login_count' => 4]);

        (new Browser($this))->login($user->email)->assertOk();

        $this->assertSame(0, $user->refresh()->failed_login_count);
    }

    public function test_twenty_failures_from_one_address_refuse_it_for_15_minutes(): void
    {
        $user = User::factory()->create();
        $browser = new Browser($this);

        foreach (range(1, 20) as $n) {
            $browser->login("nobody{$n}@example.com")->assertUnauthorized();
        }

        $browser->login($user->email)->assertTooManyRequests()->assertHeader('Retry-After');
        (new Browser($this, '10.0.0.2'))->login($user->email)->assertOk();

        $this->travel(901)->seconds();
        $browser->login($user->email)->assertOk();
    }

    public function test_one_ipv6_network_shares_the_address_limit(): void
    {
        foreach (range(1, 20) as $n) {
            (new Browser($this, "2001:db8::{$n}"))->login("nobody{$n}@example.com")->assertUnauthorized();
        }

        (new Browser($this, '2001:db8::ffff'))->login('nobody@example.com')->assertTooManyRequests();
    }

    public function test_correct_sign_ins_do_not_count_towards_the_address_limit(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 25) as $_) {
            (new Browser($this))->login($user->email)->assertOk();
        }
    }

    public function test_the_fields_are_checked_with_the_agreed_messages(): void
    {
        $browser = new Browser($this);

        $browser->post('/api/v1/auth/login', ['email' => 'not-an-email', 'password' => ''])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email', ['Enter a valid email address.'])
            ->assertJsonPath('errors.password', ['Enter your password.']);

        $browser->post('/api/v1/auth/login', ['email' => ['a@example.com'], 'password' => ['x'], 'remember' => 'maybe'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email', ['Enter a valid email address.'])
            ->assertJsonStructure(['errors' => ['password', 'remember']]);
    }

    public function test_registration_is_gone(): void
    {
        (new Browser($this))->post('/api/v1/auth/register', ['email' => 'a@example.com'])->assertNotFound();
    }

    public function test_no_password_is_written_to_the_activity_records(): void
    {
        $user = User::factory()->create();
        (new Browser($this))->login($user->email, 'my-secret-typo');
        (new Browser($this))->login($user->email);

        $rows = json_encode(DB::table('auth_events')->get());
        $this->assertStringNotContainsString('my-secret-typo', $rows);
        $this->assertStringNotContainsString('correct-horse', $rows);
    }

    public function test_passwords_are_stored_with_argon2id(): void
    {
        $this->assertStringStartsWith('$argon2id$', User::factory()->create()->password);
    }
}
