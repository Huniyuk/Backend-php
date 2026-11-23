<?php

namespace App\Repositories\Implementasi;

use App\Enums\StatusLaporanKerusakan;
use App\Models\LaporanKerusakan;
use App\Models\LaporanKerusakanFile;
use App\Repositories\Contracts\LaporanKerusakanRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Storage;

class LaporanKerusakanRepository implements LaporanKerusakanRepositoryInterface
{
    public function getLaporanByUser(string $userId, array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $query = LaporanKerusakan::with(['files', 'kost'])
            ->where('user_id', $userId);

        $this->applyFilters($query, $filters);

        return $query->latest()->paginate($perPage);
    }

    public function getLaporanByOwner(string $ownerId, array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $query = LaporanKerusakan::with(['files', 'kost', 'user'])
            ->whereHas('kost', function (Builder $q) use ($ownerId) {
                $q->where('user_id', $ownerId);
            });

        $this->applyFilters($query, $filters);

        return $query->latest()->paginate($perPage);
    }

    public function getAllLaporan(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $query = LaporanKerusakan::with(['files', 'kost', 'user']);

        $this->applyFilters($query, $filters);

        return $query->latest()->paginate($perPage);
    }

    public function getCountersByUser(string $userId): array
    {
        $baseQuery = LaporanKerusakan::where('user_id', $userId);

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
        return LaporanKerusakan::with(['files', 'kost'])
            ->where('user_id', $userId)
            ->where('status', '!=', StatusLaporanKerusakan::DRAFT->value)
            ->latest()
            ->limit($limit)
            ->get();
    }

    public function findById(string $id): ?LaporanKerusakan
    {
        return LaporanKerusakan::with(['files', 'kost', 'user'])->find($id);
    }

    public function create(array $data): LaporanKerusakan
    {
        return LaporanKerusakan::create($data);
    }

    public function update(string $id, array $data): LaporanKerusakan
    {
        $laporan = LaporanKerusakan::findOrFail($id);
        $laporan->update($data);

        return $laporan->fresh(['files', 'kost', 'user']);
    }

    public function delete(string $id): bool
    {
        $laporan = LaporanKerusakan::with('files')->findOrFail($id);

        foreach ($laporan->files as $file) {
            Storage::disk('public')->delete($file->file_path);
        }

        return (bool) $laporan->delete();
    }

    public function addFiles(LaporanKerusakan $laporan, array $filesData): void
    {
        foreach ($filesData as $fileData) {
            $laporan->files()->create($fileData);
        }
    }

    public function deleteFile(string $fileId): bool
    {
        $file = LaporanKerusakanFile::findOrFail($fileId);
        Storage::disk('public')->delete($file->file_path);

        return (bool) $file->delete();
    }

    protected function applyFilters(Builder $query, array $filters): void
    {
        if (!empty($filters['status']) && $filters['status'] !== 'semua') {
            $query->where('status', $filters['status']);
        } elseif (empty($filters['status']) || $filters['status'] === 'semua') {
            // Exclude drafts unless explicit status=draft
            $query->where('status', '!=', StatusLaporanKerusakan::DRAFT->value);
        }

        if (!empty($filters['kategori'])) {
            $query->where('kategori', $filters['kategori']);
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
