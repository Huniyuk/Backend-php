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
}
