<?php

namespace App\Http\Resources\Admin;

use App\Enums\MetodePembayaran;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MonitoringTransaksiResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $tagihan = $this->whenLoaded('tagihan') ? $this->tagihan : null;
        $penghuni = $tagihan && $tagihan->relationLoaded('user') ? $tagihan->user : null;
        $kost = $tagihan && $tagihan->relationLoaded('kost') ? $tagihan->kost : null;

        return [
            'id'                => $this->id,
            'order_id'          => $this->order_id,
            'metode_pembayaran' => $this->metode_pembayaran,
            'metode_label'      => MetodePembayaran::tryFrom((string) $this->metode_pembayaran)?->label()
                ?? strtoupper((string) $this->metode_pembayaran),
            'tipe_pembayaran'   => $this->tipe_pembayaran,
            'nomor_va'          => $this->nomor_va,
            'bank'              => $this->bank,
            'qr_code_url'       => $this->qr_code_url,
            'deeplink_url'      => $this->deeplink_url,
            'nominal'           => $this->nominal,
            'status_transaksi'  => $this->status_transaksi,
            'waktu_kadaluarsa'  => $this->waktu_kadaluarsa?->toISOString(),
            'waktu_pembayaran'  => $this->waktu_pembayaran?->toISOString(),
            'created_at'        => $this->created_at?->toISOString(),
            'tagihan'           => $tagihan ? [
                'id'                   => $tagihan->id,
                'nomor_tagihan'        => $tagihan->nomor_tagihan,
                'nomor_invoice'        => $tagihan->nomor_invoice,
                'status'               => $tagihan->status,
                'kamar_nomor'          => $tagihan->kamar_nomor,
                'periode_sewa_mulai'   => $tagihan->periode_sewa_mulai?->format('Y-m-d'),
                'periode_sewa_selesai' => $tagihan->periode_sewa_selesai?->format('Y-m-d'),
            ] : null,
            'penghuni'          => $penghuni ? [
                'id'           => $penghuni->id,
                'name'         => $penghuni->name,
                'email'        => $penghuni->email,
                'phone_number' => $penghuni->phone_number,
            ] : null,
            'kost'              => $kost ? [
                'kost_id'    => $kost->kost_id,
                'nama_kost'  => $kost->nama_kost,
                'alamat'     => $kost->alamat,
                'owner_name' => $kost->relationLoaded('user') ? $kost->user?->name : null,
            ] : null,
        ];
    }
}
