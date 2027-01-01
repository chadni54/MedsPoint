<?php

use App\Domains\Reminders\Controllers\ReminderController;
use App\Domains\Reminders\Controllers\ReminderSettingsController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'staff', 'throttle:api'])->group(function (): void {
    Route::middleware('can:reminders.view')->group(function (): void {
        // A POST, so that a typed name or NHS number is not in the address or the server's access log.
        Route::post('/reminders/search', [ReminderController::class, 'search']);
        Route::get('/reminders/{reminder}', [ReminderController::class, 'show'])->whereUuid('reminder');
    });

    Route::middleware('can:reminders.edit')->group(function (): void {
        Route::get('/reminders/form/{patient}', [ReminderController::class, 'form'])->whereUuid('patient');
        // Saves nothing. The forms ask it while staff type.
        Route::post('/reminders/preview', [ReminderController::class, 'preview']);

        Route::middleware('throttle:reminder-writes')->group(function (): void {
            Route::post('/reminders', [ReminderController::class, 'store']);
            Route::patch('/reminders/{reminder}', [ReminderController::class, 'update'])->whereUuid('reminder');
            Route::post('/reminders/{reminder}/close', [ReminderController::class, 'close'])->whereUuid('reminder');
            Route::post('/reminders/{reminder}/send-again', [ReminderController::class, 'sendAgain'])->whereUuid('reminder');
            Route::post('/reminders/{reminder}/reply', [ReminderController::class, 'reply'])->whereUuid('reminder');
        });
    });

    Route::middleware('can:reminders.settings')->group(function (): void {
        Route::get('/reminder-settings', [ReminderSettingsController::class, 'show']);
        Route::put('/reminder-settings', [ReminderSettingsController::class, 'update'])->middleware('throttle:reminder-writes');
    });
});
