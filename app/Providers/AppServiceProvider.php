<?php

namespace App\Providers;

use App\Models\Informasi;
use App\Models\Kost;
use App\Models\LaporanKerusakan;
use App\Models\Notifikasi;
use App\Models\TagihanSewa;
use App\Models\Ulasan;
use App\Policies\InformasiPolicy;
use App\Policies\KostPolicy;
use App\Policies\LaporanKerusakanPolicy;
use App\Policies\NotifikasiPolicy;
use App\Policies\TagihanSewaPolicy;
use App\Policies\UlasanPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Bind repository interfaces to concrete implementations
        $this->app->bind(\App\Repositories\Contracts\KostRepositoryInterface::class, \App\Repositories\Implementasi\KostRepository::class);    }

    public function boot(): void
    {
        Gate::policy(Kost::class, KostPolicy::class);
        Gate::policy(Informasi::class, InformasiPolicy::class);
        Gate::policy(Ulasan::class, UlasanPolicy::class);
        Gate::policy(LaporanKerusakan::class, LaporanKerusakanPolicy::class);
        Gate::policy(TagihanSewa::class, TagihanSewaPolicy::class);
        Gate::policy(Notifikasi::class, NotifikasiPolicy::class);
    }
}
