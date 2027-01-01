<?php

use App\Domains\Schedule\Controllers\ScheduleController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'staff', 'throttle:api'])->group(function (): void {
    Route::get('/schedule', [ScheduleController::class, 'show'])->middleware('can:deliveries.view');

    Route::middleware('can:deliveries.assign')->group(function (): void {
        Route::get('/schedule/riders', [ScheduleController::class, 'riders']);

        Route::middleware('throttle:schedule-writes')->group(function (): void {
            Route::post('/schedule/assignments', [ScheduleController::class, 'assign']);
            Route::post('/schedule/deliveries/{delivery}/reassign', [ScheduleController::class, 'reassign'])->whereUuid('delivery');
        });
    });

    Route::post('/schedule/deliveries/{delivery}/change-date', [ScheduleController::class, 'changeDate'])
        ->middleware(['can:deliveries.edit', 'throttle:schedule-writes'])
        ->whereUuid('delivery');
});
