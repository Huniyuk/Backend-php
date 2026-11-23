<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransaksiPembayaranResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                => $this->id,
            'order_id'          => $this->order_id,
            'metode_pembayaran' => $this->metode_pembayaran,
            'tipe_pembayaran'   => $this->tipe_pembayaran,
            'nomor_va'          => $this->nomor_va,
            'bank'              => $this->bank,
            'qr_code_url'       => $this->qr_code_url,
            'deeplink_url'      => $this->deeplink_url,
            'nominal'           => $this->nominal,
            'status_transaksi'  => $this->status_transaksi,
            'waktu_kadaluarsa'  => $this->waktu_kadaluarsa?->toISOString(),
            'waktu_pembayaran'  => $this->waktu_pembayaran?->toISOString(),
        ];
    }
}
