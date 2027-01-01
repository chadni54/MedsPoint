<?php

use App\Domains\ActivityLogs\Controllers\ActivityLogController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'staff', 'throttle:api', 'can:activity_logs.view'])->group(function (): void {
    // A POST, so that a typed name is not in the web address or the server's access log.
    Route::post('/activity-logs/search', [ActivityLogController::class, 'search']);
    Route::get('/activity-logs/filters', [ActivityLogController::class, 'filters']);
    // At most 18 digits, which always fit in an integer.
    Route::get('/activity-logs/{entry}', [ActivityLogController::class, 'show'])->where('entry', '[0-9]{1,18}');
});
