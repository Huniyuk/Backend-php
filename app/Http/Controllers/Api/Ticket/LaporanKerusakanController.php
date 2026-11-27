<?php

namespace App\Http\Controllers\Api\Ticket;

use App\Enums\RoleName;
use App\Http\Controllers\Controller;
use App\Http\Requests\LaporanKerusakan\StoreLaporanKerusakanRequest;
use App\Http\Requests\LaporanKerusakan\UpdateLaporanKerusakanRequest;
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
        $user = $request->user();

        if ($user->hasRole(RoleName::OWNER_KOS->value)) {
            $paginator = $this->laporanService->getLaporanOwner($user, $filters, $perPage);

            return $this->paginatedResponse(
                $paginator,
                LaporanKerusakanResource::collection($paginator),
                'Daftar laporan kerusakan unit kost berhasil dimuat.'
            );
        }

        $result = $this->laporanService->getLaporanPenghuni($user, $filters, $perPage);
        $paginator = $result['laporan'];

        return $this->paginatedResponse(
            $paginator,
            LaporanKerusakanResource::collection($paginator),
            'Daftar laporan kerusakan berhasil dimuat.',
            [
                'counters'   => $result['counters'],
                'kost_aktif' => $result['kost_aktif'],
            ]
        );
    }

    public function dashboardSummary(Request $request): JsonResponse
    {
        $result = $this->laporanService->getDashboardSummaryPenghuni($request->user());

        return $this->successResponse(
            LaporanKerusakanResource::collection($result['recent_laporan']),
            'Ringkasan laporan kerusakan dashboard berhasil dimuat.',
            200,
            [
                'counters'   => $result['counters'],
                'kost_aktif' => $result['kost_aktif'],
            ]
        );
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

        return $this->successResponse(new LaporanKerusakanResource($laporan), $message, 201);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $laporan = $this->laporanService->getDetailLaporan($id, $request->user());

        return $this->successResponse(
            new LaporanKerusakanResource($laporan),
            'Detail data laporan kerusakan.'
        );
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

        return $this->successResponse(
            new LaporanKerusakanResource($laporan),
            'Laporan kerusakan berhasil diperbarui.'
        );
    }

    public function updateStatus(UpdateStatusLaporanRequest $request, string $id): JsonResponse
    {
        $laporan = $this->laporanService->updateStatusPenanganan(
            $id,
            $request->user(),
            $request->validated()
        );

        return $this->successResponse(
            new LaporanKerusakanResource($laporan),
            'Status penanganan laporan kerusakan berhasil diperbarui.'
        );
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $this->laporanService->deleteDraft($id, $request->user());

        return $this->successResponse(null, 'Draft laporan kerusakan berhasil dihapus.', 200, [], false);
    }
}
