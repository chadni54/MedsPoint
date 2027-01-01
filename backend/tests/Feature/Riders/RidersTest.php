<?php

namespace Tests\Feature\Riders;

use App\Domains\Authentication\Enums\UserStatus;
use App\Domains\Riders\Support\RiderPin;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Feature\Schedule\ScheduleTestCase;

class RidersTest extends ScheduleTestCase
{
    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    private function riderForm(array $changes = []): array
    {
        return ['full_name' => 'Adam Price', 'phone' => '07700 900123', 'rider_type' => 'freelance', 'status' => 'active', ...$changes];
    }

    /** @param array<string, mixed> $data */
    private function actOn(User $rider, string $action, array $data = []): TestResponse
    {
        return $this->browser->post(self::RIDERS."/{$rider->id}/{$action}", $data);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return list<string>
     */
    private function ridersFound(array $filters = []): array
    {
        return $this->browser->post(self::RIDERS.'/search', $filters)->assertOk()->json('data.riders.*.rider_code');
    }

    private function giveSession(User $rider): void
    {
        $rider->createToken('app');
        DB::table('sessions')->insert(['id' => Str::random(40), 'user_id' => $rider->id, 'payload' => '', 'last_activity' => time()]);
    }

    private function assertSignedOut(User $rider): void
    {
        $this->assertSame(0, $rider->tokens()->count() + DB::table('sessions')->where('user_id', $rider->id)->count());
    }

    public function test_a_rider_is_added_with_a_temporary_pin(): void
    {
        $answer = $this->browser->post(self::RIDERS, $this->riderForm([
            'full_name' => "  Adam \n Price ", 'user_type' => 'administrator', 'rider_code' => 'RD-1', 'is_available' => false, 'pin' => '111111',
        ]))->assertCreated()
            ->assertJsonPath('message', 'Adam Price is added as a freelance rider')
            ->assertJsonPath('data.rider.rider_code', 'RD-1001')
            ->assertJsonPath('data.rider.phone', '+447700900123')
            ->assertJsonPath('data.rider.pin_status', 'temporary')
            ->assertJsonPath('data.rider.is_available', true);

        $this->assertStringContainsString('no-store', $answer->headers->get('Cache-Control'));
        $pin = $answer->json('data.temporary_pin');
        $this->assertMatchesRegularExpression('/\A\d{6}\z/', $pin);

        $rider = User::query()->findOrFail($answer->json('data.rider.id'));
        $this->assertSame(['delivery_rider', UserStatus::Active, $this->user->id], [$rider->user_type, $rider->status, $rider->created_by]);
        $this->assertTrue(Hash::check($pin, $rider->riderProfile->pin_hash));
        $this->assertTrue($rider->riderProfile->must_change_pin);
        $this->assertDatabaseHas('auth_events', ['event' => 'user_created', 'user_id' => $rider->id, 'done_by' => $this->user->id]);

        // It is shown only once, and its hash never.
        $texts = [
            $this->browser->get(self::RIDERS."/{$rider->id}")->assertOk()->getContent(),
            $this->browser->post(self::RIDERS.'/search')->getContent(),
            json_encode(DB::table('auth_events')->get()),
        ];
        foreach ($texts as $text) {
            $this->assertStringNotContainsString($pin, $text);
            $this->assertStringNotContainsString('pin_hash', $text);
            $this->assertStringNotContainsString('temporary_pin', $text);
        }
    }

    public function test_an_inactive_new_rider_gets_no_pin(): void
    {
        $this->browser->post(self::RIDERS, $this->riderForm(['status' => 'inactive']))->assertCreated()
            ->assertJsonPath('data.temporary_pin', null)->assertJsonPath('data.rider.status', 'inactive');
    }

    public function test_simple_pins_are_not_used(): void
    {
        foreach (['111111', '121212', '123123', '123456', '987654', '012345', '567890'] as $pin) {
            $this->assertTrue(RiderPin::isSimple($pin), $pin);
        }
        foreach (['048213', '112233', '135790'] as $pin) {
            $this->assertFalse(RiderPin::isSimple($pin), $pin);
        }
        foreach (range(1, 200) as $ignored) {
            $this->assertMatchesRegularExpression('/\A\d{6}\z/', RiderPin::temporary());
        }
    }

    public function test_wrong_details_save_nothing(): void
    {
        $this->browser->post(self::RIDERS)->assertUnprocessable()->assertJsonPath('errors', [
            'full_name' => ['Enter the rider name.'],
            'phone' => ['Enter a full UK mobile number.'],
            'rider_type' => ['Choose the rider type.'],
            'status' => ['Choose the status.'],
        ]);

        foreach ([['phone' => '07700 90'], ['status' => 'invited'], ['rider_type' => 'bike'], ['full_name' => ['x']], ['full_name' => str_repeat('a', 121)]] as $wrong) {
            $this->browser->post(self::RIDERS, $this->riderForm($wrong))->assertUnprocessable()->assertJsonValidationErrors(array_key_first($wrong));
        }

        $this->browser->post(self::RIDERS, $this->riderForm())->assertJsonPath('data.rider.rider_code', 'RD-1001');
    }

    public function test_the_list_with_its_tabs_and_search(): void
    {
        $leila = $this->newRider();
        $this->browser->post(self::RIDERS, $this->riderForm())->assertCreated();
        User::factory()->rider()->inactive()->create(['full_name' => 'Nadia Ali']);
        $this->assignedDelivery($leila, ['delivery_type' => 'same_day']);
        $this->assignedDelivery($leila);
        $leila->riderProfile->forceFill(['pin_locked_at' => now()])->save();

        $this->browser->post(self::RIDERS.'/search')->assertOk()
            ->assertJsonPath('data.riders.*.rider_code', ['RD-1001', 'RD-1002', 'RD-1003'])
            ->assertJsonPath('data.riders.*.pin_status', ['locked', 'temporary', 'set'])
            ->assertJsonPath('data.riders.*.deliveries_today', [1, 0, 0])
            ->assertJsonPath('data.counts', ['all' => 3, 'active' => 2, 'inactive' => 1]);

        foreach (['adam  PR', 'rd-1002', '07700 900123', '+447700900123', '900123'] as $text) {
            $this->assertSame(['RD-1002'], $this->ridersFound(['search' => $text]), $text);
        }
        $this->assertSame(['RD-1002'], $this->ridersFound(['type' => 'freelance']));
        $this->assertSame(['RD-1003'], $this->ridersFound(['tab' => 'inactive']));
        // Staff are never found.
        $this->assertSame([], $this->ridersFound(['search' => $this->user->full_name]));
        $this->assertSame([], $this->ridersFound(['search' => '%']));
        $this->browser->post(self::RIDERS.'/search', ['tab' => 'invited'])->assertUnprocessable();
    }

    public function test_codes_are_sorted_as_numbers(): void
    {
        DB::table('number_sequences')->where('name', 'riders')->update(['last_number' => 9998]);
        $this->newRider();
        $this->newRider();

        $this->assertSame(['RD-9999', 'RD-10000'], $this->ridersFound());
    }

    public function test_a_rider_is_edited(): void
    {
        $rider = $this->newRider();
        $url = self::RIDERS."/{$rider->id}";

        $this->browser->patch($url, $this->riderForm(['version' => 1]))->assertOk()
            ->assertJsonPath('message', 'Adam Price is saved')->assertJsonPath('data.temporary_pin', null)
            ->assertJsonPath('data.rider.version', 2)->assertJsonPath('data.rider.rider_code', 'RD-1001');
        $this->assertDatabaseHas('auth_events', ['event' => 'user_updated', 'user_id' => $rider->id]);

        $this->browser->patch($url, $this->riderForm(['version' => 1, 'full_name' => 'Old Form']))->assertConflict()->assertJsonPath('code', 'VERSION_CONFLICT');
        $this->browser->patch($url, $this->riderForm())->assertUnprocessable()->assertJsonValidationErrors('version');
        // Nothing changed, so there is no new version.
        $this->browser->patch($url, $this->riderForm(['version' => 2]))->assertOk()->assertJsonPath('data.rider.version', 2);
    }

    public function test_a_pin_reset(): void
    {
        $rider = $this->newRider();
        $rider->forceFill(['failed_login_count' => 5])->save();
        $rider->riderProfile->forceFill(['pin_locked_at' => now()])->save();
        $this->giveSession($rider);

        $answer = $this->actOn($rider, 'reset-pin')->assertOk()
            ->assertJsonPath('message', 'Leila Hassan has a new temporary PIN')->assertJsonPath('data.rider.pin_status', 'temporary');

        $this->assertStringContainsString('no-store', $answer->headers->get('Cache-Control'));
        $profile = $rider->refresh()->riderProfile->refresh();
        $this->assertTrue(Hash::check($answer->json('data.temporary_pin'), $profile->pin_hash));
        $this->assertFalse(Hash::check('482913', $profile->pin_hash));
        $this->assertSame([null, true, 0], [$profile->pin_locked_at, $profile->must_change_pin, $rider->failed_login_count]);
        $this->assertSignedOut($rider);
        $this->assertDatabaseHas('auth_events', ['event' => 'pin_reset', 'user_id' => $rider->id, 'done_by' => $this->user->id, 'details' => null]);

        $this->actOn(User::factory()->rider()->inactive()->create(), 'reset-pin')->assertConflict()->assertJsonPath('code', 'WRONG_STATUS');
    }

    public function test_a_rider_with_open_deliveries_cannot_become_inactive(): void
    {
        $rider = $this->newRider();
        $delivery = $this->assignedDelivery($rider);
        $this->giveSession($rider);

        foreach (['rider_assigned', 'out_for_delivery'] as $status) {
            $this->moveTo($delivery, $status);
            $this->actOn($rider, 'deactivate', ['version' => 1])->assertConflict()->assertJsonPath('code', 'OPEN_DELIVERIES')
                ->assertJsonPath('message', '1 delivery is not finished. Reassign it first.');
            $this->browser->patch(self::RIDERS."/{$rider->id}", $this->riderForm(['version' => 1, 'status' => 'inactive']))->assertConflict();
        }
        $this->assertSame(['Leila Hassan', UserStatus::Active], [$rider->refresh()->full_name, $rider->status]);
        $this->browser->get(self::RIDERS."/{$rider->id}")->assertJsonPath('data.rider.open_deliveries', 1);

        // The rider still has the package.
        $this->moveTo($delivery, 'failed');
        $this->actOn($rider, 'deactivate', ['version' => 1])->assertConflict()->assertJsonPath('code', 'OPEN_DELIVERIES');

        $this->moveTo($delivery, 'returned');
        $this->actOn($rider, 'deactivate', ['version' => 1])->assertOk()->assertJsonPath('message', 'Leila Hassan is inactive')
            ->assertJsonPath('data.temporary_pin', null);
        $this->assertSame(UserStatus::Inactive, $rider->refresh()->status);
        $this->assertSignedOut($rider);
        $this->assertDatabaseHas('auth_events', ['event' => 'user_deactivated', 'user_id' => $rider->id]);
    }

    public function test_an_active_rider_again_gets_a_new_pin(): void
    {
        $rider = User::factory()->rider()->inactive()->create();

        $pin = $this->actOn($rider, 'activate', ['version' => 1])->assertOk()->json('data.temporary_pin');
        $this->assertTrue(Hash::check($pin, $rider->riderProfile->refresh()->pin_hash));
        $this->assertDatabaseHas('auth_events', ['event' => 'user_activated', 'user_id' => $rider->id]);
        $this->actOn($rider, 'activate', ['version' => 2])->assertOk()->assertJsonPath('data.temporary_pin', null);

        // The same through the form.
        $this->actOn($rider, 'deactivate', ['version' => 2])->assertOk();
        $this->assertNotNull($this->browser->patch(self::RIDERS."/{$rider->id}", $this->riderForm(['version' => 3]))->assertOk()->json('data.temporary_pin'));
    }

    public function test_the_deliveries_of_a_rider(): void
    {
        $rider = $this->newRider();
        $today = $this->assignedDelivery($rider, ['delivery_type' => 'same_day']);
        $later = $this->assignedDelivery($rider);
        $this->moveTo($today, 'delivered');
        $this->assignedDelivery($this->newRider('Sam Carter'), ['delivery_type' => 'same_day']);
        $url = self::RIDERS."/{$rider->id}/deliveries";

        $this->browser->get($url)->assertOk()->assertJsonPath('data.date', '2026-12-22')
            ->assertJsonPath('data.deliveries.*.request_code', [$today->request_code]);
        $this->browser->get("{$url}?date=2026-12-28")->assertJsonPath('data.deliveries.*.request_code', [$later->request_code]);
        $this->browser->get("{$url}?only_open=1")->assertJsonPath('data.date', null)
            ->assertJsonPath('data.deliveries.*.request_code', [$later->request_code]);
        $this->browser->get("{$url}?date=9999-99-99")->assertUnprocessable();
    }

    /** Otherwise a dispatcher could rename, sign out or deactivate an administrator here. */
    public function test_staff_accounts_cannot_be_reached(): void
    {
        $admin = User::factory()->administrator()->create();
        $this->giveSession($admin);
        $before = DB::table('users')->find($admin->id);
        $url = self::RIDERS."/{$admin->id}";

        $this->browser->get($url)->assertNotFound();
        $this->browser->get("{$url}/deliveries")->assertNotFound();
        $this->browser->patch($url, $this->riderForm(['version' => 1]))->assertNotFound();
        $this->browser->patch($url, $this->riderForm(['version' => 1, 'status' => 'inactive']))->assertNotFound();
        foreach (['deactivate', 'activate', 'reset-pin'] as $action) {
            $this->actOn($admin, $action, ['version' => 1])->assertNotFound();
        }

        $this->assertEquals($before, DB::table('users')->find($admin->id));
        $this->assertSame(1, $admin->tokens()->count());
        $this->assertDatabaseCount('rider_profiles', 0);
    }

    public function test_every_route_checks_its_permission(): void
    {
        $url = self::RIDERS.'/'.$this->newRider()->id;

        $this->assertRoutesAreProtected('Riders', [
            'riders.manage' => [
                ['post', self::RIDERS.'/search'], ['post', self::RIDERS], ['get', $url], ['patch', $url], ['post', "{$url}/deactivate"], ['post', "{$url}/activate"],
            ],
            'deliveries.view' => [['get', "{$url}/deliveries"]],
            'riders.reset_pin' => [['post', "{$url}/reset-pin"]],
        ]);
    }

    public function test_pin_resets_have_their_own_limit(): void
    {
        config(['riders.limits.pin_resets_per_minute' => 1]);
        $rider = $this->newRider();

        $this->actOn($rider, 'reset-pin')->assertOk();
        $this->actOn($rider, 'reset-pin')->assertTooManyRequests();
    }

    public function test_more_riders_need_no_more_queries(): void
    {
        $this->newRider();
        $before = $this->queriesOf(fn () => $this->ridersFound());
        $this->newRider();
        $this->newRider();

        $this->assertSame($before, $this->queriesOf(fn () => $this->ridersFound()));
    }
}
