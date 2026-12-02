<?php

namespace App\Services\Contracts;

use App\Models\KostUser;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ReservasiServiceInterface
{
    public function ajukanSewa(User $tenant, string $kostId, array $data): KostUser;

    public function ubahStatusReservasi(User $actor, string $idOrKostId, array $data): KostUser;

    public function lihatReservasiOwner(User $owner, array $filters = [], int $perPage = 15): LengthAwarePaginator;

    public function lihatReservasiTenant(User $tenant, array $filters = [], int $perPage = 15): LengthAwarePaginator;

    public function lihatDetailReservasiTenant(User $tenant, string $id): KostUser;
}
