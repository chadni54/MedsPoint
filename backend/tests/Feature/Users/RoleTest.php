<?php

namespace Tests\Feature\Users;

use App\Domains\Patients\Models\Patient;
use App\Domains\Users\Support\PermissionGrid;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\Support\Browser;
use Tests\TestCase;

class RoleTest extends TestCase
{
    use RefreshDatabase;

    private Browser $browser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->browser = $this->signIn(User::factory()->administrator()->create());
    }

    public function test_every_code_has_a_box_or_is_listed_without_one(): void
    {
        $known = [...PermissionGrid::codes(), ...PermissionGrid::OTHER_CODES, ...array_keys(PermissionGrid::ADMINISTRATOR_CODES)];

        $this->assertEqualsCanonicalizing(DB::table('permissions')->pluck('code')->all(), $known);
    }

    public function test_boxes_have_the_same_codes_or_none_in_common(): void
    {
        $sets = array_merge(...array_map(fn (string $module) => array_values(PermissionGrid::actionsOf($module)), PermissionGrid::modules()));

        foreach ($sets as $one) {
            foreach ($sets as $other) {
                $this->assertTrue($one === $other || array_intersect($one, $other) === []);
            }
        }
    }

    public function test_the_list_has_four_roles_and_counts_inactive_users(): void
    {
        User::factory()->dispatcher()->create();
        User::factory()->dispatcher()->inactive()->create();
        User::factory()->rider()->create();

        $roles = $this->browser->get('/api/v1/roles')->assertOk()->json('data.roles');

        $this->assertSame(['administrator', 'pharmacy_staff', 'dispatcher', 'delivery_rider'], array_column($roles, 'code'));
        $this->assertSame([1, 0, 2, 1], array_column($roles, 'users'));
        $this->assertSame([true, true, true, false], array_column($roles, 'is_editable'));
        $this->assertSame([], $roles[3]['can_use']);
        $this->assertSame(['Users and roles', 'Permissions', 'Settings', 'Activity logs'], array_slice($roles[0]['can_use'], -4));
    }

    public function test_taking_a_box_away_works_at_once_and_touches_nothing_else(): void
    {
        Patient::factory()->create();
        $staff = $this->signIn(User::factory()->pharmacyStaff()->create());
        $staff->post('/api/v1/patients/export', ['format' => 'csv'])->assertOk();
        $before = $this->codes('pharmacy_staff');
        $modules = $this->modules('pharmacy_staff');
        $modules['patients'] = ['view', 'add', 'edit'];

        $this->save('pharmacy_staff', $modules)->assertOk()
            ->assertJsonPath('message', 'Permissions are saved for Pharmacy staff')
            ->assertJsonPath('data.role.version', 2)
            ->assertJsonPath('data.role.users', User::query()->where('user_type', 'pharmacy_staff')->count());

        $staff->post('/api/v1/patients/export', ['format' => 'csv'])->assertForbidden();
        $this->assertSame(['patients.export'], array_values(array_diff($before, $this->codes('pharmacy_staff'))));
        $this->assertSame([], array_diff($this->codes('pharmacy_staff'), $before));
        $event = DB::table('auth_events')->where('event', 'permissions_changed')->sole();
        $this->assertNull($event->user_id);
        $this->assertEquals(['user_type' => 'pharmacy_staff', 'added' => [], 'removed' => ['patients.export']], json_decode($event->details, true));

        $modules['patients'][] = 'export';
        $this->save('pharmacy_staff', $modules, 2)->assertOk();
        $this->assertSame($before, $this->codes('pharmacy_staff'));
    }

    public function test_saving_without_a_change_writes_nothing(): void
    {
        foreach (['administrator', 'pharmacy_staff', 'dispatcher'] as $role) {
            $before = $this->codes($role);
            $this->save($role, $this->modules($role))->assertOk()->assertJsonPath('data.role.version', 1);
            $this->assertSame($before, $this->codes($role));
        }

        $this->assertDatabaseMissing('auth_events', ['event' => 'permissions_changed']);
    }

    public function test_every_box_can_be_cleared_but_the_fixed_codes_stay(): void
    {
        $none = array_fill_keys(PermissionGrid::modules(), []);

        $this->save('administrator', $none)->assertOk();

        $this->assertEqualsCanonicalizing(
            [...PermissionGrid::OTHER_CODES, ...array_keys(PermissionGrid::ADMINISTRATOR_CODES)],
            $this->codes('administrator'),
        );
        $this->browser->get('/api/v1/roles')->assertOk();
    }

    public function test_an_impossible_grid_changes_nothing(): void
    {
        $good = $this->modules('dispatcher');
        $before = $this->codes('dispatcher');

        foreach ([
            [...$good, 'users' => ['view']],
            [...$good, 'users.manage' => ['view']],
            [...$good, 'orders' => ['view', 'delete']],
            [...$good, 'orders' => ['view', 'export']],
            [...$good, 'orders' => ['add', 'edit']],
            [...$good, 'orders' => ['view', 'edit']],
            [...$good, 'orders' => 'view'],
            [...$good, 'orders' => [['view']]],
            [...$good, 'orders' => null],
            array_diff_key($good, ['orders' => 1]),
            [],
        ] as $modules) {
            $this->save('dispatcher', $modules)->assertUnprocessable();
        }

        $this->assertSame($before, $this->codes('dispatcher'));
    }

    public function test_the_second_of_two_changes_is_refused(): void
    {
        $modules = $this->modules('dispatcher');
        $this->save('dispatcher', [...$modules, 'riders' => []])->assertOk();

        $this->save('dispatcher', $modules)->assertConflict()->assertJsonPath('code', 'VERSION_CONFLICT');
        $this->assertNotContains('riders.manage', $this->codes('dispatcher'));
    }

    public function test_riders_and_unknown_roles_have_no_grid(): void
    {
        foreach (['delivery_rider', 'owner'] as $role) {
            $this->browser->get("/api/v1/roles/{$role}")->assertNotFound();
            $this->save($role, array_fill_keys(PermissionGrid::modules(), []))->assertNotFound();
        }
    }

    private function signIn(User $user): Browser
    {
        $browser = new Browser($this);
        $browser->login($user->email)->assertOk();

        return $browser;
    }

    /** @return list<string> */
    private function codes(string $role): array
    {
        return DB::table('user_type_permissions')->where('user_type', $role)->orderBy('permission_code')->pluck('permission_code')->all();
    }

    /** @return array<string, list<string>> */
    private function modules(string $role): array
    {
        return array_column($this->browser->get("/api/v1/roles/{$role}")->assertOk()->json('data.role.modules'), 'allowed', 'code');
    }

    /** @param array<string, mixed> $modules */
    private function save(string $role, array $modules, int $version = 1): TestResponse
    {
        return $this->browser->put("/api/v1/roles/{$role}", ['version' => $version, 'modules' => $modules]);
    }
}
