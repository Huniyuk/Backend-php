<?php

namespace App\Policies;

use App\Enums\RoleName;
use App\Models\Informasi;
use App\Models\User;

class InformasiPolicy
{
    public function create(User $user): bool
    {
        return $user->hasAnyRole([RoleName::ADMIN->value, RoleName::OWNER_KOS->value]);
    }

    public function update(User $user, Informasi $informasi): bool
    {
        return $user->hasAnyRole([RoleName::ADMIN->value, RoleName::OWNER_KOS->value]);
    }

    public function delete(User $user, Informasi $informasi): bool
    {
        return $user->hasAnyRole([RoleName::ADMIN->value, RoleName::OWNER_KOS->value]);
    }
}
