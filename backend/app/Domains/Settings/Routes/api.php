<?php

use App\Domains\Settings\Controllers\PatientMessageController;
use Illuminate\Support\Facades\Route;

// GP surgeries belong to Patients, and the settings of reminders and forecasts to those modules.
Route::middleware(['auth:sanctum', 'staff', 'throttle:api', 'can:settings.manage'])->group(function (): void {
    Route::get('/settings/patient-messages', [PatientMessageController::class, 'show']);
    Route::put('/settings/patient-messages', [PatientMessageController::class, 'update'])->middleware('throttle:setting-writes');
});
