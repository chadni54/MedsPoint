<?php

use App\Domains\DeliveryLists\Controllers\DeliveryListController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'staff', 'throttle:api'])->group(function (): void {
    Route::middleware('can:deliveries.view')->group(function (): void {
        // A POST, so that a typed name is not in the address or the server's access log.
        Route::post('/delivery-lists/search', [DeliveryListController::class, 'search']);
        Route::get('/delivery-lists/{list}', [DeliveryListController::class, 'show'])->whereUuid('list');
    });

    Route::middleware('can:deliveries.assign')->group(function (): void {
        Route::get('/delivery-lists/choices', [DeliveryListController::class, 'choices']);

        Route::middleware('throttle:delivery-list-writes')->group(function (): void {
            Route::post('/delivery-lists', [DeliveryListController::class, 'store']);
            Route::post('/delivery-lists/{list}/deliveries', [DeliveryListController::class, 'add'])->whereUuid('list');
            Route::delete('/delivery-lists/{list}/deliveries/{delivery}', [DeliveryListController::class, 'remove'])
                ->whereUuid(['list', 'delivery']);
        });
    });
});
