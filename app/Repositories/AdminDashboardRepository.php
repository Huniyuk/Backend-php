<?php

namespace App\Repositories;

use App\Enums\StatusTagihan;
use App\Models\Kost;
use App\Models\TagihanSewa;
use App\Repositories\Interfaces\AdminDashboardRepositoryInterface;
use App\Repositories\Interfaces\UserManagementRepositoryInterface;

class AdminDashboardRepository implements AdminDashboardRepositoryInterface
{
    public function __construct(
        protected Kost $kostModel,
        protected TagihanSewa $tagihanModel,
        protected UserManagementRepositoryInterface $userRepository
    ) {}

    public function getPermintaanKemitraanStats(): array
    {
        $statusCounts = $this->kostModel->newQuery()
            ->selectRaw("LOWER(COALESCE(status_verifikasi, 'pending')) as status_key, COUNT(*) as total")
            ->groupByRaw("LOWER(COALESCE(status_verifikasi, 'pending'))")
            ->pluck('total', 'status_key')
            ->map(fn (mixed $val): int => (int) $val)
            ->all();

        $pending = ($statusCounts['pending'] ?? 0)
            + ($statusCounts['menunggu'] ?? 0)
            + ($statusCounts['menunggu_verifikasi'] ?? 0);
        $revisi = ($statusCounts['revisi'] ?? 0)
            + ($statusCounts['perlu_revisi'] ?? 0);
        $ditolak = $statusCounts['ditolak'] ?? 0;
        $terverifikasi = ($statusCounts['terverifikasi'] ?? 0)
            + ($statusCounts['disetujui'] ?? 0)
            + ($statusCounts['aktif'] ?? 0);
        $totalKost = array_sum($statusCounts);

        return [
            'total_pengajuan'    => $pending + $revisi,
            'perlu_review_cepat' => $pending,
            'status_breakdown'   => [
                'pending'       => $pending,
                'revisi'        => $revisi,
                'ditolak'       => $ditolak,
                'terverifikasi' => $terverifikasi,
            ],
            'total_kost'         => $totalKost,
        ];
    }

    public function getPenggunaAktifStats(): array
    {
        return $this->userRepository->getUserCounters();
    }

    public function getVolumeTransaksiStats(): array
    {
        $startOfMonth = now()->startOfMonth();
        $endOfMonth = now()->endOfMonth();

        $lunasQuery = $this->tagihanModel->newQuery()
            ->where('status', StatusTagihan::LUNAS->value);

        $bulanIniQuery = (clone $lunasQuery)->where(function ($q) use ($startOfMonth, $endOfMonth) {
            $q->whereBetween('tanggal_bayar', [$startOfMonth, $endOfMonth])
                ->orWhere(function ($sub) use ($startOfMonth, $endOfMonth) {
                    $sub->whereNull('tanggal_bayar')
                        ->whereBetween('updated_at', [$startOfMonth, $endOfMonth]);
                });
        });

        return [
            'total_volume_bulan_ini'        => (int) (clone $bulanIniQuery)->sum('total_tagihan'),
            'total_transaksi_aman'          => (int) (clone $bulanIniQuery)->count(),
            'total_volume_keseluruhan'      => (int) (clone $lunasQuery)->sum('total_tagihan'),
            'total_transaksi_keseluruhan'   => (int) (clone $lunasQuery)->count(),
        ];
    }
}
