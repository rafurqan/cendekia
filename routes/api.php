<?php

use App\Http\Controllers\Api\V1\Auth\LoginController;
use App\Http\Controllers\Api\V1\Auth\LogoutController;
use App\Http\Controllers\Api\V1\Auth\MeController;
use App\Http\Controllers\Api\V1\Auth\RefreshTokenController;
use Illuminate\Support\Facades\Route;

Route::middleware('reset.auth-guards')->prefix('v1')->group(function () {
    Route::prefix('auth')->group(function () {
        Route::post('login', LoginController::class)
            ->middleware('throttle:api-login');

        Route::post('refresh', RefreshTokenController::class)
            ->middleware('throttle:api-refresh');

        Route::middleware(['auth:sanctum', 'active.api-user'])->group(function () {
            Route::get('me', MeController::class);
            Route::post('logout', LogoutController::class);
        });
    });
});
