<?php

namespace App\Repositories\Contracts;

use App\Models\TagihanSewa;
use App\Models\TransaksiPembayaran;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface TagihanSewaRepositoryInterface
{
    public function getTagihanAktifByUser(string $userId): ?TagihanSewa;

    public function findById(string $id): ?TagihanSewa;

    public function findByNomorTagihan(string $nomorTagihan): ?TagihanSewa;

    public function findByInvoice(string $nomorInvoice): ?TagihanSewa;

    public function getRiwayatByUser(string $userId, array $filters = [], int $perPage = 10): LengthAwarePaginator;

    public function getStatistikByUser(string $userId): array;

    public function create(array $data): TagihanSewa;

    public function update(string $id, array $data): TagihanSewa;

    public function createTransaksi(array $data): TransaksiPembayaran;

    public function findTransaksiByOrderId(string $orderId): ?TransaksiPembayaran;

    public function updateTransaksi(string $id, array $data): TransaksiPembayaran;

    public function getTagihanByOwner(string $ownerId, array $filters = [], int $perPage = 10): LengthAwarePaginator;

    public function getTagihanPerluPerpanjangan(int $daysAhead = 7): \Illuminate\Database\Eloquent\Collection;

    public function existsTagihanBerikutnya(string $userId, string $kostId, string $kamarNomor, $periodeMulai): bool;
}
