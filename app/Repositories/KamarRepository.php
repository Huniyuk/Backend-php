<?php

namespace App\Repositories;

use App\Models\Fasilitas;
use App\Models\Kamar;
use App\Models\KamarMedia;
use App\Repositories\Interfaces\KamarRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class KamarRepository extends BaseRepository implements KamarRepositoryInterface
{
    protected const DEFAULT_RELATIONS = [
        'kost.user',
        'fasilitas',
        'media',
        'penghuniAktif.user',
        'penghuniAktif.tagihan',
        'tiketAktif',
    ];

    public function __construct(
        Kamar $model,
        protected Fasilitas $fasilitasModel,
        protected KamarMedia $mediaModel
    ) {
        parent::__construct($model);
    }

    public function findById(string $id, array $relations = self::DEFAULT_RELATIONS): ?Model
    {
        return parent::findById($id, $relations);
    }

    public function findOrFail(string $id, array $relations = self::DEFAULT_RELATIONS): Model
    {
        return parent::findOrFail($id, $relations);
    }

    public function paginateAll(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $perPage = min(max($perPage, 1), 100);
        $query = $this->model->newQuery()->with(self::DEFAULT_RELATIONS);
        $this->applyFilters($query, $filters);

        return $query->orderBy('harga_sewa_per_bulan')->latest()->paginate($perPage);
    }

    public function getByKost(string $kostId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $perPage = min(max($perPage, 1), 100);
        $query = $this->model->newQuery()
            ->with(self::DEFAULT_RELATIONS)
            ->where('kost_id', $kostId);

        $this->applyFilters($query, $filters);

        return $query->orderBy('harga_sewa_per_bulan')->latest()->paginate($perPage);
    }

    public function getByOwner(string $ownerId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $perPage = min(max($perPage, 1), 100);
        $query = $this->model->newQuery()
            ->with(self::DEFAULT_RELATIONS)
            ->whereHas('kost', function (Builder $q) use ($ownerId): void {
                $q->where('user_id', $ownerId)
                    ->orWhereHas('ownerKosts', fn (Builder $oq) => $oq->where('user_id', $ownerId));
            });

        $this->applyFilters($query, $filters);

        return $query->orderBy('harga_sewa_per_bulan')->latest()->paginate($perPage);
    }

    public function getOwnerSummary(string $ownerId, array $filters = []): array
    {
        $baseQuery = $this->model->newQuery()
            ->whereHas('kost', function (Builder $q) use ($ownerId): void {
                $q->where('user_id', $ownerId)
                    ->orWhereHas('ownerKosts', fn (Builder $oq) => $oq->where('user_id', $ownerId));
            })
            ->when($filters['kost_id'] ?? null, fn (Builder $q, string $kostId) => $q->where('kost_id', $kostId));

        $totalKamar = (clone $baseQuery)->count();
        $totalUnit = (int) (clone $baseQuery)->sum('jumlah_unit');
        $kamarKosong = (int) (clone $baseQuery)->where('status_kamar', 'tersedia')->sum('sisa_unit');
        $kamarTerisi = max(0, $totalUnit - $kamarKosong);

        $tersedia = (clone $baseQuery)->where('status_kamar', 'tersedia')->count();
        $terisi = (clone $baseQuery)->whereIn('status_kamar', ['terisi', 'penuh'])->count();
        $maintenance = (clone $baseQuery)->whereIn('status_kamar', ['maintenance', 'perbaikan'])->count();
        $adaTiket = (clone $baseQuery)->whereHas('tiketAktif')->count();

        $byLantai = [];
        $lantaiRows = (clone $baseQuery)
            ->selectRaw('lantai, COUNT(*) as total')
            ->groupBy('lantai')
            ->get();

        foreach ($lantaiRows as $row) {
            $label = trim((string) ($row->lantai ?? ''));
            $key = $label !== '' ? $label : 'Lainnya';
            $byLantai[$key] = ($byLantai[$key] ?? 0) + (int) $row->total;
        }

        return [
            'total_kamar'  => $totalKamar,
            'total_unit'   => $totalUnit,
            'kamar_kosong' => $kamarKosong,
            'kamar_terisi' => $kamarTerisi,
            'tersedia'     => $tersedia,
            'terisi'       => $terisi,
            'maintenance'  => $maintenance,
            'perbaikan'    => $maintenance,
            'ada_tiket'    => $adaTiket,
            'by_lantai'    => $byLantai,
        ];
    }

    public function createKamar(array $data): Kamar
    {
        $jumlahUnit = max(1, (int) ($data['jumlah_unit'] ?? 1));
        $status = $data['status_kamar'] ?? 'tersedia';
        $sisaUnit = $status === 'tersedia'
            ? min($jumlahUnit, max(0, (int) ($data['sisa_unit'] ?? $jumlahUnit)))
            : max(0, (int) ($data['sisa_unit'] ?? 0));

        /** @var Kamar $kamar */
        $kamar = $this->create([
            'kost_id'                   => $data['kost_id'],
            'nama_kamar'                => $data['nama_kamar'],
            'nomor_kamar'               => $data['nomor_kamar'] ?? null,
            'tipe_kamar'                => $data['tipe_kamar'] ?? 'standard',
            'lantai'                    => $data['lantai'] ?? null,
            'ukuran_kamar'              => $data['ukuran_kamar'] ?? null,
            'harga_sewa_per_bulan'      => max(0, (int) $data['harga_sewa_per_bulan']),
            'biaya_listrik_air'         => max(0, (int) ($data['biaya_listrik_air'] ?? 0)),
            'biaya_kebersihan_keamanan' => max(0, (int) ($data['biaya_kebersihan_keamanan'] ?? 0)),
            'diskon_persen'             => max(0, min(100, (int) ($data['diskon_persen'] ?? 0))),
            'diskon_nominal'            => max(0, (int) ($data['diskon_nominal'] ?? 0)),
            'kapasitas_maks'            => max(1, (int) ($data['kapasitas_maks'] ?? 1)),
            'jumlah_unit'               => $jumlahUnit,
            'sisa_unit'                 => $sisaUnit,
            'status_kamar'              => $status,
            'deskripsi_kamar'           => $data['deskripsi_kamar'] ?? null,
        ]);

        return $kamar->fresh(self::DEFAULT_RELATIONS);
    }

    public function updateKamar(string $id, array $data): Kamar
    {
        $allowedKeys = [
            'nama_kamar',
            'nomor_kamar',
            'tipe_kamar',
            'lantai',
            'ukuran_kamar',
            'harga_sewa_per_bulan',
            'biaya_listrik_air',
            'biaya_kebersihan_keamanan',
            'diskon_persen',
            'diskon_nominal',
            'kapasitas_maks',
            'jumlah_unit',
            'sisa_unit',
            'status_kamar',
            'deskripsi_kamar',
        ];

        $updateData = array_intersect_key($data, array_flip($allowedKeys));
        $updateData = array_filter($updateData, fn (mixed $val): bool => !is_null($val));

        /** @var Kamar $updated */
        $updated = $this->update($id, $updateData);

        return $updated->fresh(self::DEFAULT_RELATIONS);
    }

    public function syncFasilitas(Kamar $kamar, array $fasilitasIdsOrNames): void
    {
        $ids = [];

        foreach ($fasilitasIdsOrNames['ids'] ?? [] as $id) {
            if (is_string($id) && $id !== '') {
                $ids[] = $id;
            }
        }

        foreach ($fasilitasIdsOrNames['names'] ?? [] as $name) {
            $trimmed = trim((string) $name);
            if ($trimmed === '') {
                continue;
            }

            $existing = $this->fasilitasModel->newQuery()
                ->whereRaw('LOWER(nama_fasilitas) = ?', [mb_strtolower($trimmed)])
                ->first();

            $fasilitas = $existing ?? $this->fasilitasModel->newQuery()->create([
                'nama_fasilitas' => $trimmed,
            ]);

            $ids[] = $fasilitas->fasilitas_id;
        }

        $kamar->fasilitas()->sync(array_values(array_unique($ids)));
    }

    public function addMedia(Kamar $kamar, array $mediaItems, ?int $utamaIndex = null): void
    {
        if (empty($mediaItems)) {
            return;
        }

        $hasUtama = $kamar->media()->where('is_utama', true)->exists();
        $nextUrutan = ((int) $kamar->media()->max('urutan')) + 1;

        if (!is_null($utamaIndex)) {
            $kamar->media()->update(['is_utama' => false]);
            $hasUtama = false;
        }

        foreach ($mediaItems as $idx => $item) {
            $mime = (string) ($item['file_type'] ?? '');
            $isUtama = !is_null($utamaIndex)
                ? ($idx === $utamaIndex)
                : (!$hasUtama && $idx === 0);

            if ($isUtama) {
                $hasUtama = true;
            }

            $this->mediaModel->newQuery()->create([
                'kamar_id'   => $kamar->kamar_id,
                'file_path'  => $item['file_path'],
                'file_name'  => $item['file_name'] ?? null,
                'file_type'  => $mime ?: null,
                'tipe_media' => str_starts_with($mime, 'video/') ? 'video' : 'foto',
                'file_size'  => (int) ($item['file_size'] ?? 0),
                'is_utama'   => $isUtama,
                'urutan'     => $nextUrutan++,
            ]);
        }
    }

    public function deleteMediaByIds(Kamar $kamar, array $mediaIds): array
    {
        if (empty($mediaIds)) {
            return [];
        }

        $items = $kamar->media()->whereIn('id', $mediaIds)->get();
        $deletedPaths = $items->pluck('file_path')->filter()->values()->all();
        $deletedHadUtama = $items->contains(fn ($m) => (bool) $m->is_utama);

        $kamar->media()->whereIn('id', $mediaIds)->delete();

        if ($deletedHadUtama) {
            $firstRemaining = $kamar->media()->first();
            if ($firstRemaining) {
                $firstRemaining->update(['is_utama' => true]);
            }
        }

        return $deletedPaths;
    }

    public function setMediaUtama(Kamar $kamar, string $mediaId): void
    {
        $kamar->media()->where('id', $mediaId)->firstOrFail();
        $kamar->media()->update(['is_utama' => false]);
        $kamar->media()->where('id', $mediaId)->update(['is_utama' => true]);
    }

    protected function applyFilters(Builder $query, array $filters): void
    {
        $query->when($filters['kost_id'] ?? null, fn (Builder $q, string $kostId) => $q->where('kost_id', $kostId))
            ->when($filters['lantai'] ?? null, fn (Builder $q, string $lantai) => $q->where('lantai', 'LIKE', "%{$lantai}%"))
            ->when($filters['tipe_kamar'] ?? null, fn (Builder $q, string $tipe) => $q->where('tipe_kamar', 'LIKE', "%{$tipe}%"))
            ->when($filters['status_kamar'] ?? null, fn (Builder $q, string $status) => $q->where('status_kamar', $status))
            ->when($filters['harga_min'] ?? null, fn (Builder $q, mixed $min) => $q->where('harga_sewa_per_bulan', '>=', (int) $min))
            ->when($filters['harga_max'] ?? null, fn (Builder $q, mixed $max) => $q->where('harga_sewa_per_bulan', '<=', (int) $max))
            ->when($filters['kapasitas_min'] ?? null, fn (Builder $q, mixed $kap) => $q->where('kapasitas_maks', '>=', (int) $kap))
            ->when($filters['search'] ?? null, function (Builder $q, string $search): void {
                $q->where(function (Builder $sub) use ($search): void {
                    $sub->where('nama_kamar', 'LIKE', "%{$search}%")
                        ->orWhere('nomor_kamar', 'LIKE', "%{$search}%")
                        ->orWhere('tipe_kamar', 'LIKE', "%{$search}%")
                        ->orWhere('deskripsi_kamar', 'LIKE', "%{$search}%")
                        ->orWhereHas('penghuniAktif.user', fn (Builder $u) => $u->where('name', 'LIKE', "%{$search}%"));
                });
            })
            ->when($filters['fasilitas'] ?? null, function (Builder $q, string $fasilitas): void {
                $q->whereHas('fasilitas', fn (Builder $sub) => $sub->where('nama_fasilitas', 'LIKE', "%{$fasilitas}%"));
            })
            ->when(
                array_key_exists('ada_tiket', $filters) && $filters['ada_tiket'] !== null && $filters['ada_tiket'] !== '',
                function (Builder $q) use ($filters): void {
                    if (filter_var($filters['ada_tiket'], FILTER_VALIDATE_BOOLEAN)) {
                        $q->whereHas('tiketAktif');
                    } else {
                        $q->whereDoesntHave('tiketAktif');
                    }
                }
            );
    }
}
