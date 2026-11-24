<?php

namespace App\Services\Contracts;

use App\Models\TagihanSewa;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface TagihanSewaServiceInterface
{
    public function getTagihanAktif(User $user): ?TagihanSewa;

    public function getDetailTagihan(string $id, User $currentUser): TagihanSewa;

    public function checkout(string $id, User $user, string $metode): array;

    public function cekStatusPembayaran(string $id, User $user): TagihanSewa;

    public function getRiwayat(User $user, array $filters = [], int $perPage = 10): array;

    public function toggleAutoDebit(string $id, User $user, bool $status): TagihanSewa;

    public function handleWebhook(array $payload): array;

    public function buatTagihan(User $owner, array $data): TagihanSewa;

    public function getTagihanOwner(User $owner, array $filters = [], int $perPage = 10): LengthAwarePaginator;

    public function generateTagihanBerkala(int $daysAhead = 7): array;
}
