<?php

namespace App\Http\Controllers\Api\Owner;

use App\Http\Controllers\Controller;
use App\Services\Contracts\OwnerDashboardServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(
        protected OwnerDashboardServiceInterface $dashboardService
    ) {}

    public function summary(Request $request): JsonResponse
    {
        $kostId = $request->query('kost_id');
        $summary = $this->dashboardService->getDashboardSummary(
            $request->user(),
            is_string($kostId) && $kostId !== '' ? $kostId : null
        );

        return $this->successResponse(
            $summary,
            'Ringkasan dashboard owner berhasil dimuat.'
        );
    }

    public function stats(Request $request): JsonResponse
    {
        $period = (string) $request->query('period', 'yearly');
        $tab = (string) $request->query('tab', 'pendapatan');
        $year = $request->query('year') !== null ? (int) $request->query('year') : null;
        $month = $request->query('month') !== null ? (int) $request->query('month') : null;
        $kostId = $request->query('kost_id');

        $stats = $this->dashboardService->getRevenueStats(
            $request->user(),
            $period,
            $year,
            $month,
            is_string($kostId) && $kostId !== '' ? $kostId : null,
            $tab
        );

        return $this->successResponse(
            $stats,
            'Statistik pendapatan owner berhasil dimuat.'
        );
    }
}
