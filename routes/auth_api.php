<?php

use App\Http\Controllers\auth_controller;
use App\Http\Middleware\auth_origin_guard;
use App\Http\Middleware\auth_rate_limiter;
use Illuminate\Support\Facades\Route;

// Nạp từ routes/api.php; tiền tố /api do Laravel cung cấp.
Route::prefix('auth')->middleware(auth_origin_guard::class)->group(function (): void {
    Route::post('register', [auth_controller::class, 'register'])->middleware(auth_rate_limiter::class);
    Route::post('login', [auth_controller::class, 'login'])->middleware(auth_rate_limiter::class);
    Route::get('me', [auth_controller::class, 'current_account']);
    Route::post('logout', [auth_controller::class, 'logout']);
});
