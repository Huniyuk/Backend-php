<?php

namespace App\Services\Contracts;

use App\Models\User;

interface TenantDashboardServiceInterface
{
    public function getDashboardSummary(User $tenant): array;

    public function perpanjangSewa(User $tenant, array $data): array;
}
