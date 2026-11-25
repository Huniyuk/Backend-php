<?php

namespace App\Services\Contracts;

use App\Models\Ulasan;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface UlasanServiceInterface
{
    public function tambahUlasan(User $user, array $data): Ulasan;

    public function lihatSemuaUlasan(int $perPage = 10): LengthAwarePaginator;

    public function updateUlasan(User $user, string $id, array $data): Ulasan;

    public function hapusUlasan(User $user, string $id): bool;
}
