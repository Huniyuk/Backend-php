<?php

namespace App\Http\Controllers\Api\Kos;

use App\Http\Controllers\Controller;
use App\Http\Requests\InformasiRequest;
use App\Http\Resources\InformasiResource;
use App\Models\Informasi;
use App\Services\Contracts\InformasiServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InformasiController extends Controller
{
    public function __construct(
        protected InformasiServiceInterface $informasiService
    ) {}

    public function store(InformasiRequest $request): JsonResponse
    {
        $this->authorize('create', Informasi::class);
        $informasi = $this->informasiService->tambahInformasi($request->validated());

        return $this->successResponse(new InformasiResource($informasi), 'Berhasil menambahkan informasi.', 201);
    }

    public function update(string $id, InformasiRequest $request): JsonResponse
    {
        $existing = $this->informasiService->lihatInformasi($id);
        $this->authorize('update', $existing);

        $informasi = $this->informasiService->editInformasi($id, $request->validated());

        return $this->successResponse(new InformasiResource($informasi), 'Data informasi berhasil diubah.');
    }

    public function delete(string $id): JsonResponse
    {
        $existing = $this->informasiService->lihatInformasi($id);
        $this->authorize('delete', $existing);

        $this->informasiService->hapusInformasi($id);

        return $this->successResponse(null, 'Data informasi berhasil dihapus.', 200, [], false);
    }

    public function index(string $id): JsonResponse
    {
        $informasi = $this->informasiService->lihatInformasi($id);

        return $this->successResponse(new InformasiResource($informasi), 'Data informasi berhasil ditampilkan.');
    }

    public function indexAll(Request $request): JsonResponse
    {
        $perPage = (int) $request->query('per_page', 10);
        $paginator = $this->informasiService->lihatSemua($perPage);

        return $this->paginatedResponse(
            $paginator,
            InformasiResource::collection($paginator),
            'Berhasil menampilkan data informasi.'
        );
    }
}
