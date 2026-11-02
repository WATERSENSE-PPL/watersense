<?php

use App\Http\Controllers\Api\SensorDataController;
use Illuminate\Support\Facades\Route;

Route::post('/sensor-data', [SensorDataController::class, 'store'])
    ->middleware(['device.token', 'throttle:sensor-data'])
    ->name('api.sensor-data.store');
