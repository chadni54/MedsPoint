<?php

use App\Domains\Authentication\Commands\CreateAdministrator;
use App\Domains\Authentication\Middleware\EnsureStaffSession;
use App\Domains\Authentication\Middleware\RequireWebsite;
use App\Domains\Reminders\Commands\SendReminders;
use App\Shared\Exceptions\Handler as ApiExceptionHandler;
use App\Shared\Exceptions\QueryExceptionReporter;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            Route::middleware('api')
                ->prefix('api/v1')
                ->group(base_path('routes/api/v1.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // API only: there is no login page to redirect guests to.
        $middleware->redirectGuestsTo(fn () => null);

        // Cookie sessions and CSRF checks for requests from the website.
        $middleware->statefulApi();

        $middleware->alias([
            'website' => RequireWebsite::class,
            'staff' => EnsureStaffSession::class,
        ]);
    })
    ->withCommands([CreateAdministrator::class, SendReminders::class])
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->report(new QueryExceptionReporter);
        $exceptions->render(
            fn (Throwable $e, Request $request) => app(ApiExceptionHandler::class)->render($e, $request)
        );
    })->create();
