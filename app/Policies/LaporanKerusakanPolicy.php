<?php

namespace App\Policies;

use App\Enums\RoleName;
use App\Models\LaporanKerusakan;
use App\Models\User;

class LaporanKerusakanPolicy
{
    public function view(User $user, LaporanKerusakan $laporan): bool
    {
        if ($user->hasRole(RoleName::ADMIN->value) || $laporan->user_id === $user->id) {
            return true;
        }

        return $user->hasRole(RoleName::OWNER_KOS->value)
            && $laporan->kost !== null
            && $laporan->kost->user_id === $user->id;
    }

    public function update(User $user, LaporanKerusakan $laporan): bool
    {
        return $laporan->user_id === $user->id;
    }

    public function delete(User $user, LaporanKerusakan $laporan): bool
    {
        return $laporan->user_id === $user->id;
    }

    public function updateStatus(User $user, LaporanKerusakan $laporan): bool
    {
        return $user->hasRole(RoleName::OWNER_KOS->value)
            && $laporan->kost !== null
            && $laporan->kost->user_id === $user->id;
    }
}
