<?php

use App\Domains\Orders\Controllers\OrderController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'staff', 'throttle:api'])->group(function (): void {
    Route::middleware('can:orders.view')->group(function (): void {
        // A POST, so that a typed patient name is not in the address or the server's access log.
        Route::post('/orders/search', [OrderController::class, 'search']);
        Route::get('/orders/{order}', [OrderController::class, 'show'])->whereUuid('order');
    });

    Route::get('/orders/approved-gp-requests/{patient}', [OrderController::class, 'approvedGpRequests'])
        ->middleware('can:orders.edit')
        ->whereUuid('patient');

    Route::middleware('throttle:order-writes')->group(function (): void {
        Route::middleware('can:orders.edit')->group(function (): void {
            Route::post('/orders', [OrderController::class, 'store']);
            Route::patch('/orders/{order}', [OrderController::class, 'update'])->whereUuid('order');
        });

        // No endpoint accepts a status: each step checks the one before it.
        Route::middleware('can:orders.dispense')->group(function (): void {
            Route::post('/orders/{order}/start-dispensing', [OrderController::class, 'startDispensing'])->whereUuid('order');
            Route::put('/orders/{order}/checks', [OrderController::class, 'check'])->whereUuid('order');
            Route::post('/orders/{order}/finish-dispensing', [OrderController::class, 'finishDispensing'])->whereUuid('order');
            Route::post('/orders/{order}/pack', [OrderController::class, 'pack'])->whereUuid('order');
        });
    });
});
