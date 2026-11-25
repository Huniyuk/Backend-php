<?php

namespace App\Listeners;

use App\Enums\KategoriNotifikasi;
use App\Enums\TipeBadgeNotifikasi;
use App\Events\TagihanSewaCreated;
use App\Services\Contracts\NotifikasiServiceInterface;

class SendNotifikasiTagihanCreated
{
    public function __construct(
        private readonly NotifikasiServiceInterface $notifikasiService
    ) {}

    public function handle(TagihanSewaCreated $event): void
    {
        $tagihan = $event->tagihan;
        $userPenghuni = $tagihan->user;

        if (!$userPenghuni) {
            return;
        }

        try {
            $this->notifikasiService->kirimNotifikasi($userPenghuni, [
                'kategori'        => KategoriNotifikasi::TAGIHAN_PEMBAYARAN->value,
                'tipe_badge'      => TipeBadgeNotifikasi::JATUH_TEMPO->value,
                'label_badge'     => 'JATUH TEMPO',
                'warna_badge'     => 'danger',
                'judul'           => 'Tagihan Sewa ' . $tagihan->kamar_nomor . ' Telah Terbit',
                'pesan'           => 'Tagihan sewa untuk ' . $tagihan->kamar_nomor . ' sebesar Rp ' . number_format($tagihan->total_tagihan, 0, ',', '.') . ' jatuh tempo pada tanggal ' . $tagihan->jatuh_tempo->format('d M Y') . '. Segera lakukan pembayaran untuk menghindari denda keterlambatan.',
                'referensi_tipe'  => 'tagihan_sewa',
                'referensi_id'    => $tagihan->id,
                'referensi_nomor' => $tagihan->nomor_tagihan,
                'pengirim_nama'   => $event->issuer?->name ?? 'Pengelola Kos',
                'actions'         => [
                    [
                        'label'      => 'Bayar Sekarang',
                        'tipe'       => 'primary',
                        'action_key' => 'bayar_sekarang',
                        'url'        => "/api/tenant/invoices/{$tagihan->id}/checkout",
                    ],
                    [
                        'label'      => 'Lihat Rincian Tagihan',
                        'tipe'       => 'link',
                        'action_key' => 'lihat_tagihan',
                        'url'        => "/api/tenant/invoices/{$tagihan->id}",
                    ],
                ],
            ]);
        } catch (\Throwable) {
        }
    }
}
