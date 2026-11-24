<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RiwayatPembayaranResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $transaksi = $this->transaksiTerbaru;
        $metode = $transaksi ? $transaksi->metode_pembayaran : null;

        $periodeText = $this->periode_sewa_mulai
            ? 'Sewa ' . $this->kamar_nomor . ' (' . $this->periode_sewa_mulai->format('d M Y') . ' - ' . $this->periode_sewa_selesai?->format('d M Y') . ')'
            : 'Sewa ' . $this->kamar_nomor;

        return [
            'id'                => $this->id,
            'nomor_invoice'     => $this->nomor_invoice,
            'nomor_tagihan'     => $this->nomor_tagihan,
            'keterangan'        => $periodeText,
            'kamar_nomor'       => $this->kamar_nomor,
            'nama_kost'         => $this->kost?->nama_kost,
            'tanggal_bayar'     => $this->tanggal_bayar?->toISOString(),
            'tanggal_bayar_fmt' => $this->tanggal_bayar?->format('d M Y, H:i') . ' WIB',
            'metode_pembayaran' => $metode,
            'nominal_total'     => $this->total_tagihan,
            'status'            => $this->status,
            'download_kuitansi' => url("/api/penghuni/tagihan/{$this->id}/kuitansi"),
        ];
    }
}
