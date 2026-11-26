<?php

namespace App\Http\Controllers\Api\Notification;

use App\Http\Controllers\Controller;
use App\Http\Requests\Notifikasi\BroadcastPengumumanRequest;
use App\Http\Requests\Notifikasi\FilterNotifikasiRequest;
use App\Http\Requests\Notifikasi\UpdatePengaturanNotifikasiRequest;
use App\Http\Resources\NotifikasiResource;
use App\Http\Resources\PengaturanNotifikasiResource;
use App\Services\Contracts\NotifikasiServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotifikasiController extends Controller
{
    public function __construct(
        protected NotifikasiServiceInterface $notifikasiService
    ) {}

    public function index(FilterNotifikasiRequest $request): JsonResponse
    {
        $result = $this->notifikasiService->getDaftarNotifikasi(
            $request->user(),
            $request->validated()
        );

        return $this->paginatedResponse(
            $result['paginator'],
            NotifikasiResource::collection($result['paginator']->items()),
            'Daftar notifikasi berhasil dimuat.',
            [
                'unread_total'       => $result['unread_total'],
                'counts_by_category' => $result['counts_by_category'],
                'grouped'            => [
                    'hari_ini'   => NotifikasiResource::collection($result['grouped']['hari_ini']),
                    'kemarin'    => NotifikasiResource::collection($result['grouped']['kemarin']),
                    'minggu_ini' => NotifikasiResource::collection($result['grouped']['minggu_ini']),
                    'lebih_lama' => NotifikasiResource::collection($result['grouped']['lebih_lama']),
                ],
            ]
        );
    }

    public function summary(Request $request): JsonResponse
    {
        $summary = $this->notifikasiService->getSummary($request->user());

        return $this->successResponse([
            'unread_total'       => $summary['unread_total'],
            'counts_by_category' => $summary['counts_by_category'],
            'latest_unread'      => NotifikasiResource::collection($summary['latest_unread']),
        ], 'Ringkasan notifikasi berhasil dimuat.');
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $notifikasi = $this->notifikasiService->getDetail($id, $request->user());

        return $this->successResponse(new NotifikasiResource($notifikasi), 'Detail notifikasi.');
    }

    public function markAsRead(Request $request, string $id): JsonResponse
    {
        $this->notifikasiService->markAsRead($id, $request->user());

        return $this->successResponse(null, 'Notifikasi berhasil ditandai sudah dibaca.', 200, [], false);
    }

    public function markAllAsRead(Request $request): JsonResponse
    {
        $kategori = $request->input('kategori');
        $count = $this->notifikasiService->markAllAsRead($request->user(), $kategori);

        return $this->successResponse(
            ['total_dibaca' => $count, 'unread_total' => 0],
            'Semua notifikasi berhasil ditandai sudah dibaca.',
            200,
            ['total_dibaca' => $count, 'unread_total' => 0]
        );
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $this->notifikasiService->delete($id, $request->user());

        return $this->successResponse(null, 'Notifikasi berhasil dihapus.', 200, [], false);
    }

    public function getPengaturan(Request $request): JsonResponse
    {
        $pengaturan = $this->notifikasiService->getPengaturan($request->user());

        return $this->successResponse(
            new PengaturanNotifikasiResource($pengaturan),
            'Pengaturan notifikasi berhasil dimuat.'
        );
    }

    public function updatePengaturan(UpdatePengaturanNotifikasiRequest $request): JsonResponse
    {
        $pengaturan = $this->notifikasiService->updatePengaturan(
            $request->user(),
            $request->validated()
        );

        return $this->successResponse(
            new PengaturanNotifikasiResource($pengaturan),
            'Pengaturan notifikasi berhasil diperbarui.'
        );
    }

    public function broadcastPengumuman(BroadcastPengumumanRequest $request): JsonResponse
    {
        $result = $this->notifikasiService->broadcastPengumuman(
            $request->user(),
            $request->validated()
        );

        return $this->successResponse(
            ['recipient_count' => $result['recipient_count']],
            $result['message'],
            200,
            ['recipient_count' => $result['recipient_count']]
        );
    }
}
