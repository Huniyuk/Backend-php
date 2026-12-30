
<?php

use App\Http\Controllers\Api\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Api\Admin\PayoutController as AdminPayoutController;
use App\Http\Controllers\Api\Admin\TransactionMonitoringController;
use App\Http\Controllers\Api\Admin\UserController;
use App\Http\Controllers\Api\Auth\AuthController;
use App\Http\Controllers\Api\Auth\GoogleAuthController;
use App\Http\Controllers\Api\Auth\TwoFactorAuthController;
use App\Http\Controllers\Api\Billing\MidtransWebhookController;
use App\Http\Controllers\Api\Billing\TagihanController;
use App\Http\Controllers\Api\Contact\ContactController;
use App\Http\Controllers\Api\Cron\CronController;
use App\Http\Controllers\Api\Kos\FasilitasController;
use App\Http\Controllers\Api\Kos\InformasiController;
use App\Http\Controllers\Api\Kos\KamarController;
use App\Http\Controllers\Api\Kos\KategoriController;
use App\Http\Controllers\Api\Kos\KostController;
use App\Http\Controllers\Api\Notification\NotifikasiController;
use App\Http\Controllers\Api\Owner\DashboardController as OwnerDashboardController;
use App\Http\Controllers\Api\Owner\PenghuniController;
use App\Http\Controllers\Api\Owner\WalletController as OwnerWalletController;
use App\Http\Controllers\Api\Review\UlasanController;
use App\Http\Controllers\Api\Tenant\DashboardController as TenantDashboardController;
use App\Http\Controllers\Api\Ticket\LaporanKerusakanController;
use Illuminate\Support\Facades\Route;

$registerApiRoutes = static function (): void {

    /*
    |--------------------------------------------------------------------------
    | 1. AUTHENTICATION
    |--------------------------------------------------------------------------
    */

    Route::prefix('auth')->group(function () {

        Route::post('/register', [AuthController::class, 'register'])
            ->middleware('throttle:30,1');

        Route::post('/login', [AuthController::class, 'login'])
            ->middleware('throttle:30,1');

        Route::get('/google/redirect', [GoogleAuthController::class, 'redirect'])
            ->middleware('throttle:30,1');
        Route::get('/google/callback', [GoogleAuthController::class, 'callback'])
            ->middleware('throttle:30,1');
        Route::post('/google/exchange', [GoogleAuthController::class, 'exchange'])
            ->middleware('throttle:30,1');

        Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])
            ->middleware('throttle:6,1');

        Route::post('/verify-reset-otp', [AuthController::class, 'verifyResetOtp']);
        Route::post('/reset-password', [AuthController::class, 'resetPassword']);

        Route::post('/2fa/verify-login', [TwoFactorAuthController::class, 'verifyLogin'])
            ->middleware('throttle:10,1');

        Route::middleware('auth:sanctum')->group(function () {

            Route::get('/me', [AuthController::class, 'me']);
            Route::post('/logout', [AuthController::class, 'logout']);

            Route::match(['put', 'patch', 'post'], '/profile', [AuthController::class, 'updateProfile']);

            Route::post('/otp/send', [AuthController::class, 'sendSecurityOtp']);
            Route::post('/otp/verify', [AuthController::class, 'verifySecurityOtp']);

            Route::post('/2fa/setup', [TwoFactorAuthController::class, 'setup']);
            Route::post('/2fa/confirm', [TwoFactorAuthController::class, 'confirm'])
                ->middleware('throttle:10,1');
            Route::post('/2fa/disable', [TwoFactorAuthController::class, 'disable'])
                ->middleware('throttle:10,1');
            Route::post('/2fa/recovery-codes', [TwoFactorAuthController::class, 'regenerateRecoveryCodes'])
                ->middleware('throttle:5,1');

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

            // Dashboard
            Route::get('/dashboard', [AdminDashboardController::class, 'summary']);
            Route::get('/dashboard/summary', [AdminDashboardController::class, 'summary']);

            // Transaction Monitoring
            Route::prefix('transactions')->group(function () {
                Route::get('/summary', [TransactionMonitoringController::class, 'summary']);
                Route::get('/', [TransactionMonitoringController::class, 'index']);
                Route::get('/{id}', [TransactionMonitoringController::class, 'show']);
            });

            // Payouts & Platform Revenue
            Route::get('/revenue', [AdminPayoutController::class, 'revenue']);
            Route::prefix('payouts')->group(function () {
                Route::get('/', [AdminPayoutController::class, 'index']);
                Route::patch('/{id}/complete', [AdminPayoutController::class, 'complete']);
                Route::patch('/{id}/reject', [AdminPayoutController::class, 'reject']);
            });

            // Kost Management
            Route::patch('/verification-kost/{id}', [KostController::class, 'updateStatus']);

            Route::get('/view-kost/categories', [KategoriController::class, 'viewKategoriKost']);
            Route::get('/view-all', [KostController::class, 'viewAll']);
            Route::get('/view-kost/{id}', [KostController::class, 'viewKost']);
            Route::patch('/update-kost', [KostController::class, 'update']);
            Route::delete('/delete-kost/{id}', [KostController::class, 'delete']);

            Route::get('/view-all-details', [KostController::class, 'viewDetailAll']);
            Route::get('/view-kost-details/{id}', [KostController::class, 'viewDetail']);
            Route::get('/view-kost-details-full/{id}', [KostController::class, 'viewDetailKost']);

            // Room Management
            Route::get('/rooms', [KamarController::class, 'index']);
            Route::get('/kosts/{kostId}/rooms', [KamarController::class, 'indexByKost']);
            Route::post('/kosts/{kostId}/rooms', [KamarController::class, 'store']);
            Route::get('/rooms/{id}', [KamarController::class, 'show']);
            Route::match(['put', 'patch', 'post'], '/rooms/{id}', [KamarController::class, 'update']);
            Route::delete('/rooms/{id}', [KamarController::class, 'destroy']);

            // Tenant Management
            Route::get('/tenants', [PenghuniController::class, 'index']);
            Route::get('/tenants/{id}', [PenghuniController::class, 'show']);

            // Category and Facility Management
            Route::post('/add-category', [KategoriController::class, 'store']);
            Route::delete('/delete-category/{id}', [KategoriController::class, 'delete']);
            Route::post('/add-facility', [FasilitasController::class, 'store']);

            // User Management
            Route::prefix('users')->group(function () {

                Route::get('/stats', [UserController::class, 'stats']);
                Route::get('/summary', [UserController::class, 'stats']);

                Route::get('/', [UserController::class, 'index']);
                Route::post('/', [UserController::class, 'store']);

                Route::get('/{user}', [UserController::class, 'show']);
                Route::match(['put', 'post'], '/{user}', [UserController::class, 'update']);
                Route::delete('/{user}', [UserController::class, 'destroy']);

            });

            // Information Management
            Route::post('/add-information', [InformasiController::class, 'store']);
            Route::patch('/update-information/{id}', [InformasiController::class, 'update']);
            Route::delete('/delete-information/{id}', [InformasiController::class, 'delete']);
            Route::get('/view-information/{id}', [InformasiController::class, 'index']);
            Route::get('/view-information-all', [InformasiController::class, 'indexAll']);

            // Admin Notifications
            Route::prefix('notifications')->group(function () {

                Route::get('/summary', [NotifikasiController::class, 'summary']);

                Route::match(['post', 'patch'], '/mark-all-as-read', [NotifikasiController::class, 'markAllAsRead']);
                Route::match(['post', 'patch'], '/mark-all-read', [NotifikasiController::class, 'markAllAsRead']);

                Route::get('/', [NotifikasiController::class, 'index']);
                Route::get('/{id}', [NotifikasiController::class, 'show']);

                Route::patch('/{id}/mark-as-read', [NotifikasiController::class, 'markAsRead']);
                Route::delete('/{id}', [NotifikasiController::class, 'destroy']);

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

            Route::get('/kost-owner', [KostController::class, 'lihatKostOwner']);
            Route::patch('/update-kost/{id}', [KostController::class, 'update']);

            Route::get('/relasi-kost', [KostController::class, 'getOwnerKostByUserId']);
        

            // Dashboard
            Route::get('/dashboard', [OwnerDashboardController::class, 'summary']);
            Route::get('/stats', [OwnerDashboardController::class, 'stats']);

            // Wallet, Mutations & Payouts
            Route::get('/wallet', [OwnerWalletController::class, 'show']);
            Route::get('/mutations', [OwnerWalletController::class, 'mutations']);
            Route::get('/payouts', [OwnerWalletController::class, 'payouts']);
            Route::post('/payouts', [OwnerWalletController::class, 'storePayout']);

            // Reservation Management
            Route::patch('/update_status/{id}', [KostController::class, 'updateRent']);
            Route::get('/view-reservation', [KostController::class, 'viewReservarsiAll']);
            Route::get('/filter-reservation', [KostController::class, 'filterReservarsi']);

            // Kost Management
            Route::post('/add-kost', [KostController::class, 'store']);
            Route::get('/view-kost/categories', [KategoriController::class, 'viewKategoriKost']);

            Route::get('/view-all', [KostController::class, 'viewAll']);
            Route::get('/view-kost/{id}', [KostController::class, 'viewKost']);
            Route::patch('/update-kost', [KostController::class, 'update']);
            Route::delete('/delete-kost/{id}', [KostController::class, 'delete']);

            Route::get('/view-all-details', [KostController::class, 'viewDetailAll']);
            Route::get('/view-kost-details/{id}', [KostController::class, 'viewDetail']);
            Route::get('/view-kost-details-full/{id}', [KostController::class, 'viewDetailKost']);

            // Category and Facility
            Route::post('/add-category', [KategoriController::class, 'store']);
            Route::delete('/delete-category/{id}', [KategoriController::class, 'delete']);
            Route::post('/add-facility', [FasilitasController::class, 'store']);

            // Room Management
            Route::get('/rooms', [KamarController::class, 'ownerIndex']);
            Route::get('/kosts/{kostId}/rooms', [KamarController::class, 'indexByKost']);
            Route::post('/kosts/{kostId}/rooms', [KamarController::class, 'store']);
            Route::get('/rooms/{id}', [KamarController::class, 'show']);
            Route::match(['put', 'patch', 'post'], '/rooms/{id}', [KamarController::class, 'update']);
            Route::delete('/rooms/{id}', [KamarController::class, 'destroy']);

            // Tenant Management
            Route::get('/tenants', [PenghuniController::class, 'index']);
            Route::get('/tenants/{id}', [PenghuniController::class, 'show']);

            // Information Management
            Route::post('/add-information', [InformasiController::class, 'store']);
            Route::patch('/update-information/{id}', [InformasiController::class, 'update']);
            Route::delete('/delete-information/{id}', [InformasiController::class, 'delete']);
            Route::get('/view-information/{id}', [InformasiController::class, 'index']);
            Route::get('/view-information-all', [InformasiController::class, 'indexAll']);

            // Damage Reports
            Route::prefix('damage-reports')->group(function () {

                Route::get('/', [LaporanKerusakanController::class, 'index']);
                Route::get('/{id}', [LaporanKerusakanController::class, 'show']);
                Route::patch('/{id}/status', [LaporanKerusakanController::class, 'updateStatus']);

            });

            // Owner Invoices
            Route::prefix('invoices')->group(function () {

                Route::get('/', [TagihanController::class, 'index']);
                Route::post('/', [TagihanController::class, 'store']);
                Route::get('/{id}', [TagihanController::class, 'show']);
                Route::post('/{id}/send-whatsapp', [TagihanController::class, 'kirimWhatsApp']);

            });

            // Owner Transaction History and Receipt
            Route::get('/tagihan/riwayat', [TagihanController::class, 'riwayat']);
            Route::get('/tagihan/kuitansi/{id}', [TagihanController::class, 'kuitansi']);

            // Owner Notifications
            Route::prefix('notifications')->group(function () {

                Route::get('/summary', [NotifikasiController::class, 'summary']);

                Route::match(['post', 'patch'], '/mark-all-as-read', [NotifikasiController::class, 'markAllAsRead']);
                Route::match(['post', 'patch'], '/mark-all-read', [NotifikasiController::class, 'markAllAsRead']);

                Route::post('/announcements', [NotifikasiController::class, 'broadcastPengumuman']);

                Route::get('/', [NotifikasiController::class, 'index']);
                Route::get('/{id}', [NotifikasiController::class, 'show']);

                Route::patch('/{id}/mark-as-read', [NotifikasiController::class, 'markAsRead']);
                Route::delete('/{id}', [NotifikasiController::class, 'destroy']);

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

            // Dashboard, Rent & Reservations
            Route::get('/dashboard', [TenantDashboardController::class, 'summary']);
            Route::post('/rent/extend', [TenantDashboardController::class, 'perpanjangSewa']);
            Route::post('/rent/{id}', [KostController::class, 'rent']);
            Route::get('/reservations', [KostController::class, 'viewTenantReservations']);
            Route::get('/reservations/{id}', [KostController::class, 'showTenantReservation']);

            // Reviews
            Route::post('/reviews', [UlasanController::class, 'store']);
            Route::delete('/delete-reviews/{id}', [UlasanController::class, 'destroy']);
            Route::patch('/update-reviews/{id}', [UlasanController::class, 'update']);

            // Kost
            Route::get('/view-kost/categories', [KategoriController::class, 'viewKategoriKost']);
            Route::get('/view-all', [KostController::class, 'viewAll']);
            Route::get('/view-kost/{id}', [KostController::class, 'viewKost']);
            Route::get('/search/filter', [KostController::class, 'filterKost']);

            Route::get('/view-all-details', [KostController::class, 'viewDetailAll']);
            Route::get('/view-kost-details/{id}', [KostController::class, 'viewDetail']);
            Route::get('/view-kost-details-full/{id}', [KostController::class, 'viewDetailKost']);

            // Room Management
            Route::get('/rooms', [KamarController::class, 'index']);
            Route::get('/kosts/{kostId}/rooms', [KamarController::class, 'indexByKost']);
            Route::get('/rooms/{id}', [KamarController::class, 'show']);

            // Damage Reports
            Route::prefix('damage-reports')
                ->middleware('active.kost')
                ->group(function () {

                    Route::get('/dashboard-summary', [LaporanKerusakanController::class, 'dashboardSummary']);
                    Route::get('/', [LaporanKerusakanController::class, 'index']);
                    Route::post('/', [LaporanKerusakanController::class, 'store']);
                    Route::get('/{id}', [LaporanKerusakanController::class, 'show']);
                    Route::match(['put', 'post'], '/{id}', [LaporanKerusakanController::class, 'update']);
                    Route::delete('/{id}', [LaporanKerusakanController::class, 'destroy']);

                });

            // Tenant Invoices
            Route::prefix('invoices')->group(function () {

                Route::get('/active', [TagihanController::class, 'tagihanAktif']);
                Route::get('/history', [TagihanController::class, 'riwayat']);

                Route::get('/{id}/status', [TagihanController::class, 'cekStatus']);
                Route::get('/{id}/receipt', [TagihanController::class, 'kuitansi']);

                Route::post('/{id}/checkout', [TagihanController::class, 'checkout']);
                Route::patch('/{id}/auto-debit', [TagihanController::class, 'toggleAutoDebit']);

                Route::get('/{id}', [TagihanController::class, 'show']);

            });

            // Tenant Transaction History and Receipt
            Route::get('/tagihan/riwayat', [TagihanController::class, 'riwayat']);
            Route::get('/tagihan/kuitansi/{id}', [TagihanController::class, 'kuitansi']);

            // Tenant Notifications
            Route::prefix('notifications')->group(function () {

                Route::get('/summary', [NotifikasiController::class, 'summary']);
                Route::get('/settings', [NotifikasiController::class, 'getPengaturan']);
                Route::put('/settings', [NotifikasiController::class, 'updatePengaturan']);

                Route::match(['post', 'patch'], '/mark-all-as-read', [NotifikasiController::class, 'markAllAsRead']);
                Route::match(['post', 'patch'], '/mark-all-read', [NotifikasiController::class, 'markAllAsRead']);

                Route::get('/', [NotifikasiController::class, 'index']);
                Route::get('/{id}', [NotifikasiController::class, 'show']);

                Route::patch('/{id}/mark-as-read', [NotifikasiController::class, 'markAsRead']);
                Route::delete('/{id}', [NotifikasiController::class, 'destroy']);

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
    Route::get('/view-kost-details/{id}', [KostController::class, 'viewDetail']);
    Route::get('/view-kost-details-full/{id}', [KostController::class, 'viewDetailKost']);

    Route::get('/view-kost-categories', [KategoriController::class, 'viewKategoriKost']);
    Route::get('/view-all-reviews', [UlasanController::class, 'viewAll']);

    // Public Rooms
    Route::get('/rooms', [KamarController::class, 'index']);
    Route::get('/kosts/{kostId}/rooms', [KamarController::class, 'indexByKost']);
    Route::get('/rooms/{id}', [KamarController::class, 'show']);

    // Public Contact Form
    Route::post('/contact', [ContactController::class, 'store'])
        ->middleware('throttle:5,1');

    /*
    |--------------------------------------------------------------------------
    | 7. CRON (dipanggil Vercel Cron dengan header Authorization: Bearer CRON_SECRET)
    |--------------------------------------------------------------------------
    */

    Route::get('/cron/reminder-wa', [CronController::class, 'reminderWa']);
    Route::get('/cron/generate-tagihan', [CronController::class, 'generateTagihan']);

};


// Register default API routes
$registerApiRoutes();

// Register versioned API routes
Route::prefix('v1')->group($registerApiRoutes);
