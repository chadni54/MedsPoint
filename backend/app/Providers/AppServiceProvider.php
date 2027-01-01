<?php

namespace App\Providers;

use App\Models\User;
use App\Shared\Support\NetworkAddress;
use Illuminate\Auth\Access\Response;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Validation\UncompromisedVerifier;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\NotPwnedVerifier;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Laravel waits 30 seconds for the leaked password service. That is too long for a form.
        $this->app->extend(
            UncompromisedVerifier::class,
            fn ($verifier, $app) => new NotPwnedVerifier($app[HttpFactory::class], 3),
        );
    }

    public function boot(): void
    {
        // The store must keep a session for as long as "Remember me" allows.
        // EnsureStaffSession applies the shorter idle limit.
        config(['session.lifetime' => config('authentication.session.remember_days') * 24 * 60]);

        $this->definePermissionChecks();
        $this->defineRateLimits();
    }

    /** Permission codes such as "patients.export" work in Gate, can() and the "can:" middleware. */
    private function definePermissionChecks(): void
    {
        Gate::before(function (User $user, string $ability) {
            if (! str_contains($ability, '.')) {
                return null;
            }

            return $this->answer($user->hasPermission($ability));
        });

        // The forms of both modules, and the page where the list is kept, need the medicines.
        Gate::define('choose-medicines', fn (User $user) => $this->answer(
            $user->hasPermission('gp_requests.view')
                || $user->hasPermission('orders.edit')
                || $user->hasPermission('medicines.view'),
        ));
    }

    private function answer(bool $isAllowed): Response
    {
        return $isAllowed ? Response::allow() : Response::deny('You do not have access to this page.');
    }

    private function defineRateLimits(): void
    {
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(120)
            ->by($request->user()?->id ?: $request->ip()));

        foreach ([
            'patient-writes' => 'writes_per_minute',
            'patient-exports' => 'exports_per_minute',
            'patient-imports' => 'imports_per_minute',
        ] as $name => $limit) {
            RateLimiter::for($name, fn (Request $request) => Limit::perMinute(config("patients.limits.{$limit}"))
                ->by($request->user()->id));
        }

        RateLimiter::for('gp-request-writes', fn (Request $request) => Limit::perMinute(config('gp_requests.limits.writes_per_minute'))
            ->by($request->user()->id));

        RateLimiter::for('order-writes', fn (Request $request) => Limit::perMinute(config('orders.limits.writes_per_minute'))
            ->by($request->user()->id));

        RateLimiter::for('inventory-writes', fn (Request $request) => Limit::perMinute(config('inventory.limits.writes_per_minute'))
            ->by($request->user()->id));

        RateLimiter::for('reminder-writes', fn (Request $request) => Limit::perMinute(config('reminders.limits.writes_per_minute'))
            ->by($request->user()->id));

        RateLimiter::for('package-writes', fn (Request $request) => Limit::perMinute(config('packages.limits.writes_per_minute'))
            ->by($request->user()->id));

        RateLimiter::for('delivery-writes', fn (Request $request) => Limit::perMinute(config('deliveries.limits.writes_per_minute'))
            ->by($request->user()->id));

        RateLimiter::for('rider-writes', fn (Request $request) => Limit::perMinute(config('riders.limits.writes_per_minute'))
            ->by($request->user()->id));

        RateLimiter::for('rider-pins', fn (Request $request) => Limit::perMinute(config('riders.limits.pin_resets_per_minute'))
            ->by($request->user()->id));

        RateLimiter::for('delivery-list-writes', fn (Request $request) => Limit::perMinute(config('delivery_lists.limits.writes_per_minute'))
            ->by($request->user()->id));

        RateLimiter::for('schedule-writes', fn (Request $request) => Limit::perMinute(config('schedule.limits.writes_per_minute'))
            ->by($request->user()->id));

        RateLimiter::for('failed-delivery-writes', fn (Request $request) => Limit::perMinute(config('failed_deliveries.limits.writes_per_minute'))
            ->by($request->user()->id));

        RateLimiter::for('return-writes', fn (Request $request) => Limit::perMinute(config('returns.limits.writes_per_minute'))
            ->by($request->user()->id));

        RateLimiter::for('setting-writes', fn (Request $request) => Limit::perMinute(config('settings.limits.writes_per_minute'))
            ->by($request->user()->id));

        RateLimiter::for('user-writes', fn (Request $request) => Limit::perMinute(config('users.limits.writes_per_minute'))
            ->by($request->user()->id));

        RateLimiter::for('user-invites', fn (Request $request) => Limit::perMinute(config('users.limits.invites_per_minute'))
            ->by($request->user()->id));

        RateLimiter::for('password-reset', fn (Request $request) => Limit::perMinutes(
            config('authentication.reset_link.address_minutes'),
            config('authentication.reset_link.address_max_requests'),
        )->by(NetworkAddress::limitKey($request->ip())));
    }
}
