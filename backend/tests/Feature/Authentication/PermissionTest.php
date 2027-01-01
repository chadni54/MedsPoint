<?php

namespace Tests\Feature\Authentication;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\Support\Browser;
use Tests\TestCase;

class PermissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['api', 'auth:sanctum', 'staff', 'can:patients.export'])
            ->get('/api/v1/test-export', fn () => response()->json(['ok' => true]));
    }

    public function test_each_user_type_has_the_agreed_codes(): void
    {
        $dispatcher = [
            'gp_requests.decide', 'gp_requests.edit', 'gp_requests.view', 'inventory.view', 'orders.edit', 'orders.view',
            'patients.change_status', 'patients.edit', 'patients.link', 'patients.view', 'riders.manage', 'riders.reset_pin',
            'reminders.edit', 'reminders.view', 'deliveries.assign', 'deliveries.edit', 'deliveries.view', 'packages.view',
        ];
        $pharmacy = [...$dispatcher, 'inventory.adjust', 'inventory.edit', 'medicines.manage', 'medicines.view', 'orders.dispense', 'patients.export', 'patients.view_nhs_number', 'reminders.settings'];
        $administrator = [...$pharmacy, 'activity_logs.view', 'patients.import', 'permissions.manage', 'settings.manage', 'users.manage'];

        $this->assertEqualsCanonicalizing($dispatcher, User::factory()->dispatcher()->create()->permissionCodes());
        $this->assertEqualsCanonicalizing($pharmacy, User::factory()->pharmacyStaff()->create()->permissionCodes());
        $this->assertEqualsCanonicalizing($administrator, User::factory()->administrator()->create()->permissionCodes());
        $this->assertSame([], User::factory()->rider()->create()->permissionCodes());
    }

    public function test_a_route_refuses_a_type_without_the_code(): void
    {
        $dispatcher = new Browser($this);
        $dispatcher->login(User::factory()->dispatcher()->create()->email);
        $dispatcher->get('/api/v1/test-export')
            ->assertForbidden()
            ->assertJsonPath('message', 'You do not have access to this page.');

        $pharmacist = new Browser($this);
        $pharmacist->login(User::factory()->pharmacyStaff()->create()->email);
        $pharmacist->get('/api/v1/test-export')->assertOk();
    }

    public function test_changes_apply_from_the_next_request(): void
    {
        $user = User::factory()->pharmacyStaff()->create();
        $browser = new Browser($this);
        $browser->login($user->email);
        $browser->get('/api/v1/test-export')->assertOk();

        $user->forceFill(['user_type' => 'dispatcher'])->save();
        $browser->get('/api/v1/test-export')->assertForbidden();

        DB::table('user_type_permissions')->insert(['user_type' => 'dispatcher', 'permission_code' => 'patients.export']);
        $browser->get('/api/v1/test-export')->assertOk();
    }

    public function test_privileged_columns_cannot_be_mass_assigned(): void
    {
        $user = (new User)->fill([
            'full_name' => 'A', 'user_type' => 'administrator', 'status' => 'active', 'password' => 'x', 'locked_until' => null,
        ]);

        $this->assertSame(['full_name'], array_keys($user->getAttributes()));
    }
}
