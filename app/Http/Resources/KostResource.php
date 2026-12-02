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

        $hargaBulanan = $this->resource->hitungHargaSewaPerBulan();

        return [
            'id'                        => $this->kost_id,
            'user_id'                   => $this->user_id,
            'nama_owner'                => $this->user?->name,
            'owner'                     => $this->when($this->relationLoaded('user') && $this->user, fn () => [
                'id'           => $this->user->id,
                'name'         => $this->user->name,
                'email'        => $this->user->email,
                'phone_number' => $this->user->phone_number,
            ]),
            'nama_kost'                 => $this->nama_kost,
            'harga'                     => $hargaBulanan['sewa_per_bulan'],
            'harga_setelah_diskon'      => $hargaBulanan['sewa_per_bulan_setelah_diskon'],
            'hemat_per_bulan'           => $hargaBulanan['hemat_per_bulan'],
            'ada_promo'                 => $hargaBulanan['ada_promo'],
            'diskon_persen'             => $hargaBulanan['diskon_persen'],
            'diskon_nominal'            => $hargaBulanan['diskon_nominal'],
            'biaya_listrik_air'         => $this->biaya_listrik_air ?? 0,
            'biaya_kebersihan_keamanan' => $this->biaya_kebersihan_keamanan ?? 0,
            'kapasitas_per_kamar'       => $this->kapasitas_per_kamar ?? 1,
            'alamat'                    => $this->alamat,
            'sisa_kamar'                => $this->sisa_kamar,
            'status_verifikasi'         => $this->status_verifikasi,
            'catatan_admin'             => $this->catatan_admin,
            'foto_kost'                 => $this->foto_kost,
            'media'                     => KostMediaResource::collection($this->whenLoaded('media')),
            'kategori' => [
                'nama_kategori' => $this->kategori?->nama_kategori,
            ],
            'fasilitas' => [
                'nama_fasilitas' => $this->fasilitas->isEmpty()
                    ? 'Belum ada fasilitas'
                    : $this->fasilitas->pluck('nama_fasilitas'),
            ],
            'kamars'                    => KamarResource::collection($this->whenLoaded('kamars')),
        ];
    }
}
