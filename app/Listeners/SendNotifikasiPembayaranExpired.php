<?php

namespace App\Listeners;

use App\Enums\KategoriNotifikasi;
use App\Enums\TipeBadgeNotifikasi;
use App\Events\TagihanPembayaranExpired;
use App\Services\Contracts\NotifikasiServiceInterface;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class SendNotifikasiPembayaranExpired implements ShouldQueue
{
    use InteractsWithQueue;

    public bool $afterCommit = true;

    public int $tries = 3;

    public int $backoff = 10;

    public function __construct(
        private readonly NotifikasiServiceInterface $notifikasiService
    ) {}

    public function handle(TagihanPembayaranExpired $event): void
    {
        $tagihan = $event->tagihan;

        if (!$tagihan->user) {
            return;
        }

        try {
            $this->notifikasiService->kirimNotifikasi($tagihan->user, [
                'kategori'        => KategoriNotifikasi::TAGIHAN_PEMBAYARAN->value,
                'tipe_badge'      => TipeBadgeNotifikasi::PEMBAYARAN_EXPIRED->value,
                'label_badge'     => 'KADALUARSA',
                'warna_badge'     => 'danger',
                'judul'           => 'Pembayaran Tagihan Kadaluarsa',
                'pesan'           => "Batas waktu pembayaran tagihan sewa untuk {$tagihan->kamar_nomor} telah berakhir. Silakan checkout ulang untuk membuat kode pembayaran baru.",
                'referensi_tipe'  => 'tagihan_sewa',
                'referensi_id'    => $tagihan->id,
                'referensi_nomor' => $tagihan->nomor_tagihan,
                'pengirim_nama'   => 'Sistem Pembayaran HuniYuk',
                'actions'         => [
                    [
                        'label'      => 'Bayar Ulang',
                        'tipe'       => 'primary',
                        'action_key' => 'bayar_sekarang',
                        'url'        => "/api/tenant/invoices/{$tagihan->id}/checkout",
                    ],
                ],
            ]);
        } catch (\Throwable) {
        }
    }
}
