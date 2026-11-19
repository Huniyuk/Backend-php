<?php

namespace App\Http\Controllers\Admin;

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

        return response()->json([
            'message' => 'Daftar pengguna berhasil dimuat.',
            'data'    => UserResource::collection($users),
            'meta'    => [
                'current_page' => $users->currentPage(),
                'last_page'    => $users->lastPage(),
                'per_page'     => $users->perPage(),
                'total'        => $users->total(),
            ],
        ], 200);
    }

    public function show(string $id): JsonResponse
    {
        $user = $this->userService->getUserDetail($id);

        return response()->json([
            'message' => 'Detail data pengguna.',
            'data'    => new UserResource($user),
        ], 200);
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $user = $this->userService->createUser(
            $request->validated(),
            $request->file('avatar')
        );

        return response()->json([
            'message' => 'Pengguna baru berhasil ditambahkan.',
            'data'    => new UserResource($user),
        ], 201);
    }

    public function update(UpdateUserRequest $request, string $id): JsonResponse
    {
        $user = $this->userService->updateUser(
            $id,
            $request->validated(),
            $request->file('avatar')
        );

        return response()->json([
            'message' => 'Data pengguna berhasil diperbarui.',
            'data'    => new UserResource($user),
        ], 200);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $this->userService->deleteUser($id, $request->user());

        return response()->json([
            'message' => 'Pengguna berhasil dihapus.',
        ], 200);
    }
}
