<?php

namespace App\Providers;

use App\Repositories\AuthRepository;
use App\Repositories\FasilitasRepository;
use App\Repositories\InformasiRepository;
use App\Repositories\Interfaces\AuthRepositoryInterface;
use App\Repositories\Interfaces\FasilitasRepositoryInterface;
use App\Repositories\Interfaces\InformasiRepositoryInterface;
use App\Repositories\Interfaces\KamarRepositoryInterface;
use App\Repositories\Interfaces\KategoriRepositoryInterface;
use App\Repositories\Interfaces\KostRepositoryInterface;
use App\Repositories\Interfaces\LaporanKerusakanRepositoryInterface;
use App\Repositories\Interfaces\NotifikasiRepositoryInterface;
use App\Repositories\Interfaces\TagihanSewaRepositoryInterface;
use App\Repositories\Interfaces\UlasanRepositoryInterface;
use App\Repositories\Interfaces\UserManagementRepositoryInterface;
use App\Repositories\KamarRepository;
use App\Repositories\KategoriRepository;
use App\Repositories\KostRepository;
use App\Repositories\LaporanKerusakanRepository;
use App\Repositories\NotifikasiRepository;
use App\Repositories\TagihanSewaRepository;
use App\Repositories\UlasanRepository;
use App\Repositories\UserManagementRepository;
use App\Services\Admin\AdminDashboardService;
use App\Services\Admin\TransactionMonitoringService;
use App\Services\Admin\UserManagementService;
use App\Services\Auth\AuthService;
use App\Services\Auth\GoogleAuthService;
use App\Services\Auth\TwoFactorAuthService;
use App\Services\ContactService;
use App\Services\Contracts\Admin\AdminDashboardServiceInterface;
use App\Services\Contracts\Admin\TransactionMonitoringServiceInterface;
use App\Services\Contracts\Admin\UserManagementServiceInterface;
use App\Services\Contracts\Auth\AuthServiceInterface;
use App\Services\Contracts\Auth\GoogleAuthServiceInterface;
use App\Services\Contracts\Auth\TwoFactorAuthServiceInterface;
use App\Services\Contracts\ContactServiceInterface;
use App\Services\Contracts\FasilitasServiceInterface;
use App\Services\Contracts\FileStorageServiceInterface;
use App\Services\Contracts\InformasiServiceInterface;
use App\Services\Contracts\KamarServiceInterface;
use App\Services\Contracts\KategoriServiceInterface;
use App\Services\Contracts\KostServiceInterface;
use App\Services\Contracts\LaporanKerusakanServiceInterface;
use App\Services\Contracts\NotifikasiServiceInterface;
use App\Services\Contracts\OwnerDashboardServiceInterface;
use App\Services\Contracts\PaymentGatewayServiceInterface;
use App\Services\Contracts\PembayaranWebhookServiceInterface;
use App\Services\Contracts\ReservasiServiceInterface;
use App\Services\Contracts\TagihanSewaServiceInterface;
use App\Services\Contracts\TenantDashboardServiceInterface;
use App\Services\Contracts\UlasanServiceInterface;
use App\Services\Contracts\WalletLedgerServiceInterface;
use App\Services\Contracts\WhatsAppNotificationServiceInterface;
use App\Services\FasilitasService;
use App\Services\FileStorageService;
use App\Services\InformasiService;
use App\Services\KamarService;
use App\Services\KategoriService;
use App\Services\KostService;
use App\Services\LaporanKerusakanService;
use App\Services\MidtransPaymentService;
use App\Services\NotifikasiService;
use App\Services\OwnerDashboardService;
use App\Services\PembayaranWebhookService;
use App\Services\ReservasiService;
use App\Services\TagihanSewaService;
use App\Services\TenantDashboardService;
use App\Services\UlasanService;
use App\Services\WalletLedgerService;
use App\Services\WhatsAppNotificationService;
use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Repository Bindings
        $this->app->bind(AuthRepositoryInterface::class, AuthRepository::class);
        $this->app->bind(UserManagementRepositoryInterface::class, UserManagementRepository::class);
        $this->app->bind(KostRepositoryInterface::class, KostRepository::class);
        $this->app->bind(KamarRepositoryInterface::class, KamarRepository::class);
        $this->app->bind(KategoriRepositoryInterface::class, KategoriRepository::class);
        $this->app->bind(FasilitasRepositoryInterface::class, FasilitasRepository::class);
        $this->app->bind(InformasiRepositoryInterface::class, InformasiRepository::class);
        $this->app->bind(UlasanRepositoryInterface::class, UlasanRepository::class);
        $this->app->bind(LaporanKerusakanRepositoryInterface::class, LaporanKerusakanRepository::class);
        $this->app->bind(TagihanSewaRepositoryInterface::class, TagihanSewaRepository::class);
        $this->app->bind(NotifikasiRepositoryInterface::class, NotifikasiRepository::class);

        // Service Bindings
        $this->app->bind(FileStorageServiceInterface::class, FileStorageService::class);
        $this->app->bind(AuthServiceInterface::class, AuthService::class);
        $this->app->bind(GoogleAuthServiceInterface::class, GoogleAuthService::class);
        $this->app->bind(TwoFactorAuthServiceInterface::class, TwoFactorAuthService::class);
        $this->app->bind(UserManagementServiceInterface::class, UserManagementService::class);
        $this->app->bind(AdminDashboardServiceInterface::class, AdminDashboardService::class);
        $this->app->bind(TransactionMonitoringServiceInterface::class, TransactionMonitoringService::class);
        $this->app->bind(KostServiceInterface::class, KostService::class);
        $this->app->bind(KamarServiceInterface::class, KamarService::class);
        $this->app->bind(ReservasiServiceInterface::class, ReservasiService::class);
        $this->app->bind(KategoriServiceInterface::class, KategoriService::class);
        $this->app->bind(FasilitasServiceInterface::class, FasilitasService::class);
        $this->app->bind(InformasiServiceInterface::class, InformasiService::class);
        $this->app->bind(UlasanServiceInterface::class, UlasanService::class);
        $this->app->bind(LaporanKerusakanServiceInterface::class, LaporanKerusakanService::class);
        $this->app->bind(PaymentGatewayServiceInterface::class, MidtransPaymentService::class);
        $this->app->bind(PembayaranWebhookServiceInterface::class, PembayaranWebhookService::class);
        $this->app->bind(TagihanSewaServiceInterface::class, TagihanSewaService::class);
        $this->app->bind(TenantDashboardServiceInterface::class, TenantDashboardService::class);
        $this->app->bind(OwnerDashboardServiceInterface::class, OwnerDashboardService::class);
        $this->app->bind(WalletLedgerServiceInterface::class, WalletLedgerService::class);
        $this->app->bind(NotifikasiServiceInterface::class, NotifikasiService::class);
        $this->app->bind(WhatsAppNotificationServiceInterface::class, WhatsAppNotificationService::class);
        $this->app->bind(ContactServiceInterface::class, ContactService::class);
    }
}
