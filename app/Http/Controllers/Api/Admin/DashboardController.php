<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Services\Contracts\Admin\AdminDashboardServiceInterface;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function __construct(
        protected AdminDashboardServiceInterface $dashboardService
    ) {}

    public function summary(): JsonResponse
    {
        $data = $this->dashboardService->getSummary();

        return $this->successResponse($data, 'Ringkasan dashboard admin berhasil dimuat.');
    }
}
