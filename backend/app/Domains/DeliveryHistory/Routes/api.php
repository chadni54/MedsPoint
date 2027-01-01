<?php

use App\Domains\DeliveryHistory\Controllers\DeliveryHistoryController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'staff', 'throttle:api', 'can:deliveries.view'])->prefix('delivery-history')->group(function (): void {
    // A POST, so that a typed name is not in the address or the server's access log.
    Route::post('/search', [DeliveryHistoryController::class, 'search']);
    Route::get('/{delivery}', [DeliveryHistoryController::class, 'show'])->whereUuid('delivery');
});
