<?php

namespace App\Services\Contracts;

use App\Models\Informasi;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface InformasiServiceInterface
{
    public function tambahInformasi(array $data): Informasi;

    public function editInformasi(string $id, array $data): Informasi;

    public function hapusInformasi(string $id): bool;

    public function lihatInformasi(string $id): Informasi;

    public function lihatSemua(int $perPage = 10): LengthAwarePaginator;
}
