<?php

namespace App\Http\Controllers\Penghuni;

use App\Http\Controllers\Controller;
use App\Http\Requests\LaporanKerusakan\StoreLaporanKerusakanRequest;
use App\Http\Requests\LaporanKerusakan\UpdateLaporanKerusakanRequest;
use App\Http\Resources\LaporanKerusakanResource;
use App\Services\Contracts\LaporanKerusakanServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LaporanKerusakanController extends Controller
{
    public function __construct(
        protected LaporanKerusakanServiceInterface $laporanService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->only(['status', 'search', 'kategori']);
        $perPage = (int) $request->query('per_page', 10);

        $result = $this->laporanService->getLaporanPenghuni($request->user(), $filters, $perPage);
        $paginator = $result['laporan'];

        return response()->json([
            'message'  => 'Daftar laporan kerusakan berhasil dimuat.',
            'counters' => $result['counters'],
            'data'     => LaporanKerusakanResource::collection($paginator),
            'meta'     => [
                'current_page' => $paginator->currentPage(),
                'last_page'    => $paginator->lastPage(),
                'per_page'     => $paginator->perPage(),
                'total'        => $paginator->total(),
            ],
        ], 200);
    }

    public function dashboardSummary(Request $request): JsonResponse
    {
        $result = $this->laporanService->getDashboardSummaryPenghuni($request->user());

        return response()->json([
            'message'  => 'Ringkasan laporan kerusakan dashboard berhasil dimuat.',
            'counters' => $result['counters'],
            'data'     => LaporanKerusakanResource::collection($result['recent_laporan']),
        ], 200);
    }

    public function store(StoreLaporanKerusakanRequest $request): JsonResponse
    {
        $files = $request->file('bukti_files', []);
        $isDraft = (bool) $request->boolean('is_draft', false);

        $laporan = $this->laporanService->buatLaporan(
            $request->user(),
            $request->validated(),
            is_array($files) ? $files : [$files],
            $isDraft
        );

        $message = $isDraft
            ? 'Draft laporan kerusakan berhasil disimpan.'
            : 'Laporan kerusakan berhasil dikirim.';

        return response()->json([
            'message' => $message,
            'data'    => new LaporanKerusakanResource($laporan),
        ], 201);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $laporan = $this->laporanService->getDetailLaporan($id, $request->user());

        return response()->json([
            'message' => 'Detail data laporan kerusakan.',
            'data'    => new LaporanKerusakanResource($laporan),
        ], 200);
    }

    public function update(UpdateLaporanKerusakanRequest $request, string $id): JsonResponse
    {
        $files = $request->file('bukti_files', []);

        $laporan = $this->laporanService->updateLaporan(
            $id,
            $request->user(),
            $request->validated(),
            is_array($files) ? $files : [$files]
        );

        return response()->json([
            'message' => 'Laporan kerusakan berhasil diperbarui.',
            'data'    => new LaporanKerusakanResource($laporan),
        ], 200);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $this->laporanService->deleteDraft($id, $request->user());

        return response()->json([
            'message' => 'Draft laporan kerusakan berhasil dihapus.',
        ], 200);
    }
}
