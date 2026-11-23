<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LaporanKerusakanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'nomor_tiket'    => $this->nomor_tiket,
            'kamar_nomor'    => $this->kamar_nomor,
            'kategori'       => $this->kategori,
            'judul'          => $this->judul,
            'deskripsi'      => $this->deskripsi,
            'status'         => $this->status,
            'prioritas'      => $this->prioritas,
            'kontak_pelapor' => $this->kontak_pelapor,
            'kost'           => $this->when($this->relationLoaded('kost') && $this->kost, fn () => [
                'kost_id'   => $this->kost->kost_id,
                'nama_kost' => $this->kost->nama_kost,
                'alamat'    => $this->kost->alamat,
            ]),
            'pelapor'        => $this->when($this->relationLoaded('user') && $this->user, fn () => [
                'id'           => $this->user->id,
                'name'         => $this->user->name,
                'email'        => $this->user->email,
                'phone_number' => $this->user->phone_number,
            ]),
            'teknisi'        => [
                'nama_teknisi'       => $this->nama_teknisi,
                'catatan_penanganan' => $this->catatan_penanganan,
                'jadwal_perbaikan'   => $this->jadwal_perbaikan?->toISOString(),
                'tanggal_selesai'    => $this->tanggal_selesai?->toISOString(),
            ],
            'bukti_files'    => LaporanKerusakanFileResource::collection($this->whenLoaded('files')),
            'bukti_count'    => $this->relationLoaded('files') ? $this->files->count() : 0,
            'created_at'     => $this->created_at?->toISOString(),
            'updated_at'     => $this->updated_at?->toISOString(),
        ];
    }
}
