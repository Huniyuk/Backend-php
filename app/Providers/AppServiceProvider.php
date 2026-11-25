<?php

namespace App\Providers;

use App\Repositories\Contracts\Admin\UserManagementRepositoryInterface;
use App\Repositories\Contracts\Auth\AuthRepositoryInterface;
use App\Repositories\Contracts\KostRepositoryInterface;
use App\Repositories\Contracts\LaporanKerusakanRepositoryInterface;
use App\Repositories\Contracts\NotifikasiRepositoryInterface;
use App\Repositories\Contracts\TagihanSewaRepositoryInterface;
use App\Repositories\Implementasi\Admin\UserManagementRepository;
use App\Repositories\Implementasi\Auth\AuthRepository;
use App\Repositories\Implementasi\KostRepository;
use App\Repositories\Implementasi\LaporanKerusakanRepository;
use App\Repositories\Implementasi\NotifikasiRepository;
use App\Repositories\Implementasi\TagihanSewaRepository;
use App\Services\Contracts\Admin\UserManagementServiceInterface;
use App\Services\Contracts\Auth\AuthServiceInterface;
use App\Services\Contracts\LaporanKerusakanServiceInterface;
use App\Services\Contracts\NotifikasiServiceInterface;
use App\Services\Contracts\PaymentGatewayServiceInterface;
use App\Services\Contracts\TagihanSewaServiceInterface;
use App\Services\Contracts\WhatsAppNotificationServiceInterface;
use App\Services\Implementasi\Auth\AuthService;
use App\Services\Implementasi\LaporanKerusakanService;
use App\Services\Implementasi\MidtransPaymentService;
use App\Services\Implementasi\NotifikasiService;
use App\Services\Implementasi\TagihanSewaService;
use App\Services\Implementasi\WhatsAppNotificationService;
use Illuminate\Support\ServiceProvider;
use App\Services\Contracts\KostServicesInterface;
use App\Services\Implementasi\Admin\UserManagementService;
use App\Repositories\Contracts\KategoriRepositoryInterface;
use App\Repositories\Implementasi\KategoriRepository;
use App\Services\Contracts\KategoriServiceInterface;
use App\Services\Implementasi\KategoriService;
use App\Services\Implementasi\KostServices;
use App\Repositories\Contracts\FasilitasRepositoryInterface;
use App\Repositories\Implementasi\FasilitasRepository;
use App\Services\Contracts\FasilitasServiceInterface;
use App\Services\Implementasi\FasilitasService;
use App\Repositories\Contracts\UlasanRepositoryInterface;
use App\Repositories\Implementasi\UlasanRepository;
use App\Services\Contracts\UlasanServiceInterface;
use App\Services\Implementasi\UlasanService;
use App\Repositories\Contracts\InformasiRepositoryInterface;
use App\Repositories\Implementasi\InformasiRepository;

use App\Services\Contracts\InformasiServiceInterface;
use App\Services\Implementasi\InformasiService;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {

        $this->app->bind(
            InformasiRepositoryInterface::class,
            InformasiRepository::class

        );

        $this->app->bind(

            InformasiServiceInterface::class,
            InformasiService::class

        );

        $this->app->bind(
            KostRepositoryInterface::class,
            KostRepository::class,
        );
        $this->app->bind(
            KostServicesInterface::class,
            KostServices::class,
        );
        $this->app->bind(
            KategoriRepositoryInterface::class,
            KategoriRepository::class,
        );
        $this->app->bind(
            KategoriServiceInterface::class,
            KategoriService::class,
        );

        $this->app->bind(
            FasilitasRepositoryInterface::class,
            FasilitasRepository::class
        );

        $this->app->bind(

            FasilitasServiceInterface::class,
            FasilitasService::class

        );

        
        $this->app->bind(

            UlasanRepositoryInterface::class,
            UlasanRepository::class

        );

        $this->app->bind(

            UlasanServiceInterface::class,
            UlasanService::class

        );


        //
        $this->app->bind(AuthRepositoryInterface::class, AuthRepository::class);
        $this->app->bind(AuthServiceInterface::class, AuthService::class);
        $this->app->bind(UserManagementRepositoryInterface::class, UserManagementRepository::class);
        $this->app->bind(UserManagementServiceInterface::class, UserManagementService::class);
        $this->app->bind(LaporanKerusakanRepositoryInterface::class, LaporanKerusakanRepository::class);
        $this->app->bind(LaporanKerusakanServiceInterface::class, LaporanKerusakanService::class);
        $this->app->bind(PaymentGatewayServiceInterface::class, MidtransPaymentService::class);
        $this->app->bind(TagihanSewaRepositoryInterface::class, TagihanSewaRepository::class);
        $this->app->bind(TagihanSewaServiceInterface::class, TagihanSewaService::class);
        $this->app->bind(NotifikasiRepositoryInterface::class, NotifikasiRepository::class);
        $this->app->bind(NotifikasiServiceInterface::class, NotifikasiService::class);
        $this->app->bind(WhatsAppNotificationServiceInterface::class, WhatsAppNotificationService::class);
    }

    public function boot(): void
    {
        //
    }
}
