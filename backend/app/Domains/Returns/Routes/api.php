<?php

use App\Domains\Returns\Controllers\ReturnController;
use Illuminate\Support\Facades\Route;

// Failed deliveries starts a return, and there is no way to cancel one.
Route::middleware(['auth:sanctum', 'staff', 'throttle:api'])->prefix('returns')->group(function (): void {
    Route::middleware('can:deliveries.view')->group(function (): void {
        // A POST, so that a typed name is not in the address or the server's access log.
        Route::post('/search', [ReturnController::class, 'search']);
        Route::get('/{return}', [ReturnController::class, 'show'])->whereUuid('return');
    });

    Route::post('/{return}/confirm', [ReturnController::class, 'confirm'])
        ->middleware(['can:deliveries.edit', 'throttle:return-writes'])
        ->whereUuid('return');
});
