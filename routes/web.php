<?php

use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\PaymentController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn() => redirect('/login'));

// ── Visitantes ────────────────────────────────
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showAuth'])->name('login');
    Route::post('/login',    [AuthController::class, 'login'])->name('login.post');
    Route::post('/register', [AuthController::class, 'register'])->name('register.post');
});

// ── Autenticados ──────────────────────────────
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard',        [PaymentController::class, 'index'])->name('dashboard');
    Route::get('/payments/create',  [PaymentController::class, 'create'])->name('payments.create');
    Route::post('/payments',        [PaymentController::class, 'store'])->name('payments.store');
    Route::get('/payments/{payment}', [PaymentController::class, 'show'])->name('payments.show');

    // Apenas finance
    Route::patch('/payments/{payment}/status', [PaymentController::class, 'updateStatus'])
        ->name('payments.status')
        ->middleware('finance');
});
