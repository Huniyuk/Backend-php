
<?php

use App\Http\Controllers\Admin\NotifikasiController as AdminNotifikasiController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\FasilitasController;
use App\Http\Controllers\KategoriController;
use App\Http\Controllers\KostController;
use App\Http\Controllers\LaporanFasilitasController;
use App\Http\Controllers\Owner\LaporanKerusakanController as OwnerLaporanController;
use App\Http\Controllers\Owner\NotifikasiController as OwnerNotifikasiController;
use App\Http\Controllers\Owner\TagihanController as OwnerTagihanController;
use App\Http\Controllers\Payment\MidtransWebhookController;
use App\Http\Controllers\Penghuni\LaporanKerusakanController as PenghuniLaporanController;
use App\Http\Controllers\Penghuni\NotifikasiController as PenghuniNotifikasiController;
use App\Http\Controllers\Penghuni\TagihanController as PenghuniTagihanController;
use App\Http\Controllers\UlasanController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\InformasiController;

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


        Route::patch('/verification-kost/{id}', [KostController::class, 'updateStatus']);

        Route::get('/view-all', [KostController::class, 'viewAll']);
        Route::get('/view-kost/{id}', [KostController::class, 'viewKost']);
        Route::patch('/update-kost', [KostController::class, 'update']);
        Route::delete('/delete-kost/{id}', [KostController::class, 'delete']);

        Route::get('/view-all-details', [KostController::class, 'viewDetailAll']);
        Route::get('/view-kost-details/{id}', [KostController::class, 'viewDetail']);

        // User Management
        Route::get('/users', [UserController::class, 'index']);
        Route::get('/users/{user}', [UserController::class, 'show']);
        Route::post('/users', [UserController::class, 'store']);
        Route::match(['put', 'post'], '/users/{user}', [UserController::class, 'update']);
        Route::delete('/users/{user}', [UserController::class, 'destroy']);

        Route::get('/view-kost/categories', [KategoriController::class, 'viewKategoriKost']);

        // Admin Notifications
        Route::prefix('notifications')->group(function () {
            Route::get('/summary', [AdminNotifikasiController::class, 'summary']);
            Route::post('/mark-all-as-read', [AdminNotifikasiController::class, 'markAllAsRead']);
            Route::get('/', [AdminNotifikasiController::class, 'index']);
            Route::get('/{id}', [AdminNotifikasiController::class, 'show']);
            Route::patch('/{id}/mark-as-read', [AdminNotifikasiController::class, 'markAsRead']);
            Route::delete('/{id}', [AdminNotifikasiController::class, 'destroy']);
        });
    });


/*
|--------------------------------------------------------------------------
| 3. KOST OWNER
|--------------------------------------------------------------------------
*/

Route::middleware(['auth:sanctum', 'role:owner_kos'])
    ->prefix('owner')
    ->group(function () {

        Route::post('/add-kost', [KostController::class, 'store']);
        Route::post('/add-category', [KategoriController::class, 'store']);
        Route::delete('/delete-category', [KategoriController::class, 'delete']);
        Route::post('/add-facility', [FasilitasController::class, 'store']);

        Route::get('/view-all', [KostController::class, 'viewAll']);
        Route::get('/view-kost/{id}', [KostController::class, 'viewKost']);
        Route::patch('/update-kost', [KostController::class, 'update']);
        Route::delete('/delete-kost/{id}', [KostController::class, 'delete']);

        Route::get('/view-all-details', [KostController::class, 'viewDetailAll']);
        Route::get('/view-kost-details/{id}', [KostController::class, 'viewDetail']);
        Route::get('/view-kost/categories', [KategoriController::class, 'viewKategoriKost']);



        Route::get('/view-kost-details-full/{id}', [KostController::class, 'viewDetailKost']);

        Route::post('/add-information', [InformasiController::class, 'store']);
        Route::patch('/update-information/{id}', [InformasiController::class, 'update']);
        Route::delete('/delete-information/{id}', [InformasiController::class, 'delete']);
        Route::get('/view-information/{id}', [InformasiController::class, 'index']);
        Route::get('/view-information-all', [InformasiController::class, 'indexAll']);



        // Owner Damage Reports
        Route::prefix('damage-reports')->group(function () {
            Route::get('/', [OwnerLaporanController::class, 'index']);
            Route::get('/{id}', [OwnerLaporanController::class, 'show']);
            Route::patch('/{id}/status', [OwnerLaporanController::class, 'updateStatus']);
        });



        // Owner Rental Invoices
        Route::prefix('invoices')->group(function () {
            Route::get('/', [OwnerTagihanController::class, 'index']);
            Route::post('/', [OwnerTagihanController::class, 'store']);
            Route::get('/{id}', [OwnerTagihanController::class, 'show']);
            Route::post('/{id}/send-whatsapp', [OwnerTagihanController::class, 'kirimWhatsApp']);
        });

        // Owner Notifications
        Route::prefix('notifications')->group(function () {
            Route::get('/summary', [OwnerNotifikasiController::class, 'summary']);
            Route::post('/mark-all-as-read', [OwnerNotifikasiController::class, 'markAllAsRead']);
            Route::get('/', [OwnerNotifikasiController::class, 'index']);
            Route::get('/{id}', [OwnerNotifikasiController::class, 'show']);
            Route::patch('/{id}/mark-as-read', [OwnerNotifikasiController::class, 'markAsRead']);
            Route::delete('/{id}', [OwnerNotifikasiController::class, 'destroy']);
            Route::post('/announcements', [OwnerNotifikasiController::class, 'broadcastPengumuman']);
        });
    });


/*
|--------------------------------------------------------------------------
| 4. KOST TENANT
|--------------------------------------------------------------------------
*/

Route::middleware(['auth:sanctum', 'role:penghuni_kos'])
    ->prefix('tenant')
    ->group(function () {

        // Reviews
        Route::post('/reviews', [UlasanController::class, 'store']);
        Route::delete('/delete-reviews/{id}', [UlasanController::class, 'destroy']);
        Route::patch('/update-reviews/{id}', [UlasanController::class, 'update']);

        Route::get('/view-all', [KostController::class, 'viewAll']);
        Route::get('/view-kost/{id}', [KostController::class, 'viewKost']);
        Route::get('/search/filter', [KostController::class, 'filterKost']);

        Route::get('/view-all-details', [KostController::class, 'viewDetailAll']);
        Route::get('/view-kost-details/{id}', [KostController::class, 'viewDetail']);
        Route::get('/view-kost/categories', [KategoriController::class, 'viewKategoriKost']);

        Route::get('/view-kost-details-full/{id}', [KostController::class, 'viewDetailKost']);

        // Tenant Damage Reports
        Route::prefix('damage-reports')->group(function () {
            Route::get('/dashboard-summary', [PenghuniLaporanController::class, 'dashboardSummary']);
            Route::get('/', [PenghuniLaporanController::class, 'index']);
            Route::post('/', [PenghuniLaporanController::class, 'store']);
            Route::get('/{id}', [PenghuniLaporanController::class, 'show']);
            Route::match(['put', 'post'], '/{id}', [PenghuniLaporanController::class, 'update']);
            Route::delete('/{id}', [PenghuniLaporanController::class, 'destroy']);
        });

        // Tenant Rental Invoices & Payment History
        Route::prefix('invoices')->group(function () {
            Route::get('/active', [PenghuniTagihanController::class, 'tagihanAktif']);
            Route::get('/history', [PenghuniTagihanController::class, 'riwayat']);
            Route::get('/{id}', [PenghuniTagihanController::class, 'show']);
            Route::post('/{id}/checkout', [PenghuniTagihanController::class, 'checkout']);
            Route::get('/{id}/status', [PenghuniTagihanController::class, 'cekStatus']);
            Route::get('/{id}/receipt', [PenghuniTagihanController::class, 'kuitansi']);
            Route::patch('/{id}/auto-debit', [PenghuniTagihanController::class, 'toggleAutoDebit']);
        });

        // Tenant Notifications
        Route::prefix('notifications')->group(function () {
            Route::get('/summary', [PenghuniNotifikasiController::class, 'summary']);
            Route::get('/settings', [PenghuniNotifikasiController::class, 'getPengaturan']);
            Route::put('/settings', [PenghuniNotifikasiController::class, 'updatePengaturan']);
            Route::post('/mark-all-as-read', [PenghuniNotifikasiController::class, 'markAllAsRead']);
            Route::get('/', [PenghuniNotifikasiController::class, 'index']);
            Route::get('/{id}', [PenghuniNotifikasiController::class, 'show']);
            Route::patch('/{id}/mark-as-read', [PenghuniNotifikasiController::class, 'markAsRead']);
            Route::delete('/{id}', [PenghuniNotifikasiController::class, 'destroy']);
        });
    });


/*
|--------------------------------------------------------------------------
| 5. PAYMENT GATEWAY WEBHOOK (MIDTRANS)
|--------------------------------------------------------------------------
*/

Route::post('/payment/midtrans/webhook', [MidtransWebhookController::class, 'handle']);


/*
|--------------------------------------------------------------------------
| 6. PUBLIC ROUTES
|--------------------------------------------------------------------------
*/

Route::get('/view-all', [KostController::class, 'viewAll']);
Route::get('/view-kost/{id}', [KostController::class, 'viewKost']);
Route::get('/search/filter', [KostController::class, 'filterKost']);
Route::get('/view-all-details', [KostController::class, 'viewDetailAll']);
Route::get('/view-kost-details-full/{id}', [KostController::class, 'viewDetailKost']);
Route::get('/view-kost-details/{id}', [KostController::class, 'viewDetail']);
Route::get('/view-kost-categories', [KategoriController::class, 'viewKategoriKost']);
Route::get('/view-all-reviews', [UlasanController::class, 'viewAll']);
