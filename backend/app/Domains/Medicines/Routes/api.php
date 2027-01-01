<?php

use App\Domains\Medicines\Controllers\MedicineController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'staff', 'throttle:api'])->group(function (): void {
    Route::get('/medicines', [MedicineController::class, 'index'])->middleware('can:choose-medicines');
    Route::get('/medicines/{medicine}', [MedicineController::class, 'show'])->middleware('can:medicines.view')->whereUuid('medicine');

    Route::middleware('can:medicines.manage')->group(function (): void {
        Route::post('/medicines', [MedicineController::class, 'store']);
        Route::patch('/medicines/{medicine}', [MedicineController::class, 'update'])->whereUuid('medicine');
    });
});
