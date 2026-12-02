<?php

namespace App\Repositories\Interfaces;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface UserManagementRepositoryInterface extends BaseRepositoryInterface
{
    public function getAllUsers(array $filters = [], int $perPage = 10): LengthAwarePaginator;

    public function getTenants(?string $ownerId = null, array $filters = [], int $perPage = 15): LengthAwarePaginator;

    public function findTenantDetail(string $id, ?string $ownerId = null): ?User;

    public function getUserCounters(): array;

    public function upsertOwnerKost(User $user, string $namaKost): void;
}
