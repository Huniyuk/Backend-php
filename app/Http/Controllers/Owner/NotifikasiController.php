<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Notifikasi\BroadcastPengumumanRequest;
use App\Http\Requests\Notifikasi\FilterNotifikasiRequest;
use App\Http\Resources\NotifikasiResource;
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

        $paginator = $result['paginator'];

        return response()->json([
            'message'            => 'Daftar notifikasi owner berhasil dimuat.',
            'unread_total'       => $result['unread_total'],
            'counts_by_category' => $result['counts_by_category'],
            'grouped'            => [
                'hari_ini'   => NotifikasiResource::collection($result['grouped']['hari_ini']),
                'kemarin'    => NotifikasiResource::collection($result['grouped']['kemarin']),
                'minggu_ini' => NotifikasiResource::collection($result['grouped']['minggu_ini']),
                'lebih_lama' => NotifikasiResource::collection($result['grouped']['lebih_lama']),
            ],
            'data'               => NotifikasiResource::collection($paginator->items()),
            'meta'               => [
                'current_page' => $paginator->currentPage(),
                'last_page'    => $paginator->lastPage(),
                'per_page'     => $paginator->perPage(),
                'total'        => $paginator->total(),
                'has_more'     => $paginator->hasMorePages(),
            ],
        ], 200);
    }

    public function summary(Request $request): JsonResponse
    {
        $summary = $this->notifikasiService->getSummary($request->user());

        return response()->json([
            'message' => 'Ringkasan notifikasi owner.',
            'data'    => [
                'unread_total'       => $summary['unread_total'],
                'counts_by_category' => $summary['counts_by_category'],
                'latest_unread'      => NotifikasiResource::collection($summary['latest_unread']),
            ],
        ], 200);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $notifikasi = $this->notifikasiService->getDetail($id, $request->user());

        return response()->json([
            'message' => 'Detail notifikasi owner.',
            'data'    => new NotifikasiResource($notifikasi),
        ], 200);
    }

    public function markAsRead(Request $request, string $id): JsonResponse
    {
        $this->notifikasiService->markAsRead($id, $request->user());

        return response()->json([
            'message' => 'Notifikasi berhasil ditandai sudah dibaca.',
        ], 200);
    }

    public function markAllAsRead(Request $request): JsonResponse
    {
        $count = $this->notifikasiService->markAllAsRead($request->user());

        return response()->json([
            'message'      => 'Semua notifikasi berhasil ditandai sudah dibaca.',
            'total_dibaca' => $count,
        ], 200);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $this->notifikasiService->delete($id, $request->user());

        return response()->json([
            'message' => 'Notifikasi berhasil dihapus.',
        ], 200);
    }

    public function broadcastPengumuman(BroadcastPengumumanRequest $request): JsonResponse
    {
        $result = $this->notifikasiService->broadcastPengumuman(
            $request->user(),
            $request->validated()
        );

        return response()->json([
            'message'         => $result['message'],
            'recipient_count' => $result['recipient_count'],
        ], 200);
    }
}
