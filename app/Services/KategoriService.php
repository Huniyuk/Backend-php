<?php

namespace App\Services;

use App\Models\Kategori;
use App\Repositories\Interfaces\KategoriRepositoryInterface;
use App\Services\Contracts\KategoriServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class KategoriService implements KategoriServiceInterface
{
    public function __construct(
        protected KategoriRepositoryInterface $kategoriRepository
    ) {}

    public function tambahKategori(array $data): Kategori
    {
        /** @var Kategori */
        return $this->kategoriRepository->create([
            'nama_kategori' => $data['nama_kategori'],
            'deskripsi'     => $data['deskripsi'] ?? null,
        ]);
    }

    public function lihatKategoriKost(?string $namaKategori, int $perPage = 10): LengthAwarePaginator
    {
        $result = $this->kategoriRepository->paginateKostByKategori($namaKategori, $perPage);

        if ($result->isEmpty()) {
            throw new NotFoundHttpException('Kost untuk kategori tersebut belum tersedia.');
        }

        return $result;
    }

    public function hapusKategori(string $id): bool
    {
        return $this->kategoriRepository->delete($id);
    }
}
