<?php

namespace App\Repositories\Interfaces;

use App\Models\Kategori;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface KategoriRepositoryInterface extends BaseRepositoryInterface
{
    public function findByName(string $nama): ?Kategori;

    public function paginateKostByKategori(?string $namaKategori, int $perPage = 10): LengthAwarePaginator;

}
