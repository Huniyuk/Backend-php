<?php

namespace App\Http\Controllers\Penghuni;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tagihan\AutoDebitRequest;
use App\Http\Requests\Tagihan\CheckoutTagihanRequest;
use App\Http\Resources\RiwayatPembayaranResource;
use App\Http\Resources\TagihanSewaResource;
use App\Http\Resources\TransaksiPembayaranResource;
use App\Services\Contracts\TagihanSewaServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TagihanController extends Controller
{
    public function __construct(
        protected TagihanSewaServiceInterface $tagihanService
    ) {}

    public function tagihanAktif(Request $request): JsonResponse
    {
        $tagihan = $this->tagihanService->getTagihanAktif($request->user());

        if (!$tagihan) {
            return response()->json([
                'message' => 'Tidak ada tagihan sewa aktif yang perlu dibayar.',
                'data'    => null,
            ], 200);
        }

        return response()->json([
            'message' => 'Tagihan sewa aktif berhasil dimuat.',
            'data'    => new TagihanSewaResource($tagihan),
        ], 200);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $tagihan = $this->tagihanService->getDetailTagihan($id, $request->user());

        return response()->json([
            'message' => 'Detail data tagihan sewa.',
            'data'    => new TagihanSewaResource($tagihan),
        ], 200);
    }

    public function checkout(CheckoutTagihanRequest $request, string $id): JsonResponse
    {
        $result = $this->tagihanService->checkout(
            $id,
            $request->user(),
            $request->validated('metode_pembayaran')
        );

        return response()->json([
            'message'   => 'Instruksi pembayaran berhasil dibuat.',
            'tagihan'   => new TagihanSewaResource($result['tagihan']),
            'transaksi' => new TransaksiPembayaranResource($result['transaksi']),
        ], 201);
    }

    public function cekStatus(Request $request, string $id): JsonResponse
    {
        $tagihan = $this->tagihanService->cekStatusPembayaran($id, $request->user());

        return response()->json([
            'message' => 'Status pembayaran tagihan terkini.',
            'data'    => new TagihanSewaResource($tagihan),
        ], 200);
    }

    public function riwayat(Request $request): JsonResponse
    {
        $filters = $request->only(['status', 'tahun', 'search']);
        $perPage = (int) $request->query('per_page', 10);

        $result = $this->tagihanService->getRiwayat($request->user(), $filters, $perPage);
        $paginator = $result['riwayat'];

        return response()->json([
            'message'   => 'Daftar riwayat transaksi & kuitansi berhasil dimuat.',
            'statistik' => $result['statistik'],
            'data'      => RiwayatPembayaranResource::collection($paginator),
            'meta'      => [
                'current_page' => $paginator->currentPage(),
                'last_page'    => $paginator->lastPage(),
                'per_page'     => $paginator->perPage(),
                'total'        => $paginator->total(),
            ],
        ], 200);
    }

    public function kuitansi(Request $request, string $id): JsonResponse
    {
        $tagihan = $this->tagihanService->getDetailTagihan($id, $request->user());

        return response()->json([
            'message'  => 'Kuitansi pembayaran sewa resmi.',
            'kuitansi' => new RiwayatPembayaranResource($tagihan),
            'detail'   => new TagihanSewaResource($tagihan),
        ], 200);
    }

    public function toggleAutoDebit(AutoDebitRequest $request, string $id): JsonResponse
    {
        $tagihan = $this->tagihanService->toggleAutoDebit(
            $id,
            $request->user(),
            (bool) $request->validated('auto_debit')
        );

        return response()->json([
            'message' => 'Preferensi auto-debit sewa berhasil diperbarui.',
            'data'    => new TagihanSewaResource($tagihan),
        ], 200);
    }
}
