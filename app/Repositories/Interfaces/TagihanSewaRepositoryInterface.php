<?php

namespace App\Repositories\Interfaces;

use App\Models\TagihanSewa;
use App\Models\TransaksiPembayaran;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface TagihanSewaRepositoryInterface extends BaseRepositoryInterface
{
    public function getTagihanAktifByUser(string $userId): ?TagihanSewa;

    public function findByNomorTagihan(string $nomorTagihan): ?TagihanSewa;

    public function findByInvoice(string $nomorInvoice): ?TagihanSewa;

    public function getRiwayatByUser(string $userId, array $filters = [], int $perPage = 10): LengthAwarePaginator;

    public function getStatistikByUser(string $userId): array;

    public function getRiwayatByOwner(string $ownerId, array $filters = [], int $perPage = 10): LengthAwarePaginator;

    public function getStatistikByOwner(string $ownerId): array;

    public function createTransaksi(array $data): TransaksiPembayaran;

    public function findTransaksiByOrderId(string $orderId): ?TransaksiPembayaran;

    public function findTransaksiByOrderIdForUpdate(string $orderId): ?TransaksiPembayaran;

    public function updateTransaksi(string $id, array $data): TransaksiPembayaran;

    public function getTagihanByOwner(string $ownerId, array $filters = [], int $perPage = 10): LengthAwarePaginator;

    public function getTagihanPerluPerpanjangan(int $daysAhead = 7): Collection;

    public function existsTagihanBerikutnya(string $userId, string $kostId, string $kamarNomor, mixed $periodeMulai): bool;

    public function getUnpaidBillsNeedingDailyWaReminder(): Collection;
}
