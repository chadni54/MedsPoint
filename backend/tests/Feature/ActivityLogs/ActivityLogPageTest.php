<?php

namespace Tests\Feature\ActivityLogs;

use App\Domains\ActivityLogs\Enums\ActivityAction;
use App\Domains\ActivityLogs\Enums\ActivityModule;
use App\Domains\ActivityLogs\Models\ActivityLog;
use App\Domains\ActivityLogs\Services\ActivityRecorder;
use App\Domains\ActivityLogs\Support\ActivityRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use LogicException;
use Tests\Support\Browser;
use Tests\TestCase;

class ActivityLogPageTest extends TestCase
{
    use RefreshDatabase;

    private const SEARCH = '/api/v1/activity-logs/search';

    private User $admin;

    private Browser $browser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-07-10 12:00:00');
        $this->admin = User::factory()->administrator()->create(['full_name' => 'Ana Admin']);
        $this->browser = new Browser($this);
        $this->browser->login($this->admin->email)->assertOk();
        DB::table('activity_logs')->delete();
    }

    private function entry(ActivityAction $action, ?User $by, string $label = 'OR-1', ?string $at = null): int
    {
        $now = now();
        $this->travelTo($at ?? $now);
        DB::transaction(fn () => app(ActivityRecorder::class)->record($action, $by, new ActivityRecord($label, 'order', 'an-id')));
        $this->travelTo($now);

        return ActivityLog::query()->max('id');
    }

    /** @param array<string, mixed> $filters */
    private function found(array $filters = []): array
    {
        return array_column($this->browser->post(self::SEARCH, $filters)->assertOk()->json('data.entries'), 'id');
    }

    public function test_the_newest_entry_is_first_also_within_one_second(): void
    {
        $one = $this->entry(ActivityAction::OrdersEntered, $this->admin);
        $two = $this->entry(ActivityAction::OrdersChanged, $this->admin);
        $old = $this->entry(ActivityAction::OrdersEntered, $this->admin, at: '2027-07-09 12:00:00');

        $this->assertSame([$two, $one, $old], $this->found());
        $this->browser->post(self::SEARCH)
            ->assertJsonPath('data.entries.0.user_name', 'Ana Admin')
            ->assertJsonPath('data.entries.0.role', 'Administrator')
            ->assertJsonPath('data.entries.0.module', 'Orders')
            ->assertJsonPath('data.entries.0.action', 'Changed order')
            ->assertJsonPath('data.entries.0.record', ['label' => 'OR-1', 'type' => 'order', 'id' => 'an-id'])
            ->assertJsonMissingPath('data.entries.0.changes')
            ->assertJsonPath('data.meta.total', 3);
    }

    /** It is summer: a UK day starts at 23:00 UTC of the day before. */
    public function test_days_are_uk_days_and_today_counts(): void
    {
        $today = $this->entry(ActivityAction::OrdersEntered, $this->admin, at: '2027-07-09 23:00:00');
        $yesterday = $this->entry(ActivityAction::OrdersEntered, $this->admin, at: '2027-07-09 22:59:59');
        $lastWeek = $this->entry(ActivityAction::OrdersEntered, $this->admin, at: '2027-07-03 22:59:59');

        $this->assertSame([$today], $this->found(['days' => 1]));
        $this->assertSame([$today, $yesterday], $this->found());
        $this->assertSame([$today, $yesterday, $lastWeek], $this->found(['days' => 30]));
    }

    public function test_every_filter(): void
    {
        $other = User::factory()->pharmacyStaff()->create(['full_name' => 'Pat 100%']);
        $mine = $this->entry(ActivityAction::OrdersEntered, $this->admin, 'OR-77');
        $theirs = $this->entry(ActivityAction::PatientsAdded, $other, 'PT-12');
        $system = $this->entry(ActivityAction::RemindersSent, null, 'PT-13');
        DB::transaction(fn () => app(ActivityRecorder::class)->recordUnknownUser(ActivityAction::AccountLoginFailed));
        $unknown = ActivityLog::query()->max('id');

        $this->assertSame([$mine], $this->found(['user_id' => $this->admin->id]));
        $this->assertSame([$system], $this->found(['user_id' => 'system']));
        $this->assertSame([$theirs], $this->found(['module' => 'patients']));
        $this->assertSame([$mine], $this->found(['action' => 'orders.entered']));
        $this->assertSame([$theirs], $this->found(['search' => 'pat 100%']));
        $this->assertSame([], $this->found(['search' => '_R-77']));
        $this->assertSame([$system, $theirs], $this->found(['search' => 'pt-1']));
        $this->assertSame([$unknown], $this->found(['search' => 'unknown']));
        $this->assertSame([], $this->found(['module' => 'orders', 'action' => 'patients.added']));
    }

    public function test_a_wrong_filter_is_refused(): void
    {
        foreach ([['days' => 2], ['days' => 9999], ['module' => 'x'], ['action' => 'x'], ['user_id' => 'x'], ['page' => 0], ['search' => str_repeat('a', 121)]] as $filters) {
            $this->browser->post(self::SEARCH, $filters)->assertUnprocessable();
        }
    }

    public function test_pages_have_25_entries_and_few_queries(): void
    {
        foreach (range(1, 30) as $number) {
            $this->entry(ActivityAction::OrdersEntered, $this->admin, "OR-{$number}");
        }

        DB::enableQueryLog();
        $this->assertCount(25, $this->found());
        $this->assertLessThan(12, count(DB::getQueryLog()));
        $this->assertCount(5, $this->found(['page' => 2]));
    }

    public function test_one_entry_shows_its_changes(): void
    {
        app(ActivityRecorder::class)->record(ActivityAction::PatientsChanged, $this->admin, new ActivityRecord('PT-1', 'patient', 'x'), [
            'status' => ['old' => 'active', 'new' => 'inactive'], 'nhs_number' => ['old' => '9990000018', 'new' => '9990000026'],
        ]);
        $id = ActivityLog::query()->max('id');

        $this->browser->get("/api/v1/activity-logs/{$id}")->assertOk()->assertJsonPath('data.entry.changes', [
            ['field' => 'Status', 'before' => 'Active', 'after' => 'Inactive', 'is_hidden' => false],
            ['field' => 'NHS number', 'before' => null, 'after' => null, 'is_hidden' => true],
        ]);
        $this->browser->get('/api/v1/activity-logs/999999')->assertNotFound();
        $this->browser->get('/api/v1/activity-logs/abc')->assertNotFound();
        $this->browser->get('/api/v1/activity-logs/99999999999999999999')->assertNotFound();
    }

    public function test_the_filters_list_every_user_and_every_action(): void
    {
        $inactive = User::factory()->rider()->inactive()->create(['full_name' => 'Zed Rider']);
        $data = $this->browser->get('/api/v1/activity-logs/filters')->assertOk()->json('data');

        $this->assertSame([['id' => 'system', 'name' => 'Medspoint'], ['id' => $this->admin->id, 'name' => 'Ana Admin'], ['id' => $inactive->id, 'name' => 'Zed Rider']], $data['users']);
        $this->assertCount(count(ActivityModule::cases()), $data['modules']);
        $this->assertSame(count(ActivityAction::cases()), array_sum(array_map(fn ($module) => count($module['actions']), $data['modules'])));
        $this->assertNotContains([], array_column($data['modules'], 'actions'));
    }

    public function test_only_people_with_the_permission_can_read_it(): void
    {
        $guest = new Browser($this);
        $guest->get('/sanctum/csrf-cookie');
        $token = User::factory()->rider()->create()->createToken('app')->plainTextToken;
        $staff = [];

        foreach (['pharmacyStaff', 'dispatcher'] as $role) {
            $staff[] = $browser = new Browser($this);
            $browser->login(User::factory()->{$role}()->create()->email)->assertOk();
        }

        foreach ([['post', self::SEARCH], ['get', '/api/v1/activity-logs/filters'], ['get', '/api/v1/activity-logs/1']] as [$method, $uri]) {
            $guest->{$method}($uri)->assertUnauthorized();
            array_map(fn (Browser $browser) => $browser->{$method}($uri)->assertForbidden(), $staff);
            app('auth')->forgetGuards();
            $this->assertContains($this->json($method, $uri, [], ['Authorization' => "Bearer {$token}"])->status(), [401, 403]);
        }
    }

    public function test_an_entry_cannot_be_changed_or_deleted(): void
    {
        $this->entry(ActivityAction::OrdersEntered, $this->admin);
        $entry = ActivityLog::query()->sole();

        foreach ([fn () => $entry->forceFill(['user_name' => 'X'])->save(), fn () => $entry->delete()] as $change) {
            try {
                $change();
                $this->fail('The entry was changed.');
            } catch (LogicException) {
                $this->assertSame('Ana Admin', ActivityLog::query()->sole()->user_name);
            }
        }

        foreach (['patch', 'put', 'delete'] as $method) {
            $this->browser->{$method}("/api/v1/activity-logs/{$entry->id}")->assertStatus(405);
        }
    }

    public function test_an_entry_keeps_the_name_and_role_of_that_moment(): void
    {
        $user = User::factory()->pharmacyStaff()->create(['full_name' => 'Old Name']);
        $this->entry(ActivityAction::OrdersEntered, $user);
        $user->forceFill(['full_name' => 'New Name', 'user_type' => 'dispatcher'])->save();

        $this->browser->post(self::SEARCH)->assertJsonPath('data.entries.0.user_name', 'Old Name')->assertJsonPath('data.entries.0.role', 'Pharmacy staff');
    }
}
