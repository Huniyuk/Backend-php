<?php

namespace App\Http\Resources;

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
        return [

            'nama penyewa' => $this->user->name,
            'nama_kost' => $this->kost->nama_kost,
            'tanggal_masuk' => $this->tanggal_masuk,
            'durasi_bulan' => $this->durasi_bulan,
            'tanggal_keluar' => $this->tanggal_keluar,
            'total_harga' => $this->total_harga,
            'alasan_penolakan' => $this->alasan_penolakan,
            'status' => $this->status

        ];
    }
}
