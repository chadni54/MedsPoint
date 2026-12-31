<?php

use App\Shared\Responses\ApiResponse;
use Illuminate\Support\Facades\Route;

// Base API entry point. Versioned routes live under /api/v1.
Route::get('/', fn () => ApiResponse::success([
    'name' => config('app.name'),
    'version' => 'v1',
], 'MedsPoint API'));
