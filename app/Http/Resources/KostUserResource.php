<?php

namespace App\Http\Resources;

use App\Enums\StatusTagihan;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class KostUserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $statusTagihan = $this->tagihan?->status;

        return [
            'id'                => $this->id,
            'user_id'           => $this->user_id,
            'kost_id'           => $this->kost_id,
            'kamar_id'          => $this->kamar_id,
            'tagihan_id'        => $this->tagihan_id,
            'tanggal_masuk'     => $this->tanggal_masuk,
            'durasi_bulan'      => $this->durasi_bulan,
            'jumlah_penghuni'   => $this->jumlah_penghuni ?? 1,
            'nama_penghuni'     => $this->nama_penghuni,
            'tanggal_keluar'    => $this->tanggal_keluar,
            'total_harga'       => $this->total_harga,
            'status'            => $this->status,
            'status_pembayaran' => $statusTagihan ?? 'belum_ditagih',
            'sudah_lunas'       => $statusTagihan === StatusTagihan::LUNAS->value,
            'alasan_penolakan'  => $this->alasan_penolakan,
            'kamar'             => $this->when($this->relationLoaded('kamar') && $this->kamar, fn () => [
                'id'          => $this->kamar->kamar_id,
                'nama_kamar'  => $this->kamar->nama_kamar,
                'nomor_kamar' => $this->kamar->nomor_kamar,
                'tipe_kamar'  => $this->kamar->tipe_kamar,
            ]),
            'tagihan'           => $this->when($this->relationLoaded('tagihan') && $this->tagihan, fn () => [
                'id'            => $this->tagihan->id,
                'nomor_tagihan' => $this->tagihan->nomor_tagihan,
                'nomor_invoice' => $this->tagihan->nomor_invoice,
                'status'        => $this->tagihan->status,
                'total_tagihan' => $this->tagihan->total_tagihan,
                'tanggal_bayar' => $this->tagihan->tanggal_bayar?->toISOString(),
            ]),
            'created_at'        => $this->created_at?->toISOString(),
            'updated_at'        => $this->updated_at?->toISOString(),
        ];
    }
}
