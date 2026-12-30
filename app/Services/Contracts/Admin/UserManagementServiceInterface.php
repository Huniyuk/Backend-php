<?php

namespace App\Services\Contracts\Admin;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;

interface UserManagementServiceInterface
{
    public function getUsers(array $filters = [], int $perPage = 10): LengthAwarePaginator;

    public function getTenants(User $actor, array $filters = [], int $perPage = 15): LengthAwarePaginator;

    public function getTenantDetail(User $actor, string $id): User;

    public function getUserCounters(): array;

    public function getUserDetail(string $id): User;

    public function createUser(array $data, ?UploadedFile $avatar = null): User;

    public function updateUser(string $id, array $data, ?UploadedFile $avatar = null): User;

    public function approveOwner(string $id, User $admin, bool $verifyKost = true): User;

    public function rejectOwner(string $id, User $admin, ?string $reason = null): User;

    public function deleteUser(string $id, User $currentUser): bool;
}
