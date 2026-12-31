<?php

use App\Domains\GpRequests\Controllers\GpRequestController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'staff', 'throttle:api'])->group(function (): void {
    Route::middleware('can:gp_requests.view')->group(function (): void {
        // A POST, so that a typed patient name is not in the address or the server's access log.
        Route::post('/gp-requests/search', [GpRequestController::class, 'search']);
        Route::get('/gp-requests/{gpRequest}', [GpRequestController::class, 'show'])->whereUuid('gpRequest');
        Route::get('/gp-requests/{gpRequest}/sends', [GpRequestController::class, 'sends'])->whereUuid('gpRequest');
    });

    Route::middleware('throttle:gp-request-writes')->group(function (): void {
        Route::middleware('can:gp_requests.edit')->group(function (): void {
            Route::post('/gp-requests', [GpRequestController::class, 'store']);
            Route::patch('/gp-requests/{gpRequest}', [GpRequestController::class, 'update'])->whereUuid('gpRequest');
            Route::post('/gp-requests/{gpRequest}/send', [GpRequestController::class, 'send'])->whereUuid('gpRequest');
            Route::post('/gp-requests/{gpRequest}/mark-sent', [GpRequestController::class, 'markSent'])->whereUuid('gpRequest');
            Route::post('/gp-requests/{gpRequest}/copy', [GpRequestController::class, 'copy'])->whereUuid('gpRequest');
        });

        Route::middleware('can:gp_requests.decide')->group(function (): void {
            Route::put('/gp-requests/{gpRequest}/decision', [GpRequestController::class, 'decide'])->whereUuid('gpRequest');
            Route::post('/gp-requests/{gpRequest}/patient-told', [GpRequestController::class, 'patientTold'])->whereUuid('gpRequest');
        });
    });
});
