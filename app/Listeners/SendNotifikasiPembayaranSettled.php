<?php

namespace App\Listeners;

use App\Enums\KategoriNotifikasi;
use App\Enums\TipeBadgeNotifikasi;
use App\Events\TagihanPembayaranSettled;
use App\Services\Contracts\NotifikasiServiceInterface;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class SendNotifikasiPembayaranSettled implements ShouldQueue
{
    use InteractsWithQueue;

    public bool $afterCommit = true;

    public int $tries = 3;

    public int $backoff = 10;

    public function __construct(
        private readonly NotifikasiServiceInterface $notifikasiService
    ) {}

    public function handle(TagihanPembayaranSettled $event): void
    {
        $tagihan = $event->tagihan;
        $nomorInvoice = $event->nomorInvoice;

        try {
            if ($tagihan->user) {
                $this->notifikasiService->kirimNotifikasi($tagihan->user, [
                    'kategori'        => KategoriNotifikasi::TAGIHAN_PEMBAYARAN->value,
                    'tipe_badge'      => TipeBadgeNotifikasi::PEMBAYARAN_LUNAS->value,
                    'label_badge'     => 'PEMBAYARAN LUNAS',
                    'warna_badge'     => 'success',
                    'judul'           => 'Pembayaran Sewa ' . $tagihan->kamar_nomor . ' Terverifikasi',
                    'pesan'           => "Kwitansi digital resmi nomor #{$nomorInvoice} senilai Rp " . number_format($tagihan->total_tagihan, 0, ',', '.') . ' telah lunas dan siap diunduh untuk arsip Anda.',
                    'referensi_tipe'  => 'tagihan_sewa',
                    'referensi_id'    => $tagihan->id,
                    'referensi_nomor' => $nomorInvoice,
                    'pengirim_nama'   => 'Sistem HuniYuk',
                    'actions'         => [
                        [
                            'label'      => 'Unduh Kuitansi (PDF)',
                            'tipe'       => 'outline',
                            'action_key' => 'unduh_kuitansi',
                            'url'        => "/api/tenant/invoices/{$tagihan->id}/receipt",
                            'extra_info' => 'Ukuran: 164 KB',
                        ],
                    ],
                ]);
            }

            $ownerUser = $tagihan->kost?->user;
            if ($ownerUser) {
                $this->notifikasiService->kirimNotifikasi($ownerUser, [
                    'kategori'        => KategoriNotifikasi::KEUANGAN->value,
                    'tipe_badge'      => TipeBadgeNotifikasi::DANA_MASUK->value,
                    'label_badge'     => 'DANA MASUK',
                    'warna_badge'     => 'success',
                    'judul'           => "Pembayaran Sewa Diterima — {$tagihan->kamar_nomor}",
                    'pesan'           => 'Pembayaran sewa senilai Rp ' . number_format($tagihan->total_tagihan, 0, ',', '.') . " untuk {$tagihan->kamar_nomor} dari " . ($tagihan->user?->name ?? 'Penghuni') . ' telah berhasil diterima.',
                    'referensi_tipe'  => 'tagihan_sewa',
                    'referensi_id'    => $tagihan->id,
                    'referensi_nomor' => $nomorInvoice,
                    'pengirim_nama'   => 'Sistem Pembayaran HuniYuk',
                    'actions'         => [
                        [
                            'label'      => 'Detail Tagihan',
                            'tipe'       => 'primary',
                            'action_key' => 'detail_tagihan',
                            'url'        => "/api/owner/invoices/{$tagihan->id}",
                        ],
                    ],
                ]);
            }
        } catch (\Throwable) {
        }
    }
}
