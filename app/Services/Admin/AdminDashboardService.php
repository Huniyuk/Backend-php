<?php

namespace App\Services\Admin;

use App\Repositories\Interfaces\AdminDashboardRepositoryInterface;
use App\Services\Contracts\Admin\AdminDashboardServiceInterface;

class AdminDashboardService implements AdminDashboardServiceInterface
{
    protected const PLATFORM_FEE_PERCENT = 3;

    public function __construct(
        protected AdminDashboardRepositoryInterface $dashboardRepository
    ) {}

    public function getSummary(): array
    {
        $kemitraan = $this->dashboardRepository->getPermintaanKemitraanStats();
        $pengguna = $this->dashboardRepository->getPenggunaAktifStats();
        $transaksi = $this->dashboardRepository->getVolumeTransaksiStats();

        $volumeBulanIni = $transaksi['total_volume_bulan_ini'];
        $feePlatform = (int) round($volumeBulanIni * self::PLATFORM_FEE_PERCENT / 100);

        return [
            'permintaan_kemitraan' => array_merge($kemitraan, [
                'keterangan' => 'Kos & Owner baru menunggu verifikasi dokumen dan legalitas',
            ]),
            'total_pengguna_aktif' => $pengguna,
            'volume_transaksi'     => [
                'periode'                     => 'bulan_berjalan',
                'bulan_label'                 => 'Bulan Berjalan',
                'total_volume'                => $volumeBulanIni,
                'total_volume_formatted'      => $this->formatRupiahSingkat($volumeBulanIni),
                'fee_platform_persen'         => self::PLATFORM_FEE_PERCENT,
                'fee_platform'                => $feePlatform,
                'fee_platform_formatted'      => $this->formatRupiahSingkat($feePlatform),
                'total_transaksi_aman'        => $transaksi['total_transaksi_aman'],
                'total_volume_keseluruhan'    => $transaksi['total_volume_keseluruhan'],
                'total_transaksi_keseluruhan' => $transaksi['total_transaksi_keseluruhan'],
            ],
        ];
    }

    protected function formatRupiahSingkat(int $nominal): string
    {
        if ($nominal >= 1_000_000_000) {
            $nilai = rtrim(rtrim(number_format($nominal / 1_000_000_000, 2, ',', '.'), '0'), ',');

            return "Rp {$nilai} Miliar";
        }

        if ($nominal >= 1_000_000) {
            $nilai = rtrim(rtrim(number_format($nominal / 1_000_000, 1, ',', '.'), '0'), ',');

            return "Rp {$nilai} Jt";
        }

        return 'Rp ' . number_format($nominal, 0, ',', '.');
    }
}
