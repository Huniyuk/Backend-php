<?php

namespace App\Policies;

use App\Enums\RoleName;
use App\Models\TagihanSewa;
use App\Models\User;

class TagihanSewaPolicy
{
    public function view(User $user, TagihanSewa $tagihan): bool
    {
        if ($user->hasRole(RoleName::ADMIN->value) || $tagihan->user_id === $user->id) {
            return true;
        }

        return $user->hasRole(RoleName::OWNER_KOS->value)
            && $tagihan->kost !== null
            && $tagihan->kost->user_id === $user->id;
    }

    public function checkout(User $user, TagihanSewa $tagihan): bool
    {
        return $tagihan->user_id === $user->id;
    }

    public function toggleAutoDebit(User $user, TagihanSewa $tagihan): bool
    {
        return $tagihan->user_id === $user->id;
    }

    public function sendWhatsApp(User $user, TagihanSewa $tagihan): bool
    {
        if ($user->hasRole(RoleName::ADMIN->value)) {
            return true;
        }

        return $user->hasRole(RoleName::OWNER_KOS->value)
            && $tagihan->kost !== null
            && $tagihan->kost->user_id === $user->id;
    }
}
