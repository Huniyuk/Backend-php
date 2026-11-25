<?php

namespace App\Services\Admin;

use App\Enums\RoleName;
use App\Models\User;
use App\Repositories\Interfaces\UserManagementRepositoryInterface;
use App\Services\Contracts\Admin\UserManagementServiceInterface;
use App\Services\Contracts\FileStorageServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UserManagementService implements UserManagementServiceInterface
{
    public function __construct(
        protected UserManagementRepositoryInterface $userRepository,
        protected FileStorageServiceInterface $fileStorage
    ) {}

    public function getUsers(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        return $this->userRepository->getAllUsers($filters, $perPage);
    }

    public function getUserDetail(string $id): User
    {
        /** @var User|null $user */
        $user = $this->userRepository->findById($id);

        if (!$user) {
            throw new ModelNotFoundException('Pengguna tidak ditemukan.');
        }

        return $user;
    }

    public function createUser(array $data, ?UploadedFile $avatar = null): User
    {
        $role = $data['role'];
        $namaKos = $data['nama_kos'] ?? null;
        unset($data['role'], $data['nama_kos']);

        if ($avatar) {
            $data['avatar'] = $this->fileStorage->store($avatar, 'avatars');
        }

        return DB::transaction(function () use ($data, $role, $namaKos) {
            /** @var User $user */
            $user = $this->userRepository->create($data);
            $user->assignRole($role);

            if ($role === RoleName::OWNER_KOS->value && $namaKos) {
                $this->userRepository->upsertOwnerKost($user, $namaKos);
            }

            return $user->fresh(['roles', 'kost']);
        });
    }

    public function updateUser(string $id, array $data, ?UploadedFile $avatar = null): User
    {
        $user = $this->getUserDetail($id);

        return DB::transaction(function () use ($user, $data, $avatar) {
            if (isset($data['role'])) {
                $user->syncRoles([$data['role']]);
                unset($data['role']);
            }

            if (empty($data['password'])) {
                unset($data['password']);
            }

            if (array_key_exists('nama_kos', $data)) {
                if ($user->hasRole(RoleName::OWNER_KOS) && !empty($data['nama_kos'])) {
                    $this->userRepository->upsertOwnerKost($user, $data['nama_kos']);
                }
                unset($data['nama_kos']);
            }

            if ($avatar) {
                $this->fileStorage->delete($user->avatar);
                $data['avatar'] = $this->fileStorage->store($avatar, 'avatars');
            }

            /** @var User $updated */
            $updated = $this->userRepository->update($user, $data);

            return $updated->fresh(['roles', 'kost']);
        });
    }

    public function deleteUser(string $id, User $currentUser): bool
    {
        $user = $this->getUserDetail($id);

        if ($currentUser->id === $user->id) {
            throw ValidationException::withMessages([
                'user' => ['Anda tidak dapat menghapus akun Anda sendiri.'],
            ]);
        }

        $this->fileStorage->delete($user->avatar);

        return $this->userRepository->delete($user);
    }
}
