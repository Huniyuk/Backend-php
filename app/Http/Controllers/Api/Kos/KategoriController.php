<?php

namespace App\Http\Controllers\Api\Kos;

use App\Http\Controllers\Controller;
use App\Http\Requests\FilterKategoriKostRequest;
use App\Http\Requests\KategoriRequest;
use App\Http\Resources\DetailkostResource;
use App\Http\Resources\KategoriResource;
use App\Services\Contracts\KategoriServiceInterface;
use Illuminate\Http\JsonResponse;

class KategoriController extends Controller
{
    public function __construct(
        protected KategoriServiceInterface $kategoriService
    ) {}

    public function store(KategoriRequest $request): JsonResponse
    {
        $kategori = $this->kategoriService->tambahKategori($request->validated());

        return $this->successResponse(new KategoriResource($kategori), 'Kategori berhasil ditambahkan.', 201);
    }

    public function delete(string $id): JsonResponse
    {
        $this->kategoriService->hapusKategori($id);

        return $this->successResponse(null, 'Kategori berhasil dihapus.', 200, [], false);
    }

    public function viewKategoriKost(FilterKategoriKostRequest $request): JsonResponse
    {
        $perPage = (int) $request->validated('per_page', 10);
        $kosts = $this->kategoriService->lihatKategoriKost(
            $request->validated('nama_kategori'),
            $perPage
        );

        return $this->paginatedResponse(
            $kosts,
            DetailkostResource::collection($kosts),
            'Daftar kost berdasarkan kategori berhasil dimuat.'
        );
    }
}
