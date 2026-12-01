<?php

namespace App\Http\Controllers\Api\Kos;

use App\Http\Controllers\Controller;
use App\Http\Requests\FilterKostRequest;
use App\Http\Requests\KostRequest;
use App\Http\Requests\RentKostRequest;
use App\Http\Requests\UpdateStatus;
use App\Http\Requests\VerifikasiRequest;
use App\Http\Resources\DetailkostResource;
use App\Http\Resources\KostResource;
use App\Http\Resources\KostUserResource;
use App\Http\Resources\ReservarsiResource;
use App\Services\Contracts\KostServiceInterface;
use App\Services\Contracts\ReservasiServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Helpers\ResponseHandler;
use App\Http\Resources\OwnerKostResource;

class KostController extends Controller
{
    public function __construct(
        protected KostServiceInterface $kostService,
        protected ReservasiServiceInterface $reservasiService
    ) {}

    public function store(KostRequest $request): JsonResponse
    {
        $kost = $this->kostService->tambahKost(
            $request->user(),
            $request->validated(),
            $this->extractUploadedMedia($request)
        );

        return $this->successResponse(new KostResource($kost), 'Kost berhasil ditambahkan.', 201);
    }

    public function viewAll(Request $request): JsonResponse
    {
        $perPage = (int) $request->query('per_page', 15);
        $kosts = $this->kostService->lihatSemua($perPage);

        return $this->paginatedResponse(
            $kosts,
            KostResource::collection($kosts),
            'Semua data kost berhasil dimuat.'
        );
    }

    public function viewKost(string $id): JsonResponse
    {
        $kost = $this->kostService->lihatKost($id);

        return $this->successResponse(new KostResource($kost), 'Data kost berhasil ditampilkan.');
    }

    public function viewDetailAll(Request $request): JsonResponse
    {
        $perPage = (int) $request->query('per_page', 15);
        $kosts = $this->kostService->lihatSemua($perPage);

        return $this->paginatedResponse(
            $kosts,
            DetailkostResource::collection($kosts),
            'Semua detail kost berhasil dimuat.'
        );
    }

    public function viewDetail(string $id): JsonResponse
    {
        $kost = $this->kostService->lihatKost($id);

        return $this->successResponse(new DetailkostResource($kost), 'Detail kost berhasil ditampilkan.');
    }

    public function viewDetailKost(string $id): JsonResponse
    {
        return $this->viewDetail($id);
    }

    public function update(KostRequest $request, string $id): JsonResponse
    {
        $data = array_merge($request->validated(), [
        'kost_id' => $id,
    ]);
        $kost = $this->kostService->ubahKost(
            $request->user(),
            $data,
            $this->extractUploadedMedia($request)
        );

        return $this->successResponse(new KostResource($kost), 'Berhasil mengubah kost.');
    }

    public function delete(Request $request, string $id): JsonResponse
    {
        $this->kostService->hapusKost($request->user(), $id);

        return $this->successResponse(null, 'Data kost berhasil dihapus.', 200, [], false);
    }

    public function filterKost(FilterKostRequest $request): JsonResponse
    {
        $perPage = (int) $request->validated('per_page', 10);
        $kosts = $this->kostService->filterKost(
            $request->only(['harga_min', 'harga_max', 'alamat', 'nama_kategori']),
            $perPage
        );

        return $this->paginatedResponse(
            $kosts,
            KostResource::collection($kosts),
            'Data kost berhasil difilter.'
        );
    }

    public function updateStatus(string $id, VerifikasiRequest $request): JsonResponse
    {
        $kost = $this->kostService->ubahKost($request->user(), [
            'kost_id'           => $id,
            'status_verifikasi' => $request->validated('status'),
            'catatan_admin'     => $request->input('catatan_admin'),
        ]);

        return $this->successResponse(new KostResource($kost), 'Status verifikasi kost berhasil diperbarui.');
    }

    public function rent(string $id, RentKostRequest $request): JsonResponse
    {
          $sewa = $this->kostService->rent(
        $request->user(),
        $id,
        $request->validated()
    );

    return $this->successResponse(
        new KostUserResource($sewa),
        'Pengajuan sewa kost berhasil dikirim.',
        201
    );
    }

    public function updateRent(string $id, UpdateStatus $request): JsonResponse
    {
        $sewa = $this->reservasiService->ubahStatusReservasi($request->user(), $id, $request->validated());

        return $this->successResponse(new KostUserResource($sewa), 'Status sewa kost berhasil diubah.');
    }

    public function viewReservarsiAll(Request $request): JsonResponse
    {
        $filters = $request->only(['status', 'status_pembayaran', 'kost_id']);
        $perPage = (int) $request->query('per_page', 15);
        $reservasi = $this->reservasiService->lihatReservasiOwner($request->user(), $filters, $perPage);

        return $this->paginatedResponse(
            $reservasi,
            ReservarsiResource::collection($reservasi),
            'Daftar reservasi kost berhasil dimuat.'
        );
    }

    public function filterReservarsi(Request $request): JsonResponse
    {
        $filters = $request->only(['status', 'status_pembayaran', 'kost_id']);
        $perPage = (int) $request->query('per_page', 15);
        $reservasi = $this->reservasiService->lihatReservasiOwner($request->user(), $filters, $perPage);

        return $this->paginatedResponse(
            $reservasi,
            ReservarsiResource::collection($reservasi),
            'Daftar reservasi kost berhasil difilter.'
        );
    }

    protected function extractUploadedMedia(Request $request): array
    {
        $media = $request->file('media', []);

        return is_array($media) ? array_values(array_filter($media)) : ($media ? [$media] : []);
    }

    public function lihatKostOwner(Request $request)
{
    $kost = $this->kostService->lihatKostOwner(
        $request->user()
    );

    return ResponseHandler::success(
        'data kost dari owner',
        OwnerKostResource::collection($kost)
        

    );
}

public function getOwnerKostByUserId(Request $request): JsonResponse
{
    $kost = $this->kostService->getOwnerKostByUserId(
        $request->user()
    );

    return ResponseHandler::success(
        'Data relasi owner dan kost berhasil dimuat.',
        OwnerKostResource::collection($kost)
    );
}
}
