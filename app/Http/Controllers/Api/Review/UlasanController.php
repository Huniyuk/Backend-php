<?php

namespace App\Http\Controllers\Api\Review;

use App\Http\Controllers\Controller;
use App\Http\Requests\UlasanRequest;
use App\Http\Resources\UlasanResource;
use App\Services\Contracts\UlasanServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UlasanController extends Controller
{
    public function __construct(
        protected UlasanServiceInterface $ulasanService
    ) {}

    public function store(UlasanRequest $request): JsonResponse
    {
        $ulasan = $this->ulasanService->tambahUlasan($request->user(), $request->validated());

        return $this->successResponse(new UlasanResource($ulasan), 'Ulasan berhasil dikirim.', 201);
    }

    public function viewAll(Request $request): JsonResponse
    {
        $perPage = (int) $request->query('per_page', 10);
        $paginator = $this->ulasanService->lihatSemuaUlasan($perPage);

        return $this->paginatedResponse(
            $paginator,
            UlasanResource::collection($paginator),
            'Daftar ulasan berhasil dimuat.'
        );
    }

    public function update(string $id, UlasanRequest $request): JsonResponse
    {
        $ulasan = $this->ulasanService->updateUlasan($request->user(), $id, $request->validated());

        return $this->successResponse(new UlasanResource($ulasan), 'Berhasil mengubah ulasan.');
    }

    public function destroy(string $id, Request $request): JsonResponse
    {
        $this->ulasanService->hapusUlasan($request->user(), $id);

        return $this->successResponse(null, 'Ulasan Anda berhasil dihapus.', 200, [], false);
    }
}
