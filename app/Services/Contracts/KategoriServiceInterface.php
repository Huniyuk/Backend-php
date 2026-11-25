<?php

namespace App\Services\Contracts;

use App\Models\Kategori;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface KategoriServiceInterface
{
    public function tambahKategori(array $data): Kategori;

    public function lihatKategoriKost(?string $namaKategori, int $perPage = 10): LengthAwarePaginator;

    public function hapusKategori(string $id): bool;
}
