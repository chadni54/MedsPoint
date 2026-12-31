<?php

use App\Domains\Medicines\Controllers\MedicineController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'staff', 'throttle:api'])->group(function (): void {
    // GP requests are the only place that chooses a medicine for now.
    Route::get('/medicines', [MedicineController::class, 'index'])->middleware('can:gp_requests.view');

    Route::middleware('can:settings.manage')->group(function (): void {
        Route::post('/medicines', [MedicineController::class, 'store']);
        Route::patch('/medicines/{medicine}', [MedicineController::class, 'update'])->whereUuid('medicine');
    });
});
