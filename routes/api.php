<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PaymentRequestController;
use Illuminate\Support\Facades\Route;

// Rotas públicas
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login',    [AuthController::class, 'login']);
});

// Rotas protegidas
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me',      [AuthController::class, 'me']);

    Route::get('/payment-requests',                          [PaymentRequestController::class, 'index']);
    Route::post('/payment-requests',                         [PaymentRequestController::class, 'store']);
    Route::get('/payment-requests/{paymentRequest}',         [PaymentRequestController::class, 'show']);
    Route::patch('/payment-requests/{paymentRequest}/status',[PaymentRequestController::class, 'updateStatus']);
});
