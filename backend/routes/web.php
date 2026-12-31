<?php

use App\Shared\Responses\ApiResponse;
use Illuminate\Support\Facades\Route;

// The backend is API-first. The Vue app lives in /frontend and consumes /api/v1.
Route::get('/', fn () => ApiResponse::success([
    'api' => url('/api/v1'),
    'health' => url('/up'),
], 'MedsPoint API backend'));
