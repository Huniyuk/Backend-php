<?php

namespace App\Repositories\Contracts\Admin;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface UserManagementRepositoryInterface
{
    public function getAllUsers(array $filters = [], int $perPage = 10): LengthAwarePaginator;

    public function findById(string $id): ?User;

    public function createUser(array $data): User;

    public function updateUser(User $user, array $data): User;

    public function deleteUser(User $user): bool;
}
