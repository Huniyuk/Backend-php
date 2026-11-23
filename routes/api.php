<?php

use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\FasilitasController;
use App\Http\Controllers\KategoriController;
use App\Http\Controllers\KostController;
use App\Http\Controllers\Owner\LaporanKerusakanController as OwnerLaporanController;
use App\Http\Controllers\Owner\TagihanController as OwnerTagihanController;
use App\Http\Controllers\Payment\MidtransWebhookController;
use App\Http\Controllers\Penghuni\LaporanKerusakanController as PenghuniLaporanController;
use App\Http\Controllers\Penghuni\TagihanController as PenghuniTagihanController;
use App\Http\Controllers\UlasanController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| 1. AUTHENTICATION
|--------------------------------------------------------------------------
*/
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:6,1');
    Route::post('/verify-reset-otp', [AuthController::class, 'verifyResetOtp']);
    Route::post('/reset-password', [AuthController::class, 'resetPassword']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);

        Route::match(['put', 'post'], '/profile', [AuthController::class, 'updateProfile']);

        Route::post('/otp/send', [AuthController::class, 'sendSecurityOtp']);
        Route::post('/otp/verify', [AuthController::class, 'verifySecurityOtp']);

        Route::middleware('otp.verified')->group(function () {
            Route::put('/change-password', [AuthController::class, 'changePassword']);
        });
    });
});

/*
|--------------------------------------------------------------------------
| 2. ADMIN
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:sanctum', 'role:admin'])
    ->prefix('admin')
    ->group(function () {
        Route::get('/lihat_semua', [KostController::class, 'viewAll']);
        Route::get('/lihat_kost/{id}', [KostController::class, 'viewKost']);
        Route::patch('/ubah_kost', [KostController::class, 'update']);
        Route::delete('/hapus_kost/{id}', [KostController::class, 'delete']);

        Route::get('/lihat_semua_detail', [KostController::class, 'viewDetailAll']);
        Route::get('/lihat_detail_kost/{id}', [KostController::class, 'viewDetail']);

        // Manajemen pengguna
        Route::get('/users', [UserController::class, 'index']);
        Route::get('/users/{user}', [UserController::class, 'show']);
        Route::post('/users', [UserController::class, 'store']);
        Route::match(['put', 'post'], '/users/{user}', [UserController::class, 'update']);
        Route::delete('/users/{user}', [UserController::class, 'destroy']);

        Route::get('/lihat_kost/kategori', [KategoriController::class, 'viewKategoriKost']);
    });

/*
|--------------------------------------------------------------------------
| 3. OWNER KOS
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:sanctum', 'role:owner_kos'])
    ->prefix('owner')
    ->group(function () {
        Route::post('/tambah_kost', [KostController::class, 'store']);
        Route::post('/tambah_kategori', [KategoriController::class, 'store']);
        Route::post('/tambah_fasilitas', [FasilitasController::class, 'store']);

        Route::get('/lihat_semua', [KostController::class, 'viewAll']);
        Route::get('/lihat_kost/{id}', [KostController::class, 'viewKost']);
        Route::patch('/ubah_kost', [KostController::class, 'update']);
        Route::delete('/hapus_kost/{id}', [KostController::class, 'delete']);

        Route::get('/lihat_semua_detail', [KostController::class, 'viewDetailAll']);
        Route::get('/lihat_detail_kost/{id}', [KostController::class, 'viewDetail']);

        Route::get('/lihat_kost/kategori', [KategoriController::class, 'viewKategoriKost']);

        // Manajemen Laporan Kerusakan Unit Kos Milik Owner
        Route::prefix('laporan')->group(function () {
            Route::get('/', [OwnerLaporanController::class, 'index']);
            Route::get('/{id}', [OwnerLaporanController::class, 'show']);
            Route::patch('/{id}/status', [OwnerLaporanController::class, 'updateStatus']);
        });

        // Manajemen Tagihan Sewa Kamar Milik Owner
        Route::prefix('tagihan')->group(function () {
            Route::get('/', [OwnerTagihanController::class, 'index']);
            Route::post('/', [OwnerTagihanController::class, 'store']);
            Route::get('/{id}', [OwnerTagihanController::class, 'show']);
        });
    });

/*
|--------------------------------------------------------------------------
| 4. PENGHUNI KOS
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:sanctum', 'role:penghuni_kos'])
    ->prefix('penghuni')
    ->group(function () {
        // Fitur Ulasan
        Route::post('/ulasan', [UlasanController::class, 'store']);
        Route::delete('/hapus_ulasan/{id}', [UlasanController::class, 'destroy']);
        Route::patch('/ubah_ulasan/{id}', [UlasanController::class, 'update']);

        Route::get('/lihat_semua', [KostController::class, 'viewAll']);
        Route::get('/lihat_kost/{id}', [KostController::class, 'viewKost']);
        Route::get('/search/filter', [KostController::class, 'filterKost']);

        Route::get('/lihat_semua_detail', [KostController::class, 'viewDetailAll']);
        Route::get('/lihat_detail_kost/{id}', [KostController::class, 'viewDetail']);
        Route::get('/lihat_kost/kategori', [KategoriController::class, 'viewKategoriKost']);

        // Fitur Laporan Kerusakan Kamar Penghuni
        Route::prefix('laporan')->group(function () {
            Route::get('/dashboard-summary', [PenghuniLaporanController::class, 'dashboardSummary']);
            Route::get('/', [PenghuniLaporanController::class, 'index']);
            Route::post('/', [PenghuniLaporanController::class, 'store']);
            Route::get('/{id}', [PenghuniLaporanController::class, 'show']);
            Route::match(['put', 'post'], '/{id}', [PenghuniLaporanController::class, 'update']);
            Route::delete('/{id}', [PenghuniLaporanController::class, 'destroy']);
        });

        // Fitur Tagihan Sewa & Riwayat Pembayaran Penghuni
        Route::prefix('tagihan')->group(function () {
            Route::get('/aktif', [PenghuniTagihanController::class, 'tagihanAktif']);
            Route::get('/riwayat', [PenghuniTagihanController::class, 'riwayat']);
            Route::get('/{id}', [PenghuniTagihanController::class, 'show']);
            Route::post('/{id}/checkout', [PenghuniTagihanController::class, 'checkout']);
            Route::get('/{id}/status', [PenghuniTagihanController::class, 'cekStatus']);
            Route::get('/{id}/kuitansi', [PenghuniTagihanController::class, 'kuitansi']);
            Route::patch('/{id}/auto-debit', [PenghuniTagihanController::class, 'toggleAutoDebit']);
        });
    });

/*
|--------------------------------------------------------------------------
| 5. WEBHOOK PAYMENT GATEWAY (MIDTRANS)
|--------------------------------------------------------------------------
*/
Route::post('/payment/midtrans/webhook', [MidtransWebhookController::class, 'handle']);

/*
|--------------------------------------------------------------------------
| 6. PUBLIC ROUTES
|--------------------------------------------------------------------------
*/
Route::get('/lihat_semua', [KostController::class, 'viewAll']);
Route::get('/lihat_kost/{id}', [KostController::class, 'viewKost']);
Route::get('/search/filter', [KostController::class, 'filterKost']);
Route::get('/lihat_semua_detail', [KostController::class, 'viewDetailAll']);
Route::get('/lihat_detail_kost/{id}', [KostController::class, 'viewDetail']);
Route::get('/lihat_kategori_kost', [KategoriController::class, 'viewKategoriKost']);
Route::get('/lihat_semua_ulasan', [UlasanController::class, 'viewAll']);
