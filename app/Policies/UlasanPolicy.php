<?php

namespace App\Policies;

use App\Enums\RoleName;
use App\Models\Ulasan;
use App\Models\User;

class UlasanPolicy
{
    /** Ulasan hanya bisa diubah/dihapus dalam 5 menit setelah dibuat. */
    public const EDIT_WINDOW_MINUTES = 5;

    public function update(User $user, Ulasan $ulasan): bool
    {
        return $user->hasRole(RoleName::ADMIN->value)
            || ($ulasan->kost_users_id === $user->id && $this->withinEditWindow($ulasan));
    }

    public function delete(User $user, Ulasan $ulasan): bool
    {
        return $user->hasRole(RoleName::ADMIN->value)
            || ($ulasan->kost_users_id === $user->id && $this->withinEditWindow($ulasan));
    }

    private function withinEditWindow(Ulasan $ulasan): bool
    {
        return $ulasan->created_at !== null
            && $ulasan->created_at->greaterThan(now()->subMinutes(self::EDIT_WINDOW_MINUTES));
    }
}
