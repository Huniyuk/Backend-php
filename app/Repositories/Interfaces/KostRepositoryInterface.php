<?php

namespace App\Repositories\Interfaces;

use App\Models\Kost;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface KostRepositoryInterface extends BaseRepositoryInterface
{
    public function paginateAll(int $perPage = 15): LengthAwarePaginator;

    public function findByName(string $namaKost): ?Kost;

    public function createKost(array $data): Kost;

    public function updateKost(string $id, array $data): Kost;

    public function filter(array $filters, int $perPage = 10): LengthAwarePaginator;

    public function isOwnedByUser(string $kostId, string $userId): bool;
}
