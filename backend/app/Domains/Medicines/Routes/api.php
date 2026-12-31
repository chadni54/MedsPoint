<?php

use App\Domains\Medicines\Controllers\MedicineController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'staff', 'throttle:api'])->group(function (): void {
    Route::get('/medicines', [MedicineController::class, 'index'])->middleware('can:choose-medicines');

    Route::middleware('can:settings.manage')->group(function (): void {
        Route::post('/medicines', [MedicineController::class, 'store']);
        Route::patch('/medicines/{medicine}', [MedicineController::class, 'update'])->whereUuid('medicine');
        Route::put('/medicines/{medicine}/stock', [MedicineController::class, 'changeStock'])->whereUuid('medicine');
    });
});
