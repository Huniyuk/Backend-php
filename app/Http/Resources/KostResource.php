<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class KostResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        if (is_null($this->resource)) {
            return [];
        }

        return [

            "id" => $this->kost_id,
            "nama_kost" => $this->nama_kost,
            'harga' => $this->harga,
            'alamat' => $this->alamat,
            'status_verifikasi' => $this->status_verifikasi,
            'foto_kost' => $this->foto_kost,
            'kategori' => [
                'nama_kategori' => $this->kategori?->nama_kategori

                
            ],
            'fasilitas' => [

                'nama_fasilitas' => $this->fasilitas->isEmpty() ? "Belum ada fasilitas" : $this->fasilitas->pluck('nama_fasilitas')
            ]

        ];
    }
}
