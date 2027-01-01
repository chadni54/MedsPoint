<?php

namespace Tests\Feature\Schedule;

use App\Domains\Deliveries\Models\DeliveryRequest;
use App\Domains\Schedule\Services\ScheduleService;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Tests\Feature\Deliveries\DeliveriesTestCase;
use Tests\Support\Browser;

/** Also for Riders and Delivery lists: all three need riders with deliveries. */
abstract class ScheduleTestCase extends DeliveriesTestCase
{
    protected const SCHEDULE = '/api/v1/schedule';

    protected const LISTS = '/api/v1/delivery-lists';

    protected const RIDERS = '/api/v1/riders';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'schedule.limits.writes_per_minute' => 1000,
            'delivery_lists.limits.writes_per_minute' => 1000,
            'riders.limits.writes_per_minute' => 1000,
            'riders.limits.pin_resets_per_minute' => 1000,
        ]);
    }

    protected function newRider(string $name = 'Leila Hassan'): User
    {
        return User::factory()->rider()->create(['full_name' => $name]);
    }

    /**
     * @param  list<DeliveryRequest>  $deliveries
     * @param  array<string, mixed>  $changes
     */
    protected function assigning(array $deliveries, ?User $rider, array $changes = []): TestResponse
    {
        return $this->browser->post(self::SCHEDULE.'/assignments', [
            'deliveries' => array_map(fn (DeliveryRequest $delivery) => $delivery->only(['id', 'version']), $deliveries),
            'slot_from' => '09:00',
            'slot_to' => '13:00',
            'rider_id' => $rider?->id,
            ...$changes,
        ]);
    }

    /** @param array<string, mixed> $changes */
    protected function assignedDelivery(User $rider, array $changes = []): DeliveryRequest
    {
        $delivery = $this->newDelivery(changes: $changes);
        $this->assigning([$delivery], $rider)->assertCreated();

        return $delivery->refresh();
    }

    /** @param array<string, mixed> $changes */
    protected function reassigning(DeliveryRequest $delivery, ?User $rider, array $changes = []): TestResponse
    {
        return $this->browser->post(self::SCHEDULE."/deliveries/{$delivery->id}/reassign", [
            'version' => $delivery->version, 'rider_id' => $rider?->id, 'reason' => 'Vehicle problem', ...$changes,
        ]);
    }

    /** As the rider app will do it. */
    protected function riderCancels(DeliveryRequest $delivery, User $rider): DeliveryRequest
    {
        app(ScheduleService::class)->cancelByRider($delivery->id, 'Vehicle problem', $rider);

        return $delivery->refresh();
    }

    /**
     * Every route of the module must be in the list, and is refused without its permission,
     * for a guest and for a rider.
     *
     * @param  array<string, list<array{string, string}>>  $routes  Permission => method and address.
     */
    protected function assertRoutesAreProtected(string $domain, array $routes): void
    {
        $registered = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => str_contains($route->getActionName(), "Domains\\{$domain}\\"));
        $this->assertCount(count(array_merge(...array_values($routes))), $registered);

        $guest = new Browser($this);
        $guest->get('/sanctum/csrf-cookie');
        $token = $this->newRider('Token Rider')->createToken('app')->plainTextToken;

        foreach ($routes as $permission => $list) {
            DB::table('user_type_permissions')->where('user_type', 'administrator')->delete();
            $all = DB::table('permissions')->where('code', '!=', $permission)->pluck('code');
            DB::table('user_type_permissions')->insert($all->map(fn ($code) => ['user_type' => 'administrator', 'permission_code' => $code])->all());
            [, $browser] = $this->signIn('administrator');

            foreach ($list as [$method, $uri]) {
                $browser->{$method}($uri)->assertForbidden()->assertJsonPath('message', 'You do not have access to this page.');
                $guest->{$method}($uri)->assertUnauthorized();
                app('auth')->forgetGuards();
                $this->assertContains($this->json($method, $uri, [], ['Authorization' => "Bearer {$token}"])->status(), [401, 403], $uri);
            }
        }
    }

    /** @param callable(): mixed $action */
    protected function queriesOf(callable $action): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $action();

        return count(DB::getQueryLog());
    }
}
