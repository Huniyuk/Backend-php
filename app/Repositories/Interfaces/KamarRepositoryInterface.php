<?php

namespace App\Repositories\Interfaces;

use App\Models\Kamar;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface KamarRepositoryInterface extends BaseRepositoryInterface
{
    public function paginateAll(array $filters = [], int $perPage = 15): LengthAwarePaginator;

    public function getByKost(string $kostId, array $filters = [], int $perPage = 15): LengthAwarePaginator;

    public function getByOwner(string $ownerId, array $filters = [], int $perPage = 15): LengthAwarePaginator;

    /**
     * @return array<string, mixed>
     */
    public function getOwnerSummary(string $ownerId, array $filters = []): array;

    public function createKamar(array $data): Kamar;

    public function updateKamar(string $id, array $data): Kamar;

    public function syncFasilitas(Kamar $kamar, array $fasilitasIdsOrNames): void;

    /**
     * @param array<array<string, mixed>> $mediaItems
     */
    public function addMedia(Kamar $kamar, array $mediaItems, ?int $utamaIndex = null): void;

    /**
     * @param array<string> $mediaIds
     * @return array<string> Deleted file paths
     */
    public function deleteMediaByIds(Kamar $kamar, array $mediaIds): array;

    public function setMediaUtama(Kamar $kamar, string $mediaId): void;
}
