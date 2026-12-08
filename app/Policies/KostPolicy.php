<?php

namespace App\Policies;

use App\Enums\RoleName;
use App\Models\Kost;
use App\Models\User;

class KostPolicy
{
    public function view(User $user, Kost $kost): bool
    {
        return true;
    }

    public function viewOwned(User $user, Kost $kost): bool
    {
        if ($user->hasRole(RoleName::ADMIN->value)) {
            return true;
        }

        return $user->hasRole(RoleName::OWNER_KOS->value) && $kost->isOwnedBy($user);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole([RoleName::ADMIN->value, RoleName::OWNER_KOS->value]);
    }

    public function update(User $user, Kost $kost): bool
    {
        return $this->viewOwned($user, $kost);
    }

    public function delete(User $user, Kost $kost): bool
    {
        return $this->update($user, $kost);
    }
}
