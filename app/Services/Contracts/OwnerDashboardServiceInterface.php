<?php

namespace App\Services\Contracts;

use App\Models\User;

interface OwnerDashboardServiceInterface
{
    public function getDashboardSummary(User $owner, ?string $kostId = null): array;

    public function getRevenueStats(
        User $owner,
        string $period = 'yearly',
        ?int $year = null,
        ?int $month = null,
        ?string $kostId = null,
        string $tab = 'pendapatan'
    ): array;
}
