<?php

namespace App\Services\Contracts;

use App\Models\User;

interface OwnerDashboardServiceInterface
{
    public function getDashboardSummary(User $owner, ?string $kostId = null): array;
}
