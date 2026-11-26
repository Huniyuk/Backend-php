<?php

namespace App\Services;

use App\Models\Kost;
use App\Models\User;
use App\Repositories\Interfaces\KategoriRepositoryInterface;
use App\Repositories\Interfaces\KostRepositoryInterface;
use App\Services\Contracts\KostServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class KostService implements KostServiceInterface
{
    public function __construct(
        protected KostRepositoryInterface $kostRepository,
        protected KategoriRepositoryInterface $kategoriRepository
    ) {}

    public function tambahKost(User $user, array $data): Kost
    {
        Gate::forUser($user)->authorize('create', Kost::class);
        $data['user_id'] = $data['user_id'] ?? $user->id;

        return DB::transaction(fn () => $this->kostRepository->createKost($data));
    }

    public function lihatSemua(int $perPage = 15): LengthAwarePaginator
    {
        return $this->kostRepository->paginateAll($perPage);
    }

    public function lihatKost(string $id): Kost
    {
        /** @var Kost */
        return $this->kostRepository->findOrFail($id);
    }

    public function ubahKost(User $user, array $data): Kost
    {
        $id = $data['kost_id'] ?? $data['id'] ?? '';
        /** @var Kost $kost */
        $kost = $this->kostRepository->findOrFail($id);

        Gate::forUser($user)->authorize('update', $kost);

        if (!empty($data['nama_kategori'])) {
            $kategori = $this->kategoriRepository->findByName($data['nama_kategori']);
            if ($kategori) {
                $data['kategori_id'] = $kategori->kategori_id;
            }
        }

        return DB::transaction(fn () => $this->kostRepository->updateKost($kost->kost_id, $data));
    }

    public function hapusKost(User $user, string $id): bool
    {
        /** @var Kost $kost */
        $kost = $this->kostRepository->findOrFail($id);

        Gate::forUser($user)->authorize('delete', $kost);

        return $this->kostRepository->delete($kost);
    }

    public function filterKost(array $filters, int $perPage = 10): LengthAwarePaginator
    {
        return $this->kostRepository->filter($filters, $perPage);
    }

    
}
