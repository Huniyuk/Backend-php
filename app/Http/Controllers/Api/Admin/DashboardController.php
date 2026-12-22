<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\RiwayatPembayaranResource;
use App\Services\Contracts\Admin\AdminDashboardServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(
        protected AdminDashboardServiceInterface $dashboardService
    ) {}

    /**
     *
     * 
     */

    public function summary(Request $request): JsonResponse
    {
        $limit = (int) $request->query('limit', 10);
        $summary = $this->dashboardService->getDashboardSummary($limit);

        $summary['transaksi_terbaru'] = RiwayatPembayaranResource::collection($summary['transaksi_terbaru']);

        return $this->successResponse(
            $summary,
            'Ringkasan dashboard admin berhasil dimuat.'
        );
    }
}
