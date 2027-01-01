<?php

use App\Domains\FailedDeliveries\Controllers\FailedDeliveryController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'staff', 'throttle:api'])->prefix('failed-deliveries')->group(function (): void {
    Route::middleware('can:deliveries.view')->group(function (): void {
        // A POST, so that a typed name is not in the address or the server's access log.
        Route::post('/search', [FailedDeliveryController::class, 'search']);
        Route::get('/{failure}', [FailedDeliveryController::class, 'show'])->whereUuid('failure');
    });

    Route::middleware('can:deliveries.edit')->group(function (): void {
        Route::get('/form', [FailedDeliveryController::class, 'form']);

        Route::middleware('throttle:failed-delivery-writes')->group(function (): void {
            Route::post('/', [FailedDeliveryController::class, 'store']);
            Route::post('/{failure}/return', [FailedDeliveryController::class, 'startReturn'])->whereUuid('failure');
        });
    });

    // It chooses a rider.
    Route::post('/{failure}/reschedule', [FailedDeliveryController::class, 'reschedule'])
        ->middleware(['can:deliveries.assign', 'throttle:failed-delivery-writes'])
        ->whereUuid('failure');
});
