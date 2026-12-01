<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OwnerKostResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
        'kost_id' => $this->kost?->kost_id,
        'nama_kost' => $this->kost?->nama_kost,
        'jumlah_kamar' => $this->kost?->jumlah_kamar,
        'status_kamar' => $this->kost?->status_kamar,
        'alamat' => $this->kost?->alamat,
        'harga' => $this->kost?->harga,
        'deskripsi' => $this->kost?->deskripsi,
        'status_verifikasi' => $this->kost?->status_verifikasi,
        'foto_kost' => $this->kost?->foto_kost,
    ];
    }
}
