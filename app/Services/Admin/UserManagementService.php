<?php

namespace App\Services\Admin;

use App\Enums\RoleName;
use App\Models\OwnerWallet;
use App\Models\PayoutRequest;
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

    public function getTenants(User $actor, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $ownerId = $actor->hasRole(RoleName::ADMIN->value) ? null : $actor->id;

        return $this->userRepository->getTenants($ownerId, $filters, $perPage);
    }

    public function getTenantDetail(User $actor, string $id): User
    {
        $ownerId = $actor->hasRole(RoleName::ADMIN->value) ? null : $actor->id;
        $tenant = $this->userRepository->findTenantDetail($id, $ownerId);

        if (!$tenant) {
            throw new ModelNotFoundException('Data penghuni tidak ditemukan.');
        }

        return $tenant;
    }

    public function getUserCounters(): array
    {
        return $this->userRepository->getUserCounters();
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
            $data['avatar'] = $this->fileStorage->storeAvatar($avatar);
        }

        return DB::transaction(function () use ($data, $role, $namaKos) {
            /** @var User $user */
            $user = $this->userRepository->create($data);
            $user->assignRole($role);

            if ($role === RoleName::OWNER_KOS->value && $namaKos) {
                $this->userRepository->upsertOwnerKost($user, $namaKos);
            }

            return $user->load(['roles', 'kost']);
        });
    }

    public function updateUser(string $id, array $data, ?UploadedFile $avatar = null): User
    {
        $user = $this->getUserDetail($id);

        $role = $data['role'] ?? null;
        $namaKos = $data['nama_kos'] ?? null;
        unset($data['role'], $data['nama_kos']);

        if ($avatar) {
            if ($user->avatar) {
                $this->fileStorage->delete($user->avatar);
            }
            $data['avatar'] = $this->fileStorage->storeAvatar($avatar);
        }

        return DB::transaction(function () use ($user, $data, $role, $namaKos) {
            if (!empty($data)) {
                $user->update($data);
            }

            if ($role) {
                $user->syncRoles([$role]);
            }

            if ($namaKos && ($role === RoleName::OWNER_KOS->value || $user->hasRole(RoleName::OWNER_KOS->value))) {
                $this->userRepository->upsertOwnerKost($user, $namaKos);
            }

            return $user->fresh(['roles', 'kost']);
        });
    }

    public function deleteUser(string $id, User $currentUser): bool
    {
        $user = $this->getUserDetail($id);

        if ($user->id === $currentUser->id) {
            throw ValidationException::withMessages([
                'user' => ['Anda tidak dapat menghapus akun Anda sendiri.'],
            ]);
        }

        $hasBusinessData = $user->kosts()->exists()
            || $user->tagihanSewas()->exists()
            || $user->laporanKerusakans()->exists()
            || $user->kostUsers()->exists()
            || OwnerWallet::query()->where('owner_id', $user->id)->exists()
            || PayoutRequest::query()->where('owner_id', $user->id)->exists();

        if ($hasBusinessData) {
            throw ValidationException::withMessages([
                'user' => ['Akun memiliki data properti atau transaksi sehingga tidak dapat dihapus.'],
            ]);
        }

        if ($user->avatar) {
            $this->fileStorage->delete($user->avatar);
        }

        return $this->userRepository->delete($id);
    }

    public function approveOwner(string $id, User $admin, bool $verifyKost = true): User
    {
        $user = $this->getUserDetail($id);

        return DB::transaction(function () use ($user, $admin, $verifyKost) {
            $this->userRepository->update($user, [
                'account_status'   => 'active',
                'rejection_reason' => null,
                'approved_at'      => now(),
                'approved_by'      => $admin->id,
            ]);

            if ($verifyKost && $user->kost && $user->kost->status_verifikasi === 'pending') {
                $user->kost->update([
                    'status_verifikasi' => 'terverifikasi',
                ]);
            }

            return $user->fresh(['roles', 'kost.kategori']);
        });
    }

    public function rejectOwner(string $id, User $admin, ?string $reason = null): User
    {
        $user = $this->getUserDetail($id);

        return DB::transaction(function () use ($user, $reason) {
            $this->userRepository->update($user, [
                'account_status'   => 'rejected',
                'rejection_reason' => $reason !== null && trim($reason) !== ''
                    ? trim($reason)
                    : 'Pendaftaran ditolak oleh admin.',
                'approved_at'      => null,
                'approved_by'      => null,
            ]);

            $user->tokens()->delete();

            return $user->fresh(['roles', 'kost.kategori']);
        });
    }
}
