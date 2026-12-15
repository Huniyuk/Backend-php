<?php

namespace App\Repositories;

use App\Enums\StatusTagihan;
use App\Models\FasilitasKost;
use App\Models\KategoriKost;
use App\Models\Kost;
use App\Models\KostUser;
use App\Models\OwnerKost;
use App\Repositories\Interfaces\FasilitasRepositoryInterface;
use App\Repositories\Interfaces\KategoriRepositoryInterface;
use App\Repositories\Interfaces\KostRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class KostRepository extends BaseRepository implements KostRepositoryInterface
{
    protected const DETAIL_RELATIONS = [
        'kategori',
        'fasilitas',
        'user',
        'media',
        'kamars.media',
        'kamars.fasilitas',
        'kamars.penghuniAktif.user',
        'kamars.penghuniAktif.tagihan',
        'kamars.tiketAktif',
    ];

    protected const RENT_RELATIONS = [
        'user',
        'kost.user',
        'kamar',
        'tagihan.transaksiTerbaru',
    ];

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
        return $this->paginate($perPage, self::DETAIL_RELATIONS);
    }

    public function findById(string $id, array $relations = self::DETAIL_RELATIONS): ?Model
    {
        return parent::findById($id, $relations);
    }

    public function findOrFail(string $id, array $relations = self::DETAIL_RELATIONS): Model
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

        if (!empty($kost->user_id)) {
            OwnerKost::query()->firstOrCreate([
                'user_id' => $kost->user_id,
                'kost_id' => $kost->kost_id,
            ]);
        }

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

        return $kost->fresh(self::DETAIL_RELATIONS);
    }

    public function updateKost(string $id, array $data): Kost
    {
        $allowedKeys = [
            'nama_kost',
            'jumlah_kamar',
            'status_kamar',
            'alamat',
            'harga',
            'biaya_listrik_air',
            'biaya_kebersihan_keamanan',
            'diskon_persen',
            'diskon_nominal',
            'kapasitas_per_kamar',
            'deskripsi',
            'status_verifikasi',
            'catatan_admin',
            'foto_kost',
            'kategori_id',
            'sisa_kamar',
        ];

        $updateData = array_intersect_key($data, array_flip($allowedKeys));
        $updateData = array_filter($updateData, fn (mixed $val): bool => !is_null($val));

        /** @var Kost $updated */
        $updated = $this->update($id, $updateData);

        return $updated->fresh(self::DETAIL_RELATIONS);
    }

    public function filter(array $filters, int $perPage = 10): LengthAwarePaginator
    {
        $perPage = min(max($perPage, 1), 100);

        return $this->model->newQuery()
            ->with(self::DETAIL_RELATIONS)
            ->when($filters['harga_min'] ?? null, fn (Builder $q, mixed $min) => $q->where('harga', '>=', $min))
            ->when($filters['harga_max'] ?? null, fn (Builder $q, mixed $max) => $q->where('harga', '<=', $max))
            ->when($filters['nama_kategori'] ?? null, function (Builder $q, string $kategori) {
                $q->whereHas('kategori', fn (Builder $sub) => $sub->where('nama_kategori', 'LIKE', "%{$kategori}%"));
            })
            ->when($filters['alamat'] ?? null, fn (Builder $q, string $alamat) => $q->where('alamat', 'LIKE', "%{$alamat}%"))
            ->latest()
            ->paginate($perPage);
    }

    public function isOwnedByUser(string $kostId, string $userId): bool
    {
        return $this->model->newQuery()
            ->where('kost_id', $kostId)
            ->where(fn (Builder $q) => $this->scopeOwnedBy($q, $userId))
            ->exists();
    }

    public function addMedia(Kost $kost, array $filesData): void
    {
        $hasUtama = $kost->media()->where('is_utama', true)->exists();

        foreach ($filesData as $index => $fileData) {
            $tipeMedia = $fileData['tipe_media']
                ?? (str_starts_with($fileData['file_type'] ?? '', 'video/') ? 'video' : 'foto');

            $isUtama = false;

            if (!$hasUtama && $index === 0 && $tipeMedia === 'foto') {
                $isUtama = true;
                $hasUtama = true;
            }

            $kost->media()->create([
                'file_path'  => $fileData['file_path'],
                'file_name'  => $fileData['file_name'],
                'file_type'  => $fileData['file_type'] ?? null,
                'tipe_media' => $tipeMedia,
                'file_size'  => $fileData['file_size'] ?? 0,
                'is_utama'   => $fileData['is_utama'] ?? $isUtama,
                'urutan'     => $fileData['urutan'] ?? $index,
            ]);
        }
    }

    public function deleteMedia(Kost $kost, array $mediaIds): array
    {
        $mediaRecords = $kost->media()->whereIn('id', $mediaIds)->get();
        $pathsToDelete = [];

        foreach ($mediaRecords as $media) {
            $pathsToDelete[] = $media->file_path;
            $media->delete();
        }

        return $pathsToDelete;
    }

    public function setMediaUtama(Kost $kost, string $mediaId): void
    {
        $kost->media()->update(['is_utama' => false]);
        $kost->media()->where('id', $mediaId)->update(['is_utama' => true]);

        $utama = $kost->media()->where('id', $mediaId)->first();

        if ($utama) {
            $kost->update(['foto_kost' => $utama->file_path]);
        }
    }

    public function syncSummaryFromKamars(string $kostId): void
    {
        /** @var Kost|null $kost */
        $kost = $this->model->newQuery()->where('kost_id', $kostId)->first();

        if (!$kost) {
            return;
        }

        $kamars = $kost->kamars()->get();

        if ($kamars->isEmpty()) {
            $kost->update([
                'jumlah_kamar' => 0,
                'sisa_kamar'   => 0,
                'status_kamar' => 'Penuh',
            ]);

            return;
        }

        $jumlahKamar = (int) $kamars->sum('jumlah_unit');
        $sisaKamar = (int) $kamars->where('status_kamar', 'tersedia')->sum('sisa_unit');
        $hargaMulai = (int) $kamars->min('harga_sewa_per_bulan');

        $payload = [
            'jumlah_kamar' => $jumlahKamar,
            'sisa_kamar'   => $sisaKamar,
            'status_kamar' => $sisaKamar > 0 ? 'Tersedia' : 'Penuh',
        ];

        if ($hargaMulai > 0) {
            $payload['harga'] = $hargaMulai;
        }

        $kost->update($payload);
    }

    public function hasActiveRentByUser(string $userId): bool
    {
        // Pengajuan yang masih pending tidak mengunci penyewa; hanya sewa
        // yang sudah disetujui pemilik kos yang dianggap aktif.
        return KostUser::query()
            ->where('user_id', $userId)
            ->where('status', 'disetujui')
            ->exists();
    }

    public function createRent(array $data): KostUser
    {
        $kostUser = KostUser::query()->create($data);

        return $kostUser->fresh(self::RENT_RELATIONS);
    }

    public function findRentByIdOrKost(string $idOrKostId): KostUser
    {
        $query = KostUser::query()->with(self::RENT_RELATIONS);

        if (is_numeric($idOrKostId)) {
            $query->where('id', (int) $idOrKostId);
        } else {
            $query->where('kost_id', $idOrKostId);
        }

        return $query->latest()->firstOrFail();
    }

    public function lockRentById(int $id): KostUser
    {
        return KostUser::query()
            ->with(self::RENT_RELATIONS)
            ->whereKey($id)
            ->lockForUpdate()
            ->firstOrFail();
    }

    public function updateRentRecord(KostUser $kostUser, array $data): KostUser
    {
        $kostUser->update($data);

        return $kostUser->fresh(self::RENT_RELATIONS);
    }

    public function getReservasiByOwner(string $ownerId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $perPage = min(max($perPage, 1), 100);

        $query = KostUser::query()
            ->with(self::RENT_RELATIONS)
            ->whereHas('kost', fn (Builder $q) => $this->scopeOwnedBy($q, $ownerId));

        $this->applyReservasiFilters($query, $filters);

        return $query->latest()->paginate($perPage);
    }

    public function getReservasiByTenant(string $tenantId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $perPage = min(max($perPage, 1), 100);

        $query = KostUser::query()
            ->with(self::RENT_RELATIONS)
            ->where('user_id', $tenantId);

        $this->applyReservasiFilters($query, $filters);

        return $query->latest()->paginate($perPage);
    }

    public function findRentByIdForTenant(string $id, string $tenantId): KostUser
    {
        $query = KostUser::query()
            ->with(self::RENT_RELATIONS)
            ->where('user_id', $tenantId);

        if (is_numeric($id)) {
            $query->where('id', (int) $id);
        } else {
            $query->where('kost_id', $id);
        }

        return $query->latest()->firstOrFail();
    }

    public function paginateByOwner(string $userId, int $perPage = 15): LengthAwarePaginator
    {
        $perPage = min(max($perPage, 1), 100);

        return $this->model->newQuery()
            ->with(self::DETAIL_RELATIONS)
            ->where(fn (Builder $q) => $this->scopeOwnedBy($q, $userId))
            ->latest()
            ->paginate($perPage);
    }

    public function getOwnerKostByUserId(string $userId): Collection
    {
        return OwnerKost::query()
            ->with([
                'user',
                'kost' => fn ($q) => $q->with(self::DETAIL_RELATIONS),
            ])
            ->where('user_id', $userId)
            ->latest()
            ->get();
    }

    protected function scopeOwnedBy(Builder $query, string $userId): void
    {
        $query->where('user_id', $userId)
            ->orWhereHas('ownerKosts', fn (Builder $oq) => $oq->where('user_id', $userId));
    }

    protected function applyReservasiFilters(Builder $query, array $filters): void
    {
        if (!empty($filters['status']) && $filters['status'] !== 'semua') {
            $query->where('status', 'LIKE', "%{$filters['status']}%");
        }

        if (!empty($filters['kost_id'])) {
            $query->where('kost_id', $filters['kost_id']);
        }

        $statusPembayaran = $filters['status_pembayaran'] ?? null;

        if (!empty($statusPembayaran) && $statusPembayaran !== 'semua') {
            if ($statusPembayaran === 'belum_lunas') {
                $query->where(function (Builder $q) {
                    $q->whereNull('tagihan_id')
                        ->orWhereHas('tagihan', fn (Builder $t) => $t->where('status', '!=', StatusTagihan::LUNAS->value));
                });
            } elseif ($statusPembayaran === 'belum_ditagih') {
                $query->whereNull('tagihan_id');
            } else {
                $query->whereHas('tagihan', fn (Builder $t) => $t->where('status', $statusPembayaran));
            }
        }
    }
}
