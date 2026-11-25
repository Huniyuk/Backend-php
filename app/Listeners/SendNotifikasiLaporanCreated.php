<?php

namespace App\Listeners;

use App\Enums\KategoriNotifikasi;
use App\Enums\TipeBadgeNotifikasi;
use App\Events\LaporanKerusakanCreated;
use App\Services\Contracts\NotifikasiServiceInterface;

class SendNotifikasiLaporanCreated
{
    public function __construct(
        private readonly NotifikasiServiceInterface $notifikasiService
    ) {}

    public function handle(LaporanKerusakanCreated $event): void
    {
        $laporan = $event->laporan;
        $owner = $laporan->kost?->user;

        if (!$owner) {
            return;
        }

        try {
            $nomorTiket = $laporan->nomor_tiket ? "#{$laporan->nomor_tiket}" : "#TKT-{$laporan->id}";

            $this->notifikasiService->kirimNotifikasi($owner, [
                'kategori'        => KategoriNotifikasi::PENGHUNI->value,
                'tipe_badge'      => TipeBadgeNotifikasi::LAPORAN_BARU->value,
                'label_badge'     => 'LAPORAN BARU',
                'warna_badge'     => 'warning',
                'judul'           => "Laporan Kerusakan Baru dari Kamar {$laporan->kamar_nomor}",
                'pesan'           => "Penghuni {$laporan->user?->name} melaporkan: {$laporan->judul} ({$nomorTiket}).",
                'referensi_tipe'  => 'laporan_kerusakan',
                'referensi_id'    => $laporan->id,
                'referensi_nomor' => $nomorTiket,
                'pengirim_nama'   => $laporan->user?->name ?? 'Penghuni Kos',
                'actions'         => [
                    [
                        'label'      => 'Tinjau Laporan',
                        'tipe'       => 'primary',
                        'action_key' => 'tinjau_laporan',
                        'url'        => "/api/owner/damage-reports/{$laporan->id}",
                    ],
                ],
            ]);
        } catch (\Throwable) {
        }
    }
}
