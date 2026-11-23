<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DetailkostResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [

            "id" => $this->kost_id,
            "nama_kost" => $this->nama_kost,
            "jumlah_kamar" => $this->jumlah_kamar,
            "status_kamar" => $this->status_kamar,
            'harga' => $this->harga,
            'alamat' => $this->alamat,
            'deskripsi' => $this->deskripsi,
            'status_verifikasi' => $this->status_verifikasi,
            'catatan_admin' => $this->catatan_admin,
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
