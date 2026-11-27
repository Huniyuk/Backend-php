<?php

namespace App\Http\Controllers\Api\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\PerpanjangSewaRequest;
use App\Http\Resources\KostUserResource;
use App\Http\Resources\LaporanKerusakanResource;
use App\Http\Resources\TagihanSewaResource;
use App\Services\Contracts\TenantDashboardServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(
        protected TenantDashboardServiceInterface $dashboardService
    ) {}

    public function summary(Request $request): JsonResponse
    {
        $summary = $this->dashboardService->getDashboardSummary($request->user());

        $tagihanObj = $summary['tagihan_bulan_ini']['tagihan'] ?? null;
        $laporanTerbaru = $summary['tiket_layanan_aktif']['laporan_terbaru'] ?? null;

        $summary['tagihan_bulan_ini']['tagihan'] = $tagihanObj
            ? new TagihanSewaResource($tagihanObj)
            : null;

        $summary['tiket_layanan_aktif']['laporan_terbaru'] = $laporanTerbaru
            ? new LaporanKerusakanResource($laporanTerbaru)
            : null;

        return $this->successResponse(
            $summary,
            'Ringkasan dashboard penghuni berhasil dimuat.'
        );
    }

    public function perpanjangSewa(PerpanjangSewaRequest $request): JsonResponse
    {
        $result = $this->dashboardService->perpanjangSewa(
            $request->user(),
            $request->validated()
        );

        return $this->successResponse([
            'sewa'    => new KostUserResource($result['sewa']),
            'tagihan' => new TagihanSewaResource($result['tagihan']),
        ], 'Perpanjangan sewa berhasil diajukan. Silakan lanjutkan pembayaran tagihan.', 201);
    }
}
