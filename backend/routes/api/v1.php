<?php

use App\Shared\Responses\ApiResponse;
use Illuminate\Support\Facades\Route;

// Domain route files are loaded by DomainServiceProvider.
// Keep only cross-cutting endpoints here.
Route::get('/health', fn () => ApiResponse::success([
    'status' => 'ok',
    'timestamp' => now()->toIso8601String(),
], 'API v1 is healthy'));
