<?php

namespace App\Services;

use App\Models\Informasi;
use App\Repositories\Interfaces\InformasiRepositoryInterface;
use App\Services\Contracts\InformasiServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class InformasiService implements InformasiServiceInterface
{
    public function __construct(
        protected InformasiRepositoryInterface $informasiRepository
    ) {}

    public function tambahInformasi(array $data): Informasi
    {
        /** @var Informasi */
        return $this->informasiRepository->create([
            'informasi' => $data['informasi'],
        ]);
    }

    public function editInformasi(string $id, array $data): Informasi
    {
        /** @var Informasi */
        return $this->informasiRepository->update($id, [
            'informasi' => $data['informasi'],
        ]);
    }

    public function hapusInformasi(string $id): bool
    {
        return $this->informasiRepository->delete($id);
    }

    public function lihatInformasi(string $id): Informasi
    {
        /** @var Informasi */
        return $this->informasiRepository->findOrFail($id);
    }

    public function lihatSemua(int $perPage = 10): LengthAwarePaginator
    {
        return $this->informasiRepository->paginateAll($perPage);
    }
}
