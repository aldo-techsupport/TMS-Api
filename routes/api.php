<?php

use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\PredictionController;
use App\Http\Controllers\Api\ReadingController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/readings', [ReadingController::class, 'index']);
    Route::get('/readings/latest', [ReadingController::class, 'latest']);
    Route::get('/readings/{deviceId}', [ReadingController::class, 'byDevice']);

    Route::get('/predictions/latest', [PredictionController::class, 'latest']);
    Route::get('/predictions/{deviceId}', [PredictionController::class, 'byDevice']);

    Route::get('/health/latest', [HealthController::class, 'latest']);
    Route::get('/health/{deviceId}', [HealthController::class, 'byDevice']);
});
