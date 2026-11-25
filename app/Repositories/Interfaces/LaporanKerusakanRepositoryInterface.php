<?php

namespace App\Repositories\Interfaces;

use App\Models\LaporanKerusakan;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface LaporanKerusakanRepositoryInterface extends BaseRepositoryInterface
{
    public function getLaporanByUser(string $userId, array $filters = [], int $perPage = 10): LengthAwarePaginator;

    public function getLaporanByOwner(string $ownerId, array $filters = [], int $perPage = 10): LengthAwarePaginator;

    public function getAllLaporan(array $filters = [], int $perPage = 10): LengthAwarePaginator;

    public function getCountersByUser(string $userId): array;

    public function getRecentByUser(string $userId, int $limit = 5): Collection;

    public function addFiles(LaporanKerusakan $laporan, array $filesData): void;

    public function deleteFile(string $fileId): ?string;
}
