<?php

use App\Domains\Packages\Controllers\PackageController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'staff', 'throttle:api'])->group(function (): void {
    Route::middleware('can:packages.view')->group(function (): void {
        // A POST, so that a typed patient name is not in the address or the server's access log.
        Route::post('/packages/search', [PackageController::class, 'search']);
        Route::get('/packages/{package}', [PackageController::class, 'show'])->whereUuid('package');
    });

    Route::middleware('can:orders.dispense')->group(function (): void {
        Route::get('/packages/form/{order}', [PackageController::class, 'form'])->whereUuid('order');

        Route::middleware('throttle:package-writes')->group(function (): void {
            Route::post('/packages', [PackageController::class, 'store']);
            Route::put('/packages/{package}/barcode', [PackageController::class, 'changeBarcode'])->whereUuid('package');
        });
    });
});
