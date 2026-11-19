<?php

use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\KostController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| 1. AUTHENTICATION (SEMUA ROUTE AUTH SATU TEMPAT)
|--------------------------------------------------------------------------
*/
Route::prefix('auth')->group(function () {
    // Publik (Belum Login)
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:6,1');
    Route::post('/verify-reset-otp', [AuthController::class, 'verifyResetOtp']);
    Route::post('/reset-password', [AuthController::class, 'resetPassword']);

    // Butuh Token (Sudah Login)
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);

        // Edit Profil (Bisa langsung tanpa perlu OTP)
        Route::match(['put', 'post'], '/profile', [AuthController::class, 'updateProfile']);

        // OTP Verifikasi Khusus Ubah Password
        Route::post('/otp/send', [AuthController::class, 'sendSecurityOtp']);
        Route::post('/otp/verify', [AuthController::class, 'verifySecurityOtp']);

        // Ubah Password (Wajib Lolos Verifikasi OTP)
        Route::middleware('otp.verified')->group(function () {
            Route::put('/change-password', [AuthController::class, 'changePassword']);
        });
    });
});

/*
|--------------------------------------------------------------------------
| 2. ROUTE KHUSUS ADMIN (role:admin)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:sanctum', 'role:admin'])->prefix('admin')->group(function () {
    // Manajemen Pengguna
    Route::get('/users', [UserController::class, 'index']);
    Route::get('/users/{user}', [UserController::class, 'show']);
    Route::post('/users', [UserController::class, 'store']);
    Route::match(['put', 'post'], '/users/{user}', [UserController::class, 'update']);
    Route::delete('/users/{user}', [UserController::class, 'destroy']);
});

/*
|--------------------------------------------------------------------------
| 3. ROUTE KHUSUS OWNER KOS (role:owner_kos)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:sanctum', 'role:owner_kos'])->prefix('owner')->group(function () {
    Route::post('/tambah_kost', [KostController::class, 'store']);
});

/*
|--------------------------------------------------------------------------
| 4. ROUTE KHUSUS PENGHUNI KOS (role:penghuni_kos)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:sanctum', 'role:penghuni_kos'])->prefix('penghuni')->group(function () {
    // Fitur penghuni kos (booking, riwayat sewa, dsb)
});
