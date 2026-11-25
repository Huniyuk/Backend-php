<?php

namespace App\Http\Controllers\Api\Billing;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tagihan\AutoDebitRequest;
use App\Http\Requests\Tagihan\CheckoutTagihanRequest;
use App\Http\Requests\Tagihan\StoreTagihanRequest;
use App\Http\Resources\RiwayatPembayaranResource;
use App\Http\Resources\TagihanSewaResource;
use App\Http\Resources\TransaksiPembayaranResource;
use App\Services\Contracts\TagihanSewaServiceInterface;
use App\Services\Contracts\WhatsAppNotificationServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TagihanController extends Controller
{
    public function __construct(
        protected TagihanSewaServiceInterface $tagihanService,
        protected WhatsAppNotificationServiceInterface $waService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->only(['status', 'search']);
        $perPage = (int) $request->query('per_page', 10);

        $paginator = $this->tagihanService->getTagihanOwner($request->user(), $filters, $perPage);

        return $this->paginatedResponse(
            $paginator,
            TagihanSewaResource::collection($paginator),
            'Daftar tagihan sewa unit kos berhasil dimuat.'
        );
    }

    public function store(StoreTagihanRequest $request): JsonResponse
    {
        $tagihan = $this->tagihanService->buatTagihan($request->user(), $request->validated());

        return $this->successResponse(
            new TagihanSewaResource($tagihan),
            'Tagihan sewa kamar baru berhasil diterbitkan.',
            201
        );
    }

    public function tagihanAktif(Request $request): JsonResponse
    {
        $tagihan = $this->tagihanService->getTagihanAktif($request->user());

        if (!$tagihan) {
            return $this->successResponse(null, 'Tidak ada tagihan sewa aktif yang perlu dibayar.');
        }

        return $this->successResponse(
            new TagihanSewaResource($tagihan),
            'Tagihan sewa aktif berhasil dimuat.'
        );
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $tagihan = $this->tagihanService->getDetailTagihan($id, $request->user());

        return $this->successResponse(new TagihanSewaResource($tagihan), 'Detail data tagihan sewa.');
    }

    public function checkout(CheckoutTagihanRequest $request, string $id): JsonResponse
    {
        $result = $this->tagihanService->checkout(
            $id,
            $request->user(),
            $request->validated('metode_pembayaran')
        );

        return $this->successResponse([
            'tagihan'   => new TagihanSewaResource($result['tagihan']),
            'transaksi' => new TransaksiPembayaranResource($result['transaksi']),
        ], 'Instruksi pembayaran berhasil dibuat.', 201);
    }

    public function cekStatus(Request $request, string $id): JsonResponse
    {
        $tagihan = $this->tagihanService->cekStatusPembayaran($id, $request->user());

        return $this->successResponse(new TagihanSewaResource($tagihan), 'Status pembayaran tagihan terkini.');
    }

    public function riwayat(Request $request): JsonResponse
    {
        $filters = $request->only(['status', 'tahun', 'search']);
        $perPage = (int) $request->query('per_page', 10);

        $result = $this->tagihanService->getRiwayat($request->user(), $filters, $perPage);
        $paginator = $result['riwayat'];

        return $this->paginatedResponse(
            $paginator,
            RiwayatPembayaranResource::collection($paginator),
            'Daftar riwayat transaksi & kuitansi berhasil dimuat.',
            ['statistik' => $result['statistik']]
        );
    }

    public function kuitansi(Request $request, string $id): JsonResponse
    {
        $tagihan = $this->tagihanService->getDetailTagihan($id, $request->user());

        return $this->successResponse([
            'kuitansi' => new RiwayatPembayaranResource($tagihan),
            'detail'   => new TagihanSewaResource($tagihan),
        ], 'Kuitansi pembayaran sewa resmi.');
    }

    public function toggleAutoDebit(AutoDebitRequest $request, string $id): JsonResponse
    {
        $tagihan = $this->tagihanService->toggleAutoDebit(
            $id,
            $request->user(),
            (bool) $request->validated('auto_debit')
        );

        return $this->successResponse(
            new TagihanSewaResource($tagihan),
            'Preferensi auto-debit sewa berhasil diperbarui.'
        );
    }

    public function kirimWhatsApp(Request $request, string $id): JsonResponse
    {
        $tagihan = $this->tagihanService->getDetailTagihan($id, $request->user());
        $this->authorize('sendWhatsApp', $tagihan);

        $result = $this->waService->sendTagihanBaruNotification($tagihan);

        if (!$result['success']) {
            return $this->errorResponse($result['message'], 422);
        }

        $count = (int) ($result['wa_terkirim_count'] ?? 1);
        $statusMsg = $count > 1
            ? "Pemberitahuan pengingat ulang (ke-{$count}) berhasil disiapkan untuk nomor WhatsApp {$result['target_phone']}."
            : "Pemberitahuan tagihan berhasil disiapkan dan dikirim ke nomor WhatsApp {$result['target_phone']}.";

        return $this->successResponse([
            'target_phone'      => $result['target_phone'],
            'deep_link'         => $result['deep_link'],
            'is_sent_via_api'   => $result['is_sent_via_api'],
            'wa_terkirim_count' => $count,
            'wa_terkirim_pada'  => $result['wa_terkirim_pada'] ?? null,
        ], $statusMsg);
    }
}
