<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Http\Resources\Auth\UserResource;
use App\Services\Contracts\Admin\UserManagementServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function __construct(
        protected UserManagementServiceInterface $userService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->only(['search', 'role']);
        $perPage = (int) $request->query('per_page', 10);

        $users = $this->userService->getUsers($filters, $perPage);

        return $this->paginatedResponse(
            $users,
            UserResource::collection($users),
            'Daftar pengguna berhasil dimuat.'
        );
    }

    public function show(string $id): JsonResponse
    {
        $user = $this->userService->getUserDetail($id);

        return $this->successResponse(new UserResource($user), 'Detail data pengguna.');
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $user = $this->userService->createUser(
            $request->validated(),
            $request->file('avatar')
        );

        return $this->successResponse(new UserResource($user), 'Pengguna baru berhasil ditambahkan.', 201);
    }

    public function update(UpdateUserRequest $request, string $id): JsonResponse
    {
        $user = $this->userService->updateUser(
            $id,
            $request->validated(),
            $request->file('avatar')
        );

        return $this->successResponse(new UserResource($user), 'Data pengguna berhasil diperbarui.');
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $this->userService->deleteUser($id, $request->user());

        return $this->successResponse(null, 'Pengguna berhasil dihapus.', 200, [], false);
    }
}
