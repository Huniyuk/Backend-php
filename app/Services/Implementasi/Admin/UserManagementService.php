<?php

namespace App\Services\Implementasi\Admin;

use App\Enums\RoleName;
use App\Models\User;
use App\Repositories\Contracts\Admin\UserManagementRepositoryInterface;
use App\Services\Contracts\Admin\UserManagementServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class UserManagementService implements UserManagementServiceInterface
{
    public function __construct(
        protected UserManagementRepositoryInterface $userRepository
    ) {}

    public function getUsers(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $perPage = min(max($perPage, 1), 100);

        return $this->userRepository->getAllUsers($filters, $perPage);
    }

    public function getUserDetail(string $id): User
    {
        $user = $this->userRepository->findById($id);

        if (! $user) {
            throw new ModelNotFoundException("Pengguna tidak ditemukan.");
        }

        return $user;
    }

    public function createUser(array $data, ?UploadedFile $avatar = null): User
    {
        $role = $data['role'];
        unset($data['role']);

        $namaKos = $data['nama_kos'] ?? null;
        unset($data['nama_kos']);

        if ($avatar) {
            $data['avatar'] = $avatar->store('avatars', 'public');
        }

        $user = $this->userRepository->createUser($data);
        $user->assignRole($role);

        if ($role === RoleName::OWNER_KOS->value && $namaKos) {
            $user->kost()->create([
                'nama_kost' => $namaKos,
            ]);
        }

        return $user->fresh(['roles', 'kost']);
    }

    public function updateUser(string $id, array $data, ?UploadedFile $avatar = null): User
    {
        $user = $this->getUserDetail($id);

        if (isset($data['role'])) {
            $user->syncRoles([$data['role']]);
            unset($data['role']);
        }

        if (empty($data['password'])) {
            unset($data['password']);
        }

        if (array_key_exists('nama_kos', $data)) {
            if ($user->hasRole(RoleName::OWNER_KOS)) {
                if ($user->kost) {
                    $user->kost->update(['nama_kost' => $data['nama_kos']]);
                } else {
                    $user->kost()->create(['nama_kost' => $data['nama_kos']]);
                }
            }
            unset($data['nama_kos']);
        }

        if ($avatar) {
            if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
                Storage::disk('public')->delete($user->avatar);
            }
            $data['avatar'] = $avatar->store('avatars', 'public');
        }

        return $this->userRepository->updateUser($user, $data);
    }

    public function deleteUser(string $id, User $currentUser): bool
    {
        $user = $this->getUserDetail($id);

        if ($currentUser->id === $user->id) {
            throw ValidationException::withMessages([
                'user' => ['Anda tidak dapat menghapus akun Anda sendiri.'],
            ]);
        }

        if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
            Storage::disk('public')->delete($user->avatar);
        }

        return $this->userRepository->deleteUser($user);
    }
}
