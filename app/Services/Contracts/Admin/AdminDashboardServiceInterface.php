<?php

namespace App\Services\Contracts\Admin;

interface AdminDashboardServiceInterface
{
    /**
     * @return array<string, mixed>
     */
    public function getDashboardSummary(int $limit = 10): array;
}
