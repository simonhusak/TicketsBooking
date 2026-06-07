<?php

use App\Http\Controllers\Api\EventController;
use App\Http\Controllers\Api\PaymentCallbackController;
use App\Http\Controllers\Api\ReservationController;
use Illuminate\Support\Facades\Route;

Route::get('/events', [EventController::class, 'index']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/events/{event}/reserve', [ReservationController::class, 'store']);
});

Route::post('/payments/callback', PaymentCallbackController::class);
