<?php

namespace App\Repositories\Interfaces;

use App\Models\Notifikasi;
use App\Models\PengaturanNotifikasi;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface NotifikasiRepositoryInterface extends BaseRepositoryInterface
{
    public function getNotifikasiForUser(User $user, array $filters = [], int $perPage = 15): LengthAwarePaginator;

    public function getUnreadForUser(User $user, int $limit = 5): Collection;

    public function countUnreadForUser(User $user): int;

    public function countByCategoryForUser(User $user): array;

    public function findByIdForUser(string $id, User $user): ?Notifikasi;

    public function markAsRead(string $id, User $user): bool;

    public function markAllAsRead(User $user, ?string $kategori = null): int;

    public function deleteForUser(string $id, User $user): bool;

    public function createForUsers(array $userIds, array $dataTemplate): int;

    public function getOrCreatePengaturan(User $user): PengaturanNotifikasi;

    public function updatePengaturan(User $user, array $data): PengaturanNotifikasi;

    public function getTenantUserIdsByOwner(User $owner, ?string $kostId = null): array;
}
