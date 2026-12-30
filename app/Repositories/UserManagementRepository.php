<?php

namespace App\Repositories;

use App\Enums\RoleName;
use App\Models\User;
use App\Repositories\Interfaces\UserManagementRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;

class UserManagementRepository extends BaseRepository implements UserManagementRepositoryInterface
{
    public function __construct(User $model)
    {
        parent::__construct($model);
    }

    public function getAllUsers(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $perPage = min(max($perPage, 1), 100);
        $query = $this->model->newQuery()->with(['roles', 'kost.kategori'])->latest();

        // 1. Pencarian umum (Nama, Email, No. HP)
        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function ($q) use ($search) {
                $q->whereLike('name', "%{$search}%")
                    ->orWhereLike('email', "%{$search}%")
                    ->orWhereLike('phone_number', "%{$search}%");
            });
        }

        // 2. Pencarian spesifik field jika disediakan
        if (!empty($filters['nama']) || !empty($filters['name'])) {
            $nama = trim($filters['nama'] ?? $filters['name']);
            $query->whereLike('name', "%{$nama}%");
        }

        if (!empty($filters['email'])) {
            $email = trim($filters['email']);
            $query->whereLike('email', "%{$email}%");
        }

        if (!empty($filters['no_hp']) || !empty($filters['phone_number']) || !empty($filters['phone'])) {
            $phone = trim($filters['no_hp'] ?? $filters['phone_number'] ?? $filters['phone']);
            $query->whereLike('phone_number', "%{$phone}%");
        }

        // 3. Filter per Peran / Role
        $role = $filters['role'] ?? $filters['peran'] ?? null;
        if (!empty($role) && !in_array($role, ['semua', 'all'], true)) {
            $mappedRole = match ($role) {
                'penyewa', 'penghuni' => RoleName::PENGHUNI_KOS->value,
                'owner', 'pemilik'    => RoleName::OWNER_KOS->value,
                default               => $role,
            };

            $query->whereHas('roles', fn ($q) => $q->where('name', $mappedRole));
        }

        // 4. Filter status persetujuan akun
        if (!empty($filters['account_status']) && !in_array($filters['account_status'], ['semua', 'all'], true)) {
            $query->where('account_status', trim((string) $filters['account_status']));
        }

        return $query->paginate($perPage);
    }

    public function getTenants(?string $ownerId = null, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $perPage = min(max($perPage, 1), 100);
        $query = $this->buildTenantQuery($ownerId)->latest();

        if (!empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(function ($q) use ($search) {
                $q->whereLike('name', "%{$search}%")
                    ->orWhereLike('email', "%{$search}%")
                    ->orWhereLike('phone_number', "%{$search}%");
            });
        }

        return $query->paginate($perPage);
    }

    public function findTenantDetail(string $id, ?string $ownerId = null): ?User
    {
        return $this->buildTenantQuery($ownerId)
            ->where('id', $id)
            ->first();
    }

    protected function buildTenantQuery(?string $ownerId): \Illuminate\Database\Eloquent\Builder
    {
        $query = $this->model->newQuery()
            ->whereHas('roles', fn ($q) => $q->where('name', RoleName::PENGHUNI_KOS->value));

        if ($ownerId === null) {
            return $query->with(['kostUsers.kost', 'kostUsers.kamar', 'kostUsers.tagihan']);
        }

        $ownerScope = function ($kostQuery) use ($ownerId): void {
            $kostQuery->where('user_id', $ownerId)
                ->orWhereHas('ownerKosts', fn ($oq) => $oq->where('user_id', $ownerId));
        };

        return $query
            ->whereHas('kostUsers.kost', $ownerScope)
            ->with(['kostUsers' => function ($q) use ($ownerScope) {
                $q->with(['kost', 'kamar', 'tagihan'])
                    ->whereHas('kost', $ownerScope)
                    ->latest();
            }]);
    }

    public function getUserCounters(): array
    {
        $totalAkun = $this->model->newQuery()->count();

        $penyewaCount = $this->model->newQuery()
            ->whereHas('roles', fn ($q) => $q->where('name', RoleName::PENGHUNI_KOS->value))
            ->count();

        $ownerCount = $this->model->newQuery()
            ->whereHas('roles', fn ($q) => $q->where('name', RoleName::OWNER_KOS->value))
            ->count();

        $adminCount = $this->model->newQuery()
            ->whereHas('roles', fn ($q) => $q->where('name', RoleName::ADMIN->value))
            ->count();

        $pendingApprovalCount = $this->model->newQuery()
            ->where('account_status', 'pending_approval')
            ->count();

        return [
            'penyewa_aktif'    => $penyewaCount,
            'pemilik_owner'    => $ownerCount,
            'total_admin'      => $adminCount,
            'total_akun'       => $totalAkun,
            'pending_approval' => $pendingApprovalCount,
            // Alias ramah frontend
            'penghuni_kos'   => $penyewaCount,
            'owner_kos'      => $ownerCount,
            'admin'          => $adminCount,
            'total_pengguna' => $totalAkun,
        ];
    }

    public function findById(string $id, array $relations = ['roles', 'kost.kategori']): ?Model
    {
        return $this->model->newQuery()
            ->with($relations)
            ->find($id);
    }

    public function upsertOwnerKost(User $user, string $namaKost): void
    {
        if ($user->kost) {
            $user->kost->update(['nama_kost' => $namaKost]);
            return;
        }

        $user->kost()->create(['nama_kost' => $namaKost]);
    }
}
