<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TagihanSewaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $jatuhTempo = $this->jatuh_tempo;
        $isTerlewat = $jatuhTempo ? now()->greaterThan($jatuhTempo) : false;

        return [
            'id'            => $this->id,
            'nomor_tagihan' => $this->nomor_tagihan,
            'nomor_invoice' => $this->nomor_invoice,
            'kamar_id'      => $this->kamar_id,
            'kamar_nomor'   => $this->kamar_nomor,
            'kamar'         => $this->when($this->relationLoaded('kamar') && $this->kamar, fn () => [
                'id'                   => $this->kamar->kamar_id,
                'nama_kamar'           => $this->kamar->nama_kamar,
                'nomor_kamar'          => $this->kamar->nomor_kamar,
                'tipe_kamar'           => $this->kamar->tipe_kamar,
                'harga_sewa_per_bulan' => $this->kamar->harga_sewa_per_bulan,
            ]),
            'kost'          => $this->when($this->relationLoaded('kost') && $this->kost, fn () => [
                'kost_id'   => $this->kost->kost_id,
                'nama_kost' => $this->kost->nama_kost,
                'alamat'    => $this->kost->alamat,
            ]),
            'penghuni'      => $this->when($this->relationLoaded('user') && $this->user, fn () => [
                'id'           => $this->user->id,
                'name'         => $this->user->name,
                'email'        => $this->user->email,
                'phone_number' => $this->user->phone_number,
            ]),
            'periode_sewa'  => [
                'mulai'   => $this->periode_sewa_mulai?->format('Y-m-d'),
                'selesai' => $this->periode_sewa_selesai?->format('Y-m-d'),
            ],
            'jatuh_tempo'   => [
                'tanggal'     => $jatuhTempo?->toISOString(),
                'is_terlewat' => $isTerlewat,
            ],
            'rincian_biaya' => [
                'biaya_sewa'                => $this->biaya_sewa,
                'biaya_listrik_air'         => $this->biaya_listrik_air,
                'biaya_kebersihan_keamanan' => $this->biaya_kebersihan_keamanan,
                'diskon'                    => $this->diskon,
                'total_tagihan'             => $this->total_tagihan,
            ],
            'status'             => $this->status,
            'tanggal_bayar'      => $this->tanggal_bayar?->toISOString(),
            'auto_debit'         => (bool) $this->auto_debit,
            'catatan'            => $this->catatan,
            'whatsapp_link'      => app(\App\Services\Contracts\WhatsAppNotificationServiceInterface::class)->generateDeepLinkTagihan($this->resource),
            'wa_tracking'        => [
                'is_terkirim'       => !is_null($this->wa_terkirim_pada),
                'terkirim_hari_ini' => (bool) $this->wa_terkirim_hari_ini,
                'terakhir_dikirim'  => $this->wa_terkirim_pada?->toISOString(),
                'total_pengingat'   => (int) ($this->wa_terkirim_count ?? 0),
                'status_terakhir'   => $this->wa_terakhir_status,
                'label'             => $this->wa_terkirim_pada
                    ? ($this->wa_terkirim_hari_ini
                        ? 'Terkirim hari ini (' . $this->wa_terkirim_pada->format('H:i') . ' WIB)'
                        : 'Terkirim ' . $this->wa_terkirim_pada->format('d/m/Y H:i') . ' WIB')
                    : 'Belum pernah dikirim',
                'action_label'      => $this->wa_terkirim_pada
                    ? 'Kirim Pengingat Ulang (Follow-up)'
                    : 'Kirim Tagihan via WA',
            ],
            'transaksi_terakhir' => new TransaksiPembayaranResource($this->whenLoaded('transaksiTerbaru')),
            'created_at'         => $this->created_at?->toISOString(),
            'updated_at'         => $this->updated_at?->toISOString(),
        ];
    }
}
