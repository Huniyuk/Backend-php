<?php

namespace App\Repositories\Interfaces;

use App\Models\Kost;
use App\Models\KostUser;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface KostRepositoryInterface extends BaseRepositoryInterface
{
    public function paginateAll(int $perPage = 15): LengthAwarePaginator;

    public function findByName(string $namaKost): ?Kost;

    public function createKost(array $data): Kost;

    public function updateKost(string $id, array $data): Kost;

    public function filter(array $filters, int $perPage = 10): LengthAwarePaginator;

    public function isOwnedByUser(string $kostId, string $userId): bool;

    /**
     * @param array<array<string, mixed>> $filesData
     */
    public function addMedia(Kost $kost, array $filesData): void;

    /**
     * @param array<string> $mediaIds
     * @return array<string>
     */
    public function deleteMedia(Kost $kost, array $mediaIds): array;

    public function setMediaUtama(Kost $kost, string $mediaId): void;

    public function syncSummaryFromKamars(string $kostId): void;

    public function hasActiveRentByUser(string $userId): bool;

    public function createRent(array $data): KostUser;

    public function findRentByIdOrKost(string $idOrKostId): KostUser;

    public function lockRentById(int $id): KostUser;

    public function updateRentRecord(KostUser $kostUser, array $data): KostUser;

    public function getReservasiByOwner(string $ownerId, array $filters = [], int $perPage = 15): LengthAwarePaginator;

    public function getReservasiByTenant(string $tenantId, array $filters = [], int $perPage = 15): LengthAwarePaginator;

    public function findRentByIdForTenant(string $id, string $tenantId): KostUser;

    public function paginateByOwner(string $userId, int $perPage = 15): LengthAwarePaginator;

    public function getOwnerKostByUserId(string $userId): Collection;
}
