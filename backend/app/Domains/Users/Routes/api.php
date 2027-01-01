<?php

use App\Domains\Users\Controllers\InviteController;
use App\Domains\Users\Controllers\RoleController;
use App\Domains\Users\Controllers\StaffController;
use Illuminate\Support\Facades\Route;

// For people with an invite link, who cannot sign in yet.
Route::middleware('throttle:password-reset')->group(function (): void {
    Route::post('/auth/invite/check', [InviteController::class, 'check']);
    Route::post('/auth/invite', [InviteController::class, 'choosePassword']);
});

Route::middleware(['auth:sanctum', 'staff', 'throttle:api'])->group(function (): void {
    Route::middleware('can:users.manage')->group(function (): void {
        // A POST, so that a typed name or address is not in the web address or the server's access log.
        Route::post('/users/search', [StaffController::class, 'search']);
        Route::get('/users/{user}', [StaffController::class, 'show'])->whereUuid('user');

        Route::middleware('throttle:user-writes')->group(function (): void {
            Route::patch('/users/{user}', [StaffController::class, 'update'])->whereUuid('user');
            Route::post('/users/{user}/deactivate', [StaffController::class, 'deactivate'])->whereUuid('user');
            Route::post('/users/{user}/unblock', [StaffController::class, 'unblock'])->whereUuid('user');

            Route::middleware('throttle:user-invites')->group(function (): void {
                Route::post('/users', [StaffController::class, 'store']);
                Route::post('/users/{user}/activate', [StaffController::class, 'activate'])->whereUuid('user');
                Route::post('/users/{user}/invite', [StaffController::class, 'invite'])->whereUuid('user');
            });
        });
    });

    Route::middleware('can:permissions.manage')->group(function (): void {
        Route::get('/roles', [RoleController::class, 'index']);
        Route::get('/roles/{role}', [RoleController::class, 'show']);
        Route::put('/roles/{role}', [RoleController::class, 'update'])->middleware('throttle:user-writes');
    });
});
