<?php

namespace App\Listeners;

use App\Enums\KategoriNotifikasi;
use App\Enums\StatusLaporanKerusakan;
use App\Enums\TipeBadgeNotifikasi;
use App\Events\LaporanKerusakanStatusUpdated;
use App\Services\Contracts\NotifikasiServiceInterface;

class SendNotifikasiLaporanStatusUpdated
{
    public function __construct(
        private readonly NotifikasiServiceInterface $notifikasiService
    ) {}

    public function handle(LaporanKerusakanStatusUpdated $event): void
    {
        $laporan = $event->laporan;
        $pelapor = $laporan->user;

        if (!$pelapor || $laporan->status !== StatusLaporanKerusakan::DALAM_PROSES->value) {
            return;
        }

        try {
            $nomorTiket = $laporan->nomor_tiket ? "#{$laporan->nomor_tiket}" : "#TKT-{$laporan->id}";

            $this->notifikasiService->kirimNotifikasi($pelapor, [
                'kategori'        => KategoriNotifikasi::LAPORAN_KELUHAN->value,
                'tipe_badge'      => TipeBadgeNotifikasi::DALAM_PENGERJAAN->value,
                'label_badge'     => 'DALAM PENGERJAAN',
                'warna_badge'     => 'warning',
                'judul'           => "Laporan Kerusakan {$laporan->judul} Sedang Ditangani",
                'pesan'           => 'Teknisi telah ditugaskan oleh pengelola untuk pengecekan dan perbaikan unit kamar Anda.',
                'referensi_tipe'  => 'laporan_kerusakan',
                'referensi_id'    => $laporan->id,
                'referensi_nomor' => $nomorTiket,
                'pengirim_nama'   => $event->staff?->name ?? 'Pengelola Kos',
                'actions'         => [
                    [
                        'label'      => "Detail Tiket {$nomorTiket}",
                        'tipe'       => 'secondary',
                        'action_key' => 'detail_tiket',
                        'url'        => "/api/tenant/damage-reports/{$laporan->id}",
                    ],
                    [
                        'label'      => 'Hubungi Teknisi',
                        'tipe'       => 'primary',
                        'action_key' => 'hubungi_teknisi',
                        'url'        => null,
                    ],
                ],
            ]);
        } catch (\Throwable) {
        }
    }
}
