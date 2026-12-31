<?php

namespace Tests\Feature\Authentication;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Browser;
use Tests\TestCase;

class CreateAdministratorTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_an_administrator_who_can_sign_in(): void
    {
        $this->answer('Ella Brooks', 'Ella@Example.com', 'correct-horse', 'correct-horse')->assertSuccessful();

        (new Browser($this))->login('ella@example.com')
            ->assertOk()
            ->assertJsonPath('data.user.user_type.code', 'administrator');
        $this->assertDatabaseHas('auth_events', ['event' => 'user_created']);
    }

    public function test_it_refuses_once_there_is_an_administrator(): void
    {
        User::factory()->administrator()->create();

        $this->artisan('medspoint:create-admin')->assertFailed();

        $this->assertDatabaseCount('users', 1);
    }

    public function test_it_applies_the_password_rules(): void
    {
        $this->answer('Ella', 'ella@example.com', 'short', 'short')->assertFailed();
        $this->answer('Ella', 'ella@example.com', 'correct-horse', 'different')->assertFailed();
        $this->answer('Ella', 'ella@example.com', 'leaked-password', 'leaked-password')->assertFailed();

        $this->assertDatabaseEmpty('users');
    }

    private function answer(string $name, string $email, string $password, string $confirmation)
    {
        return $this->artisan('medspoint:create-admin')
            ->expectsQuestion('Full name', $name)
            ->expectsQuestion('Email', $email)
            ->expectsQuestion('Password', $password)
            ->expectsQuestion('Confirm password', $confirmation);
    }
}
