<?php

namespace App\Repositories;

use App\Models\FasilitasKost;
use App\Models\KategoriKost;
use App\Models\Kost;
use App\Repositories\Interfaces\FasilitasRepositoryInterface;
use App\Repositories\Interfaces\KategoriRepositoryInterface;
use App\Repositories\Interfaces\KostRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;

class KostRepository extends BaseRepository implements KostRepositoryInterface
{
    public function __construct(
        Kost $model,
        protected KategoriRepositoryInterface $kategoriRepository,
        protected FasilitasRepositoryInterface $fasilitasRepository
    ) {
        parent::__construct($model);
    }

    public function findByName(string $namaKost): ?Kost
    {
        return $this->model->newQuery()
            ->where('nama_kost', $namaKost)
            ->first();
    }

    public function paginateAll(int $perPage = 15): LengthAwarePaginator
    {
        return $this->paginate($perPage, ['kategori', 'fasilitas', 'user']);
    }

    public function findById(string $id, array $relations = ['kategori', 'fasilitas', 'user']): ?Model
    {
        return parent::findById($id, $relations);
    }

    public function findOrFail(string $id, array $relations = ['kategori', 'fasilitas', 'user']): Model
    {
        return parent::findOrFail($id, $relations);
    }

    public function createKost(array $data): Kost
    {
        $fasilitas = !empty($data['nama_fasilitas'])
            ? $this->fasilitasRepository->findByName($data['nama_fasilitas'])
            : null;

        $kategori = !empty($data['nama_kategori'])
            ? $this->kategoriRepository->findByName($data['nama_kategori'])
            : null;

        $kategoriId = $data['kategori_id'] ?? $kategori?->kategori_id ?? null;

        /** @var Kost $kost */
        $kost = $this->create([
            'user_id'                   => $data['user_id'] ?? null,
            'nama_kost'                 => $data['nama_kost'],
            'jumlah_kamar'              => $data['jumlah_kamar'],
            'status_kamar'              => $data['status_kamar'],
            'alamat'                    => $data['alamat'] ?? null,
            'harga'                     => $data['harga'] ?? null,
            'biaya_listrik_air'         => $data['biaya_listrik_air'] ?? 0,
            'biaya_kebersihan_keamanan' => $data['biaya_kebersihan_keamanan'] ?? 0,
            'diskon_persen'             => $data['diskon_persen'] ?? 0,
            'diskon_nominal'            => $data['diskon_nominal'] ?? 0,
            'kapasitas_per_kamar'       => $data['kapasitas_per_kamar'] ?? 1,
            'deskripsi'                 => $data['deskripsi'] ?? null,
            'status_verifikasi'         => $data['status_verifikasi'] ?? 'pending',
            'catatan_admin'             => $data['catatan_admin'] ?? null,
            'foto_kost'                 => $data['foto_kost'] ?? null,
            'kategori_id'               => $kategoriId,
            'sisa_kamar'                => $data['sisa_kamar'] ?? null,
        ]);

        if ($fasilitas) {
            FasilitasKost::create([
                'kost_id'      => $kost->kost_id,
                'fasilitas_id' => $fasilitas->fasilitas_id,
            ]);
        }

        if ($kategoriId) {
            KategoriKost::create([
                'kategori_id' => $kategoriId,
                'kost_id'     => $kost->kost_id,
            ]);
        }

        return $kost->fresh(['kategori', 'fasilitas', 'user']);
    }

    public function updateKost(string $id, array $data): Kost
    {
        $updateData = array_filter([
            'nama_kost'                 => $data['nama_kost'] ?? null,
            'jumlah_kamar'              => $data['jumlah_kamar'] ?? null,
            'status_kamar'              => $data['status_kamar'] ?? null,
            'alamat'                    => $data['alamat'] ?? null,
            'harga'                     => $data['harga'] ?? null,
            'biaya_listrik_air'         => $data['biaya_listrik_air'] ?? null,
            'biaya_kebersihan_keamanan' => $data['biaya_kebersihan_keamanan'] ?? null,
            'diskon_persen'             => $data['diskon_persen'] ?? null,
            'diskon_nominal'            => $data['diskon_nominal'] ?? null,
            'kapasitas_per_kamar'       => $data['kapasitas_per_kamar'] ?? null,
            'deskripsi'                 => $data['deskripsi'] ?? null,
            'status_verifikasi'         => $data['status_verifikasi'] ?? null,
            'catatan_admin'             => $data['catatan_admin'] ?? null,
            'foto_kost'                 => $data['foto_kost'] ?? null,
            'kategori_id'               => $data['kategori_id'] ?? null,
            'sisa_kamar'                => $data['sisa_kamar'] ?? null,
        ], fn (mixed $val): bool => !is_null($val));

        /** @var Kost $updated */
        $updated = $this->update($id, $updateData);

        return $updated->fresh(['kategori', 'fasilitas', 'user']);
    }

    public function filter(array $filters, int $perPage = 10): LengthAwarePaginator
    {
        $perPage = min(max($perPage, 1), 100);

        return $this->model->newQuery()
            ->with(['kategori', 'fasilitas'])
            ->when($filters['harga_min'] ?? null, fn ($q, $min) => $q->where('harga', '>=', $min))
            ->when($filters['harga_max'] ?? null, fn ($q, $max) => $q->where('harga', '<=', $max))
            ->when($filters['nama_kategori'] ?? null, function ($q, $kategori) {
                $q->whereHas('kategori', fn ($sub) => $sub->where('nama_kategori', 'LIKE', "%{$kategori}%"));
            })
            ->when($filters['alamat'] ?? null, fn ($q, $alamat) => $q->where('alamat', 'LIKE', "%{$alamat}%"))
            ->latest()
            ->paginate($perPage);
    }

    public function isOwnedByUser(string $kostId, string $userId): bool
    {
        return $this->model->newQuery()
            ->where('kost_id', $kostId)
            ->where('user_id', $userId)
            ->exists();
    }
}
