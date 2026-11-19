<?php

namespace App\Repositories\Implementasi\Admin;

use App\Models\User;
use App\Repositories\Contracts\Admin\UserManagementRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class UserManagementRepository implements UserManagementRepositoryInterface
{
    public function getAllUsers(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $query = User::with(['roles', 'kost'])->latest();

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone_number', 'like', "%{$search}%");
            });
        }

        if (! empty($filters['role'])) {
            $role = $filters['role'];
            $query->whereHas('roles', function ($q) use ($role) {
                $q->where('name', $role);
            });
        }

        return $query->paginate($perPage);
    }

    public function findById(string $id): ?User
    {
        return User::with(['roles', 'kost'])->find($id);
    }

    public function createUser(array $data): User
    {
        return User::create($data);
    }

    public function updateUser(User $user, array $data): User
    {
        $user->update($data);

        return $user->fresh(['roles', 'kost']);
    }

    public function deleteUser(User $user): bool
    {
        return (bool) $user->delete();
    }
}
