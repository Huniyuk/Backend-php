<?php

namespace App\Http\Resources;

use App\Enums\StatusTagihan;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReservarsiResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $statusTagihan = $this->tagihan?->status;
        $sudahLunas = $statusTagihan === StatusTagihan::LUNAS->value;

        return [
            'id'                => $this->id,
            'kost_id'           => $this->kost_id,
            'kamar_id'          => $this->kamar_id,
            'tagihan_id'        => $this->tagihan_id,
            'nama penyewa'      => $this->user?->name,
            'nama_penyewa'      => $this->user?->name,
            'nama_kost'         => $this->kost?->nama_kost,
            'tanggal_masuk'     => $this->tanggal_masuk,
            'durasi_bulan'      => $this->durasi_bulan,
            'jumlah_penghuni'   => $this->jumlah_penghuni ?? 1,
            'nama_penghuni'     => $this->nama_penghuni,
            'tanggal_keluar'    => $this->tanggal_keluar,
            'total_harga'       => $this->total_harga,
            'alasan_penolakan'  => $this->alasan_penolakan,
            'status'            => $this->status,
            'status_pembayaran' => $statusTagihan ?? 'belum_ditagih',
            'sudah_lunas'       => $sudahLunas,
            'label_pembayaran'  => match ($statusTagihan) {
                StatusTagihan::LUNAS->value               => 'Sudah Lunas',
                StatusTagihan::SEDANG_DIPROSES->value     => 'Sedang Diproses',
                StatusTagihan::MENUNGGU_PEMBAYARAN->value => 'Menunggu Pembayaran',
                StatusTagihan::KADALUARSA->value          => 'Kadaluarsa',
                StatusTagihan::BATAL->value               => 'Dibatalkan',
                default                                   => 'Belum Ditagih',
            },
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
        ];
    }
}
