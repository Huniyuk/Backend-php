<?php

namespace App\Repositories\Contracts;

use App\Models\LaporanKerusakan;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface LaporanKerusakanRepositoryInterface
{
    public function getLaporanByUser(string $userId, array $filters = [], int $perPage = 10): LengthAwarePaginator;

    public function getLaporanByOwner(string $ownerId, array $filters = [], int $perPage = 10): LengthAwarePaginator;

    public function getAllLaporan(array $filters = [], int $perPage = 10): LengthAwarePaginator;

    public function getCountersByUser(string $userId): array;

    public function getRecentByUser(string $userId, int $limit = 5): Collection;

    public function findById(string $id): ?LaporanKerusakan;

    public function create(array $data): LaporanKerusakan;

    public function update(string $id, array $data): LaporanKerusakan;

    public function delete(string $id): bool;

    public function addFiles(LaporanKerusakan $laporan, array $filesData): void;

    public function deleteFile(string $fileId): bool;
}
