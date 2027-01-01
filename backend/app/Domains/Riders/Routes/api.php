<?php

use App\Domains\Riders\Controllers\RiderController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'staff', 'throttle:api'])->group(function (): void {
    Route::middleware('can:riders.manage')->group(function (): void {
        // A POST, so that a typed name or number is not in the address or the server's access log.
        Route::post('/riders/search', [RiderController::class, 'search']);
        Route::get('/riders/{rider}', [RiderController::class, 'show'])->whereUuid('rider');
        Route::get('/riders/{rider}/deliveries', [RiderController::class, 'deliveries'])
            ->middleware('can:deliveries.view')
            ->whereUuid('rider');

        Route::middleware('throttle:rider-writes')->group(function (): void {
            Route::post('/riders', [RiderController::class, 'store']);
            Route::patch('/riders/{rider}', [RiderController::class, 'update'])->whereUuid('rider');
            Route::post('/riders/{rider}/deactivate', [RiderController::class, 'deactivate'])->whereUuid('rider');
            Route::post('/riders/{rider}/activate', [RiderController::class, 'activate'])->whereUuid('rider');
        });
    });

    Route::post('/riders/{rider}/reset-pin', [RiderController::class, 'resetPin'])
        ->middleware(['can:riders.reset_pin', 'throttle:rider-pins'])
        ->whereUuid('rider');
});
