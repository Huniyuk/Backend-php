<?php

namespace App\Repositories\Interfaces;

use App\Models\User;

interface AuthRepositoryInterface extends BaseRepositoryInterface
{
    public function findByEmail(string $email): ?User;

    public function upsertOwnerKost(User $user, string $namaKost): void;

    public function revokeAllTokens(User $user): void;
}
