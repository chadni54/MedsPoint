<?php

use App\Domains\Deliveries\Controllers\DeliveryController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'staff', 'throttle:api'])->group(function (): void {
    Route::middleware('can:deliveries.view')->group(function (): void {
        // A POST, so that a typed patient name is not in the address or the server's access log.
        Route::post('/deliveries/search', [DeliveryController::class, 'search']);
        Route::get('/deliveries/{delivery}', [DeliveryController::class, 'show'])->whereUuid('delivery');
    });

    Route::middleware('can:deliveries.edit')->group(function (): void {
        Route::get('/deliveries/form/{patient}', [DeliveryController::class, 'form'])->whereUuid('patient');

        // No endpoint accepts a status: each step checks the one before it.
        Route::middleware('throttle:delivery-writes')->group(function (): void {
            Route::post('/deliveries', [DeliveryController::class, 'store']);
            Route::patch('/deliveries/{delivery}', [DeliveryController::class, 'update'])->whereUuid('delivery');
            Route::post('/deliveries/{delivery}/cancel', [DeliveryController::class, 'cancel'])->whereUuid('delivery');
        });
    });
});
