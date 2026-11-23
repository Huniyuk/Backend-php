<?php

use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\KategoriController;
use App\Http\Controllers\KostController;
use App\Http\Controllers\Owner\LaporanKerusakanController as OwnerLaporanController;
use App\Http\Controllers\Penghuni\LaporanKerusakanController as PenghuniLaporanController;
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
    Route::get("/lihat_semua", [KostController::class, 'viewAll']);
    Route::get('/lihat_kost/{id}', [KostController::class, 'viewKost']);
    Route::patch('/ubah_kost',[KostController::class, 'update']);
    Route::delete('/hapus_kost/{id}',[KostController::class, 'delete']);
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
    Route::post('/tambah_kategori', [KategoriController::class, 'store']);
    Route::get("/lihat_semua", [KostController::class, 'viewAll']);
    Route::get('/lihat_kost/{id}', [KostController::class, 'viewKost']);
    Route::patch('/ubah_kost',[KostController::class, 'update']);
    Route::delete('/hapus_kost/{id}',[KostController::class, 'delete']);

    // Manajemen Laporan Kerusakan Unit Kos Milik Owner
    Route::prefix('laporan')->group(function () {
        Route::get('/', [OwnerLaporanController::class, 'index']);
        Route::get('/{id}', [OwnerLaporanController::class, 'show']);
        Route::patch('/{id}/status', [OwnerLaporanController::class, 'updateStatus']);
    });
});

/*
|--------------------------------------------------------------------------
| 4. ROUTE KHUSUS PENGHUNI KOS (role:penghuni_kos)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:sanctum', 'role:penghuni_kos'])->prefix('penghuni')->group(function () {
    Route::get("/lihat_semua", [KostController::class, 'viewAll']);
    Route::get('/lihat_kost/{id}', [KostController::class, 'viewKost']);

    // Fitur Laporan Kerusakan Kamar Penghuni
    Route::prefix('laporan')->group(function () {
        Route::get('/dashboard-summary', [PenghuniLaporanController::class, 'dashboardSummary']);
        Route::get('/', [PenghuniLaporanController::class, 'index']);
        Route::post('/', [PenghuniLaporanController::class, 'store']);
        Route::get('/{id}', [PenghuniLaporanController::class, 'show']);
        Route::match(['put', 'post'], '/{id}', [PenghuniLaporanController::class, 'update']);
        Route::delete('/{id}', [PenghuniLaporanController::class, 'destroy']);
    });
});
