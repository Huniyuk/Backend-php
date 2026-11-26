<?php

namespace App\Http\Controllers\Api\Kos;

use App\Http\Controllers\Controller;
use App\Http\Requests\FilterKostRequest;
use App\Http\Requests\KostRequest;
use App\Http\Resources\DetailkostResource;
use App\Http\Resources\KostResource;
use App\Services\Contracts\KostServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Helpers\ResponseHandler;
use App\Http\Requests\RentKostRequest;
use Throwable;

class KostController extends Controller
{
    public function __construct(
        protected KostServiceInterface $kostService
    ) {}

    public function store(KostRequest $request): JsonResponse
    {
        $kost = $this->kostService->tambahKost($request->user(), $request->validated());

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

    public function update(KostRequest $request): JsonResponse
    {
        $kost = $this->kostService->ubahKost($request->user(), $request->validated());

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

    
    public function rent($id,RentKostRequest $requestKost) {

        try {

            $data_user = $requestKost->user()->id;

            $data_kost = $this->kostService->sewa_kost($id,$data_user,$requestKost->validated());


            return ResponseHandler::success(

                'kost berhasil disewa',
                $data_kost

            );


        }catch (Throwable $e) {


            return ResponseHandler::error(

                'kost gagal disewa'

            );

        }

    }
}
