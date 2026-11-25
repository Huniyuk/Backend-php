<?php

namespace App\Services\Contracts;

use App\Models\Kost;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface KostServiceInterface
{
    public function tambahKost(User $user, array $data): Kost;

    public function lihatSemua(int $perPage = 15): LengthAwarePaginator;

    public function lihatKost(string $id): Kost;

    public function ubahKost(User $user, array $data): Kost;

    public function hapusKost(User $user, string $id): bool;

    public function filterKost(array $filters, int $perPage = 10): LengthAwarePaginator;
}
