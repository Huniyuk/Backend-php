<?php

namespace App\Repositories;

use App\Models\User;
use App\Repositories\Interfaces\AuthRepositoryInterface;

class AuthRepository extends BaseRepository implements AuthRepositoryInterface
{
    public function __construct(User $model)
    {
        parent::__construct($model);
    }

    public function findByEmail(string $email): ?User
    {
        return $this->model->newQuery()
            ->with('roles')
            ->where('email', $email)
            ->first();
    }

    public function upsertOwnerKost(User $user, string $namaKost): void
    {
        if ($user->kost) {
            $user->kost->update(['nama_kost' => $namaKost]);
            return;
        }

        $user->kost()->create(['nama_kost' => $namaKost]);
    }

    public function revokeAllTokens(User $user): void
    {
        $user->tokens()->delete();
    }
}
