<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\LaporanKerusakan\UpdateStatusLaporanRequest;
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

        $paginator = $this->laporanService->getLaporanOwner($request->user(), $filters, $perPage);

        return response()->json([
            'message' => 'Daftar laporan kerusakan unit kost berhasil dimuat.',
            'data'    => LaporanKerusakanResource::collection($paginator),
            'meta'    => [
                'current_page' => $paginator->currentPage(),
                'last_page'    => $paginator->lastPage(),
                'per_page'     => $paginator->perPage(),
                'total'        => $paginator->total(),
            ],
        ], 200);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $laporan = $this->laporanService->getDetailLaporan($id, $request->user());

        return response()->json([
            'message' => 'Detail data laporan kerusakan.',
            'data'    => new LaporanKerusakanResource($laporan),
        ], 200);
    }

    public function updateStatus(UpdateStatusLaporanRequest $request, string $id): JsonResponse
    {
        $laporan = $this->laporanService->updateStatusPenanganan(
            $id,
            $request->user(),
            $request->validated()
        );

        return response()->json([
            'message' => 'Status penanganan laporan kerusakan berhasil diperbarui.',
            'data'    => new LaporanKerusakanResource($laporan),
        ], 200);
    }
}
