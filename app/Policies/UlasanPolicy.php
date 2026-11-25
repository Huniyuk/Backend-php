<?php

namespace App\Policies;

use App\Enums\RoleName;
use App\Models\Ulasan;
use App\Models\User;

class UlasanPolicy
{
    public function update(User $user, Ulasan $ulasan): bool
    {
        return $user->hasRole(RoleName::ADMIN->value) || $ulasan->kost_users_id === $user->id;
    }

    public function delete(User $user, Ulasan $ulasan): bool
    {
        return $user->hasRole(RoleName::ADMIN->value) || $ulasan->kost_users_id === $user->id;
    }
}
