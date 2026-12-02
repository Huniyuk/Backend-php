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
            'id'                => $this->id,
            'user_id'           => $this->user_id,
            'kost_id'           => $this->kost_id,
            'owner'             => $this->when($this->relationLoaded('user') && $this->user, fn () => [
                'id'           => $this->user->id,
                'name'         => $this->user->name,
                'email'        => $this->user->email,
                'phone_number' => $this->user->phone_number,
            ]),
            'nama_kost'         => $this->kost?->nama_kost,
            'jumlah_kamar'      => $this->kost?->jumlah_kamar,
            'status_kamar'      => $this->kost?->status_kamar,
            'alamat'            => $this->kost?->alamat,
            'harga'             => $this->kost?->harga,
            'deskripsi'         => $this->kost?->deskripsi,
            'status_verifikasi' => $this->kost?->status_verifikasi,
            'foto_kost'         => $this->kost?->foto_kost,
            'kost'              => $this->when($this->relationLoaded('kost') && $this->kost, fn () => new KostResource($this->kost)),
            'created_at'        => $this->created_at?->toISOString(),
        ];
    }
}
