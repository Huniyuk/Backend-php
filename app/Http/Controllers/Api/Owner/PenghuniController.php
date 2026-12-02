<?php

namespace App\Http\Controllers\Api\Owner;

use App\Http\Controllers\Controller;
use App\Http\Resources\PenghuniResource;
use App\Services\Contracts\Admin\UserManagementServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PenghuniController extends Controller
{
    public function __construct(
        protected UserManagementServiceInterface $userService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $perPage = (int) $request->query('per_page', 15);
        $filters = $request->only(['search']);
        $tenants = $this->userService->getTenants($request->user(), $filters, $perPage);

        return $this->paginatedResponse(
            $tenants,
            PenghuniResource::collection($tenants),
            'Daftar penghuni berhasil dimuat.'
        );
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $tenant = $this->userService->getTenantDetail($request->user(), $id);

        return $this->successResponse(
            new PenghuniResource($tenant),
            'Detail penghuni berhasil ditampilkan.'
        );
    }
}
