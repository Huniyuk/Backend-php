<?php

namespace App\Repositories;

use App\Models\Kategori;
use App\Models\Kost;
use App\Repositories\Interfaces\KategoriRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class KategoriRepository extends BaseRepository implements KategoriRepositoryInterface
{
    public function __construct(
        Kategori $model,
        protected Kost $kostModel
    ) {
        parent::__construct($model);
    }

    public function findByName(string $nama): ?Kategori
    {
        return $this->model->newQuery()
            ->where('nama_kategori', $nama)
            ->first();
    }

    public function paginateKostByKategori(?string $namaKategori, int $perPage = 10): LengthAwarePaginator
    {
        $perPage = min(max($perPage, 1), 100);

        return $this->kostModel->newQuery()
            ->with(['kategori', 'fasilitas', 'user'])
            ->when($namaKategori, function ($query) use ($namaKategori) {
                $query->whereHas('kategori', fn ($q) => $q->where('nama_kategori', $namaKategori));
            })
            ->latest()
            ->paginate($perPage);
    }
}
