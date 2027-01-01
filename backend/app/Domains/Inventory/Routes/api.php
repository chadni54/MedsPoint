<?php

use App\Domains\Inventory\Controllers\InventoryController;
use App\Domains\Inventory\Controllers\StockController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'staff', 'throttle:api'])->group(function (): void {
    Route::middleware('can:inventory.view')->group(function (): void {
        Route::get('/inventory', [InventoryController::class, 'index']);
        Route::get('/inventory/alerts', [InventoryController::class, 'alerts']);
        Route::get('/inventory/forecast', [InventoryController::class, 'forecast']);
        Route::get('/inventory/settings', [InventoryController::class, 'settings']);
        Route::get('/inventory/{medicine}', [InventoryController::class, 'show'])->whereUuid('medicine');
        Route::get('/inventory/{medicine}/movements', [InventoryController::class, 'movements'])->whereUuid('medicine');
        // Who gets which medicine is health data.
        Route::get('/inventory/{medicine}/patients-due', [InventoryController::class, 'patientsDue'])
            ->middleware('can:patients.view')->whereUuid('medicine');
    });

    Route::middleware('throttle:inventory-writes')->group(function (): void {
        Route::middleware('can:inventory.edit')->group(function (): void {
            Route::post('/inventory/{medicine}/stock-in', [StockController::class, 'receive'])->whereUuid('medicine');
            Route::post('/inventory/{medicine}/stock-out', [StockController::class, 'remove'])->whereUuid('medicine');
        });

        Route::middleware('can:inventory.adjust')->group(function (): void {
            Route::post('/inventory/{medicine}/adjustments', [StockController::class, 'adjust'])->whereUuid('medicine');
            Route::patch('/inventory/{medicine}/batches/{batch}', [StockController::class, 'correctBatch'])->whereUuid(['medicine', 'batch']);
            Route::put('/inventory/settings', [InventoryController::class, 'saveSettings']);
        });
    });
});
