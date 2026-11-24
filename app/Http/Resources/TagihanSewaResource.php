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
            'kamar_nomor'   => $this->kamar_nomor,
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
            'transaksi_terakhir' => new TransaksiPembayaranResource($this->whenLoaded('transaksiTerbaru')),
            'created_at'         => $this->created_at?->toISOString(),
            'updated_at'         => $this->updated_at?->toISOString(),
        ];
    }
}
