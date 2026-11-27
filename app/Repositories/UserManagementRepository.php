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
        $query = $this->model->newQuery()->with(['roles', 'kost'])->latest();

        // 1. Pencarian umum (Nama, Email, No. HP)
        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone_number', 'like', "%{$search}%");
            });
        }

        // 2. Pencarian spesifik field jika disediakan
        if (!empty($filters['nama']) || !empty($filters['name'])) {
            $nama = trim($filters['nama'] ?? $filters['name']);
            $query->where('name', 'like', "%{$nama}%");
        }

        if (!empty($filters['email'])) {
            $email = trim($filters['email']);
            $query->where('email', 'like', "%{$email}%");
        }

        if (!empty($filters['no_hp']) || !empty($filters['phone_number']) || !empty($filters['phone'])) {
            $phone = trim($filters['no_hp'] ?? $filters['phone_number'] ?? $filters['phone']);
            $query->where('phone_number', 'like', "%{$phone}%");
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

        return $query->paginate($perPage);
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

        $startOfMonth = now()->startOfMonth();
        $akunBaruBulanIni = $this->model->newQuery()
            ->where('created_at', '>=', $startOfMonth)
            ->count();
        $totalAkhirBulanLalu = $this->model->newQuery()
            ->where('created_at', '<', $startOfMonth)
            ->count();

        $pertumbuhanPersen = $totalAkhirBulanLalu > 0
            ? round(($akunBaruBulanIni / $totalAkhirBulanLalu) * 100, 1)
            : ($akunBaruBulanIni > 0 ? 100.0 : 0.0);

        $pertumbuhanLabel = ($pertumbuhanPersen > 0 ? "+{$pertumbuhanPersen}%" : "{$pertumbuhanPersen}%") . ' bln ini';

        return [
            'penyewa_aktif'                => $penyewaCount,
            'pemilik_owner'                => $ownerCount,
            'total_admin'                  => $adminCount,
            'total_akun'                   => $totalAkun,
            // Alias ramah frontend
            'penghuni_kos'                 => $penyewaCount,
            'owner_kos'                    => $ownerCount,
            'admin'                        => $adminCount,
            'total_pengguna'               => $totalAkun,
            'pertumbuhan_persen_bulan_ini' => $pertumbuhanPersen,
            'pertumbuhan_label'            => $pertumbuhanLabel,
            'akun_baru_bulan_ini'          => $akunBaruBulanIni,
            'total_akhir_bulan_lalu'       => $totalAkhirBulanLalu,
        ];
    }

    public function findById(string $id, array $relations = ['roles', 'kost']): ?Model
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
