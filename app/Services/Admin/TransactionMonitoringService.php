<?php

namespace App\Services\Admin;

use App\Enums\MetodePembayaran;
use App\Enums\StatusTransaksi;
use App\Models\TransaksiPembayaran;
use App\Services\Contracts\Admin\TransactionMonitoringServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class TransactionMonitoringService implements TransactionMonitoringServiceInterface
{
    protected const RELATIONS = [
        'tagihan.kost.user',
        'tagihan.user',
        'tagihan.kamar',
    ];

    public function getTransactions(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $perPage = min(max($perPage, 1), 100);
        $query = TransaksiPembayaran::query()->with(self::RELATIONS);

        $this->applyFilters($query, $filters);

        return $query->latest('created_at')->paginate($perPage);
    }

    public function getSummary(array $filters = []): array
    {
        $baseQuery = TransaksiPembayaran::query();
        $this->applyFilters($baseQuery, array_diff_key($filters, array_flip(['status', 'status_transaksi'])));

        $settlementQuery = (clone $baseQuery)->where('status_transaksi', StatusTransaksi::SETTLEMENT->value);
        $pendingQuery = (clone $baseQuery)->where('status_transaksi', StatusTransaksi::PENDING->value);

        return [
            'total_transaksi'          => (clone $baseQuery)->count(),
            'settlement_count'         => (clone $settlementQuery)->count(),
            'total_nominal_settlement' => (int) (clone $settlementQuery)->sum('nominal'),
            'pending_count'            => (clone $pendingQuery)->count(),
            'total_nominal_pending'    => (int) (clone $pendingQuery)->sum('nominal'),
            'expired_count'            => (clone $baseQuery)->where('status_transaksi', StatusTransaksi::EXPIRE->value)->count(),
            'cancelled_count'          => (clone $baseQuery)->whereIn('status_transaksi', [
                StatusTransaksi::CANCEL->value,
                StatusTransaksi::DENY->value,
            ])->count(),
        ];
    }

    public function getDetail(string $id): TransaksiPembayaran
    {
        $transaksi = TransaksiPembayaran::query()
            ->with(self::RELATIONS)
            ->where('id', $id)
            ->orWhere('order_id', $id)
            ->first();

        if (!$transaksi) {
            throw new NotFoundHttpException('Data transaksi pembayaran tidak ditemukan.');
        }

        return $transaksi;
    }

    protected function applyFilters(Builder $query, array $filters): void
    {
        $status = $filters['status'] ?? $filters['status_transaksi'] ?? null;
        if (!empty($status) && $status !== 'semua') {
            $query->where('status_transaksi', $status);
        }

        if (!empty($filters['metode_pembayaran']) && $filters['metode_pembayaran'] !== 'semua') {
            $query->where('metode_pembayaran', $filters['metode_pembayaran']);
        }

        if (!empty($filters['kost_id'])) {
            $query->whereHas('tagihan', fn (Builder $q) => $q->where('kost_id', $filters['kost_id']));
        }

        if (!empty($filters['tanggal_mulai'])) {
            $query->whereDate('created_at', '>=', $filters['tanggal_mulai']);
        }

        if (!empty($filters['tanggal_selesai'])) {
            $query->whereDate('created_at', '<=', $filters['tanggal_selesai']);
        }

        if (!empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $lowerSearch = mb_strtolower($search);
            $matchingMethods = array_values(array_map(
                static fn (MetodePembayaran $m): string => $m->value,
                array_filter(
                    MetodePembayaran::cases(),
                    static fn (MetodePembayaran $m): bool => str_contains(mb_strtolower($m->label()), $lowerSearch)
                        || str_contains(mb_strtolower($m->value), $lowerSearch)
                )
            ));

            $query->where(function (Builder $q) use ($search, $matchingMethods): void {
                $q->where('order_id', 'like', "%{$search}%")
                    ->orWhere('nomor_va', 'like', "%{$search}%")
                    ->orWhere('metode_pembayaran', 'like', "%{$search}%")
                    ->orWhere('bank', 'like', "%{$search}%")
                    ->orWhere('tipe_pembayaran', 'like', "%{$search}%")
                    ->when($matchingMethods !== [], fn (Builder $mq) => $mq->orWhereIn('metode_pembayaran', $matchingMethods))
                    ->orWhereHas('tagihan', function (Builder $tq) use ($search): void {
                        $tq->where('nomor_tagihan', 'like', "%{$search}%")
                            ->orWhere('nomor_invoice', 'like', "%{$search}%")
                            ->orWhere('kamar_nomor', 'like', "%{$search}%")
                            ->orWhereHas('user', function (Builder $uq) use ($search): void {
                                $uq->where('name', 'like', "%{$search}%")
                                    ->orWhere('email', 'like', "%{$search}%");
                            })
                            ->orWhereHas('kost', fn (Builder $kq) => $kq->where('nama_kost', 'like', "%{$search}%"));
                    });
            });
        }
    }
}
