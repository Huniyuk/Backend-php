<?php

namespace App\Repositories;

use App\Enums\StatusLaporanKerusakan;
use App\Models\LaporanKerusakan;
use App\Models\LaporanKerusakanFile;
use App\Repositories\Interfaces\LaporanKerusakanRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class LaporanKerusakanRepository extends BaseRepository implements LaporanKerusakanRepositoryInterface
{
    public function __construct(
        LaporanKerusakan $model,
        protected LaporanKerusakanFile $fileModel
    ) {
        parent::__construct($model);
    }

    public function getLaporanByUser(string $userId, array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $perPage = min(max($perPage, 1), 100);
        $query = $this->model->newQuery()
            ->with(['files', 'kost', 'kamar'])
            ->where('user_id', $userId);

        $this->applyFilters($query, $filters);

        return $query->latest()->paginate($perPage);
    }

    public function getLaporanByOwner(string $ownerId, array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $perPage = min(max($perPage, 1), 100);
        $query = $this->model->newQuery()
            ->with(['files', 'kost', 'kamar', 'user'])
            ->whereHas('kost', fn (Builder $q) => $q->where('user_id', $ownerId));

        $this->applyFilters($query, $filters);

        return $query->latest()->paginate($perPage);
    }

    public function getAllLaporan(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $perPage = min(max($perPage, 1), 100);
        $query = $this->model->newQuery()->with(['files', 'kost', 'kamar', 'user']);

        $this->applyFilters($query, $filters);

        return $query->latest()->paginate($perPage);
    }

    public function getCountersByUser(string $userId): array
    {
        $baseQuery = $this->model->newQuery()->where('user_id', $userId);

        $menunggu = (clone $baseQuery)->where('status', StatusLaporanKerusakan::MENUNGGU->value)->count();
        $dalamProses = (clone $baseQuery)->where('status', StatusLaporanKerusakan::DALAM_PROSES->value)->count();
        $selesai = (clone $baseQuery)->where('status', StatusLaporanKerusakan::SELESAI->value)->count();
        $draft = (clone $baseQuery)->where('status', StatusLaporanKerusakan::DRAFT->value)->count();
        $ditolak = (clone $baseQuery)->where('status', StatusLaporanKerusakan::DITOLAK->value)->count();

        return [
            'sedang_diproses' => $dalamProses,
            'menunggu'        => $menunggu,
            'selesai'         => $selesai,
            'draft'           => $draft,
            'ditolak'         => $ditolak,
            'total'           => $dalamProses + $menunggu + $selesai,
        ];
    }

    public function getRecentByUser(string $userId, int $limit = 5): Collection
    {
        return $this->model->newQuery()
            ->with(['files', 'kost'])
            ->where('user_id', $userId)
            ->where('status', '!=', StatusLaporanKerusakan::DRAFT->value)
            ->latest()
            ->limit($limit)
            ->get();
    }

    public function findById(string $id, array $relations = ['files', 'kost', 'kamar', 'user']): ?Model
    {
        return parent::findById($id, $relations);
    }

    public function update(string|Model $target, array $data): Model
    {
        $record = $target instanceof Model ? $target : $this->findOrFail($target);
        $record->update($data);

        return $record->fresh(['files', 'kost', 'kamar', 'user']);
    }

    public function addFiles(LaporanKerusakan $laporan, array $filesData): void
    {
        foreach ($filesData as $fileData) {
            $laporan->files()->create($fileData);
        }
    }

    public function deleteFile(string $fileId): ?string
    {
        $file = $this->fileModel->newQuery()->findOrFail($fileId);
        $path = $file->file_path;
        $file->delete();

        return $path;
    }

    protected function applyFilters(Builder $query, array $filters): void
    {
        if (!empty($filters['status']) && $filters['status'] !== 'semua') {
            $query->where('status', $filters['status']);
        } elseif (empty($filters['status']) || $filters['status'] === 'semua') {
            $query->where('status', '!=', StatusLaporanKerusakan::DRAFT->value);
        }

        if (!empty($filters['kategori'])) {
            $kategoris = is_array($filters['kategori'])
                ? $filters['kategori']
                : array_filter(array_map('trim', explode(',', (string) $filters['kategori'])));

            if (!empty($kategoris)) {
                $query->where(function (Builder $q) use ($kategoris) {
                    foreach ($kategoris as $kat) {
                        $q->orWhere('kategori', 'like', "%\"{$kat}\"%")
                            ->orWhere('kategori', $kat);
                    }
                });
            }
        }

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function (Builder $q) use ($search) {
                $q->where('nomor_tiket', 'like', "%{$search}%")
                    ->orWhere('judul', 'like', "%{$search}%")
                    ->orWhere('deskripsi', 'like', "%{$search}%")
                    ->orWhere('kamar_nomor', 'like', "%{$search}%");
            });
        }
    }
}
