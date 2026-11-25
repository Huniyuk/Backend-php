<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InformasiKostResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
{
    return [
        'nama_kost' => $this->kost?->map(function ($kost) {
            return [
                'kost_id' => $kost->kost_id,
                'nama_kost' => $kost->nama_kost,
                'jumlah_kamar' => $kost->jumlah_kamar,
                'sisa_kamar' => $kost->sisa_kamar,
                'status_kamar' => $kost->status_kamar,
                'alamat' => $kost->alamat,
                'deskripsi' => $kost->deskripsi,
                'status_verifikasi' => $kost->status_verifikasi,
                'catatan_admin' => $kost->catatan_admin,
                'foto_kost' => $kost->foto_kost,

                'kategori' => [
                    'nama_kategori' => $kost->kategori?->nama_kategori,
                ],

                'fasilitas' => [
                    'nama_fasilitas' => $kost->fasilitas->isEmpty()
                        ? 'Belum ada fasilitas'
                        : $kost->fasilitas->pluck('nama_fasilitas')->values(),
                ],
            ];
        }),

        'informasi_kost' => $this->informasi,
    ];
}
}
