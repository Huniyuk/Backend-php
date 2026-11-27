<?php

namespace App\Policies;

use App\Enums\RoleName;
use App\Models\Kamar;
use App\Models\Kost;
use App\Models\User;

class KamarPolicy
{
    public function view(?User $user, Kamar $kamar): bool
    {
        return true;
    }

    public function create(User $user, Kost $kost): bool
    {
        if ($user->hasRole(RoleName::ADMIN->value)) {
            return true;
        }

        return $user->hasRole(RoleName::OWNER_KOS->value) && $kost->user_id === $user->id;
    }

    public function update(User $user, Kamar $kamar): bool
    {
        if ($user->hasRole(RoleName::ADMIN->value)) {
            return true;
        }

        return $user->hasRole(RoleName::OWNER_KOS->value) && $kamar->kost?->user_id === $user->id;
    }

    public function delete(User $user, Kamar $kamar): bool
    {
        return $this->update($user, $kamar);
    }
}
