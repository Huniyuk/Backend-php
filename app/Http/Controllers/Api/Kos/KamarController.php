<?php

namespace App\Http\Controllers\Api\Kos;

use App\Http\Controllers\Controller;
use App\Http\Requests\Kamar\FilterKamarRequest;
use App\Http\Requests\Kamar\StoreKamarRequest;
use App\Http\Requests\Kamar\UpdateKamarRequest;
use App\Http\Resources\DetailKamarResource;
use App\Http\Resources\KamarResource;
use App\Services\Contracts\KamarServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class KamarController extends Controller
{
    public function __construct(
        protected KamarServiceInterface $kamarService
    ) {}

    public function index(FilterKamarRequest $request): JsonResponse
    {
        $filters = $request->only([
            'kost_id',
            'tipe_kamar',
            'lantai',
            'status_kamar',
            'harga_min',
            'harga_max',
            'kapasitas_min',
            'fasilitas',
            'search',
            'ada_tiket',
        ]);
        $perPage = (int) ($request->validated('per_page') ?? 15);
        $kamars = $this->kamarService->lihatSemua($filters, $perPage);

        return $this->paginatedResponse(
            $kamars,
            KamarResource::collection($kamars),
            'Daftar kamar berhasil dimuat.'
        );
    }

    public function indexByKost(FilterKamarRequest $request, string $kostId): JsonResponse
    {
        $filters = $request->only([
            'tipe_kamar',
            'lantai',
            'status_kamar',
            'harga_min',
            'harga_max',
            'kapasitas_min',
            'fasilitas',
            'search',
            'ada_tiket',
        ]);
        $perPage = (int) ($request->validated('per_page') ?? 15);
        $ownerActor = $this->isOwnerRoute($request) ? $request->user() : null;
        $kamars = $this->kamarService->lihatByKost($kostId, $filters, $perPage, $ownerActor);

        return $this->paginatedResponse(
            $kamars,
            KamarResource::collection($kamars),
            'Daftar kamar kost berhasil dimuat.'
        );
    }

    public function ownerIndex(FilterKamarRequest $request): JsonResponse
    {
        $filters = $request->only([
            'kost_id',
            'tipe_kamar',
            'lantai',
            'status_kamar',
            'harga_min',
            'harga_max',
            'kapasitas_min',
            'fasilitas',
            'search',
            'ada_tiket',
        ]);
        $perPage = (int) ($request->validated('per_page') ?? 15);
        $kamars = $this->kamarService->lihatByOwner($request->user(), $filters, $perPage);
        $summary = $this->kamarService->ringkasanByOwner($request->user(), $filters);

        return $this->paginatedResponse(
            $kamars,
            KamarResource::collection($kamars),
            'Daftar kamar milik owner berhasil dimuat.',
            ['summary' => $summary]
        );
    }

    public function store(StoreKamarRequest $request, string $kostId): JsonResponse
    {
        $kamar = $this->kamarService->tambahKamar(
            $request->user(),
            $kostId,
            $request->validated(),
            $this->extractUploadedFiles($request)
        );

        return $this->successResponse(
            new DetailKamarResource($kamar),
            'Kamar berhasil ditambahkan.',
            201
        );
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $ownerActor = $this->isOwnerRoute($request) ? $request->user() : null;
        $kamar = $this->kamarService->lihatDetail($id, $ownerActor);

        return $this->successResponse(
            new DetailKamarResource($kamar),
            'Detail kamar berhasil ditampilkan.'
        );
    }

    public function update(UpdateKamarRequest $request, string $id): JsonResponse
    {
        $kamar = $this->kamarService->ubahKamar(
            $request->user(),
            $id,
            $request->validated(),
            $this->extractUploadedFiles($request)
        );

        return $this->successResponse(
            new DetailKamarResource($kamar),
            'Data kamar berhasil diperbarui.'
        );
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $this->kamarService->hapusKamar($request->user(), $id);

        return $this->successResponse(null, 'Data kamar berhasil dihapus.', 200, [], false);
    }

    protected function isOwnerRoute(Request $request): bool
    {
        return $request->is('api/owner/*') || $request->is('api/v1/owner/*');
    }

    protected function extractUploadedFiles(Request $request): array
    {
        $media = $request->file('media', []);
        $fotoKamar = $request->file('foto_kamar', []);

        $merged = array_merge(
            is_array($media) ? $media : [$media],
            is_array($fotoKamar) ? $fotoKamar : [$fotoKamar]
        );

        return array_values(array_filter($merged));
    }
}
