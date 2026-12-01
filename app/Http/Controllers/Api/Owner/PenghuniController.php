<?php

namespace App\Http\Controllers\Api\Owner;

use App\Http\Controllers\Controller;
use App\Http\Resources\PenghuniResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PenghuniController extends Controller
{
    /**
     * Daftar semua penghuni (tenant).
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = (int) $request->query('per_page', 15);
        // Menggunakan Spatie role "tenant" (atau nama yang dipakai di enum)
        $tenants = User::role('tenant')->paginate($perPage);
        return $this->paginatedResponse(
            $tenants,
            PenghuniResource::collection($tenants),
            'Daftar penghuni berhasil dimuat.'
        );
    }

    /**
     * Detail satu penghuni.
     */
    public function show(string $id): JsonResponse
    {
        $tenant = User::role('tenant')->findOrFail($id);
        return $this->successResponse(
            new PenghuniResource($tenant),
            'Detail penghuni berhasil ditampilkan.'
        );
    }
}
