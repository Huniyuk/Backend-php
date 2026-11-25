<?php

namespace App\Http\Controllers\Api\Kos;

use App\Http\Controllers\Controller;
use App\Http\Requests\FasilitasRequest;
use App\Http\Resources\FasilitasResource;
use App\Services\Contracts\FasilitasServiceInterface;
use Illuminate\Http\JsonResponse;

class FasilitasController extends Controller
{
    public function __construct(
        protected FasilitasServiceInterface $fasilitasService
    ) {}

    public function store(FasilitasRequest $request): JsonResponse
    {
        $fasilitas = $this->fasilitasService->tambahFasilitas($request->validated());

        return $this->successResponse(new FasilitasResource($fasilitas), 'Fasilitas berhasil ditambahkan.', 201);
    }
}
