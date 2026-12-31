<?php

use App\Domains\Authentication\Controllers\AuthController;
use App\Domains\Authentication\Controllers\PasswordResetController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function (): void {
    // Limited in AddressLimiter, which counts only failed sign ins.
    Route::post('/login', [AuthController::class, 'login'])->middleware('website');

    Route::middleware('throttle:password-reset')->group(function (): void {
        Route::post('/forgot-password', [PasswordResetController::class, 'requestLink']);
        Route::post('/reset-password/check', [PasswordResetController::class, 'check']);
        Route::post('/reset-password', [PasswordResetController::class, 'reset']);
    });

    Route::middleware(['auth:sanctum', 'staff', 'throttle:api'])->group(function (): void {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });
});
