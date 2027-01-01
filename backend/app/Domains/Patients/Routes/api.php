<?php

use App\Domains\Patients\Controllers\GpSurgeryController;
use App\Domains\Patients\Controllers\PatientAddressController;
use App\Domains\Patients\Controllers\PatientController;
use App\Domains\Patients\Controllers\PatientImportController;
use App\Domains\Patients\Controllers\PatientLinkController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'staff', 'throttle:api'])->group(function (): void {
    Route::middleware('can:patients.view')->group(function (): void {
        // A POST, so that a typed NHS number is not in the address or the server's access log.
        Route::post('/patients/search', [PatientController::class, 'search']);
        Route::get('/patients/{patient}', [PatientController::class, 'show'])->whereUuid('patient');
        Route::get('/patients/{patient}/changes', [PatientController::class, 'changes'])->whereUuid('patient');
        Route::get('/gp-surgeries', [GpSurgeryController::class, 'index']);
    });

    Route::post('/patients/export', [PatientController::class, 'export'])
        ->middleware(['can:patients.export', 'throttle:patient-exports']);

    Route::middleware(['can:patients.import', 'throttle:patient-imports'])->group(function (): void {
        Route::get('/patients/import/template', [PatientImportController::class, 'template']);
        Route::post('/patients/import/check', [PatientImportController::class, 'check']);
        Route::post('/patients/import', [PatientImportController::class, 'store']);
    });

    Route::middleware('throttle:patient-writes')->group(function (): void {
        Route::middleware('can:patients.edit')->group(function (): void {
            Route::post('/patients', [PatientController::class, 'store']);
            Route::patch('/patients/{patient}', [PatientController::class, 'update'])->whereUuid('patient');
            Route::post('/patients/{patient}/addresses', [PatientAddressController::class, 'store'])->whereUuid('patient');
            Route::patch('/patients/{patient}/addresses/{address}', [PatientAddressController::class, 'update'])
                ->whereUuid(['patient', 'address']);
            Route::delete('/patients/{patient}/addresses/{address}', [PatientAddressController::class, 'destroy'])
                ->whereUuid(['patient', 'address']);
        });

        Route::middleware('can:patients.change_status')->group(function (): void {
            Route::post('/patients/{patient}/deactivate', [PatientController::class, 'deactivate'])->whereUuid('patient');
            Route::post('/patients/{patient}/activate', [PatientController::class, 'activate'])->whereUuid('patient');
        });

        Route::middleware('can:patients.link')->group(function (): void {
            Route::post('/patients/{patient}/link', [PatientLinkController::class, 'store'])->whereUuid('patient');
            Route::delete('/patients/{patient}/link', [PatientLinkController::class, 'destroy'])->whereUuid('patient');
            Route::post('/patients/{patient}/not-duplicate', [PatientLinkController::class, 'notDuplicate'])->whereUuid('patient');
        });
    });

    Route::middleware(['can:settings.manage', 'throttle:setting-writes'])->group(function (): void {
        Route::post('/gp-surgeries', [GpSurgeryController::class, 'store']);
        Route::patch('/gp-surgeries/{surgery}', [GpSurgeryController::class, 'update'])->whereUuid('surgery');
        Route::post('/gp-surgeries/{surgery}/gps', [GpSurgeryController::class, 'storeGp'])->whereUuid('surgery');
        Route::patch('/gps/{gp}', [GpSurgeryController::class, 'updateGp'])->whereUuid('gp');
    });
});
