<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\MonitoringTransaksiResource;
use App\Services\Contracts\Admin\TransactionMonitoringServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TransactionMonitoringController extends Controller
{
    public function __construct(
        protected TransactionMonitoringServiceInterface $monitoringService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->only([
            'status',
            'status_transaksi',
            'metode_pembayaran',
            'kost_id',
            'tanggal_mulai',
            'tanggal_selesai',
            'search',
        ]);
        $perPage = (int) $request->query('per_page', 15);

        $paginator = $this->monitoringService->getTransactions($filters, $perPage);
        $summary = $this->monitoringService->getSummary($filters);

        return $this->paginatedResponse(
            $paginator,
            MonitoringTransaksiResource::collection($paginator),
            'Daftar monitoring transaksi berhasil dimuat.',
            ['summary' => $summary]
        );
    }

    public function summary(Request $request): JsonResponse
    {
        $filters = $request->only([
            'metode_pembayaran',
            'kost_id',
            'tanggal_mulai',
            'tanggal_selesai',
            'search',
        ]);

        return $this->successResponse(
            $this->monitoringService->getSummary($filters),
            'Ringkasan monitoring transaksi berhasil dimuat.'
        );
    }

    public function show(string $id): JsonResponse
    {
        $transaksi = $this->monitoringService->getDetail($id);

        return $this->successResponse(
            new MonitoringTransaksiResource($transaksi),
            'Detail transaksi pembayaran berhasil dimuat.'
        );
    }
}
