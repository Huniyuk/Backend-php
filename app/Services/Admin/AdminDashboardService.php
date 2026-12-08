<?php

namespace App\Services\Admin;

use App\Enums\StatusLaporanKerusakan;
use App\Enums\StatusTagihan;
use App\Models\Kamar;
use App\Models\Kost;
use App\Models\LaporanKerusakan;
use App\Models\TagihanSewa;
use App\Repositories\Interfaces\UserManagementRepositoryInterface;
use App\Services\Contracts\Admin\AdminDashboardServiceInterface;

class AdminDashboardService implements AdminDashboardServiceInterface
{
    public function __construct(
        protected UserManagementRepositoryInterface $userRepository
    ) {}

    public function getDashboardSummary(int $limit = 10): array
    {
        $limit = min(max($limit, 1), 50);

        $lunasQuery = TagihanSewa::query()->where('status', StatusTagihan::LUNAS->value);
        $totalLunas = (clone $lunasQuery)->count();
        $totalNominalLunas = (int) (clone $lunasQuery)->sum('total_tagihan');
        $rataRataTransaksi = $totalLunas > 0 ? (int) round($totalNominalLunas / $totalLunas) : 0;

        $menungguQuery = TagihanSewa::query()
            ->whereIn('status', [
                StatusTagihan::MENUNGGU_PEMBAYARAN->value,
                StatusTagihan::SEDANG_DIPROSES->value,
            ]);
        $menungguPembayaran = (clone $menungguQuery)->count();
        $totalNominalMenunggu = (int) (clone $menungguQuery)->sum('total_tagihan');
        $totalTransaksi = TagihanSewa::query()->count();

        $transaksiTerbaru = (clone $lunasQuery)
            ->with(['kost', 'user', 'transaksiTerbaru'])
            ->latest('tanggal_bayar')
            ->latest('created_at')
            ->limit($limit)
            ->get();

        $totalKost = Kost::query()->count();
        $kostPending = Kost::query()->whereIn('status_verifikasi', ['pending', 'menunggu', 'menunggu_verifikasi'])->count();
        $kostTerverifikasi = Kost::query()->whereIn('status_verifikasi', ['terverifikasi', 'disetujui', 'approved', 'verified'])->count();
        $kostRevisi = Kost::query()->whereIn('status_verifikasi', ['revisi', 'perlu_revisi'])->count();
        $kostDitolakMurni = Kost::query()->where('status_verifikasi', 'ditolak')->count();
        $kostDitolak = Kost::query()->whereIn('status_verifikasi', ['ditolak', 'revisi', 'perlu_revisi'])->count();

        $totalKamar = (int) Kamar::query()->sum('jumlah_unit');
        $kamarTersedia = (int) Kamar::query()->where('status_kamar', 'tersedia')->sum('sisa_unit');

        $laporanMenunggu = LaporanKerusakan::query()->where('status', StatusLaporanKerusakan::MENUNGGU->value)->count();
        $laporanProses = LaporanKerusakan::query()->where('status', StatusLaporanKerusakan::DALAM_PROSES->value)->count();
        $laporanSelesai = LaporanKerusakan::query()->where('status', StatusLaporanKerusakan::SELESAI->value)->count();

        return [
            'ringkasan_transaksi' => [
                'total_transaksi'        => $totalTransaksi,
                'total_transaksi_lunas'  => $totalLunas,
                'total_nominal_lunas'    => $totalNominalLunas,
                'rata_rata_transaksi'    => $rataRataTransaksi,
                'menunggu_pembayaran'    => $menungguPembayaran,
                'total_nominal_menunggu' => $totalNominalMenunggu,
            ],
            'ringkasan_properti' => [
                'total_kost'        => $totalKost,
                'menunggu_kurasi'   => $kostPending,
                'terverifikasi'     => $kostTerverifikasi,
                'perlu_revisi'      => $kostRevisi,
                'ditolak_murni'     => $kostDitolakMurni,
                'ditolak'           => $kostDitolak,
                'total_kamar'       => $totalKamar,
                'kamar_tersedia'    => $kamarTersedia,
            ],
            'ringkasan_pengguna' => $this->userRepository->getUserCounters(),
            'ringkasan_laporan' => [
                'menunggu'        => $laporanMenunggu,
                'dalam_proses'    => $laporanProses,
                'selesai'         => $laporanSelesai,
                'total_aktif'     => $laporanMenunggu + $laporanProses,
            ],
            'transaksi_terbaru' => $transaksiTerbaru,
        ];
    }
}
