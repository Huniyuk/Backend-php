<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NotifikasiResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'user_id'        => $this->user_id,
            'kategori'       => [
                'value' => $this->kategori,
                'label' => match ($this->kategori) {
                    'tagihan_pembayaran' => 'Tagihan & Pembayaran',
                    'info_kamar'         => 'Info Kamar & Fasilitas',
                    'laporan_keluhan'    => 'Laporan & Keluhan',
                    'promo_komunitas'    => 'Promo & Komunitas',
                    default              => ucfirst(str_replace('_', ' ', $this->kategori)),
                },
            ],
            'badge'          => [
                'tipe'  => $this->tipe_badge,
                'label' => $this->label_badge,
                'warna' => $this->warna_badge,
            ],
            'judul'          => $this->judul,
            'pesan'          => $this->pesan,
            'is_read'        => $this->is_read,
            'dibaca_pada'    => $this->dibaca_pada?->toIso8601String(),
            'waktu_lalu'     => $this->waktu_lalu,
            'periode_grup'   => $this->periode_grup,
            'pengirim_nama'  => $this->pengirim_nama,
            'referensi'      => [
                'tipe'  => $this->referensi_tipe,
                'id'    => $this->referensi_id,
                'nomor' => $this->referensi_nomor,
            ],
            'actions'        => $this->actions ?? [],
            'data_tambahan'  => $this->data_tambahan ?? [],
            'created_at'     => $this->created_at?->toIso8601String(),
            'target_user'    => $this->whenLoaded('user', function () {
                return [
                    'id'    => $this->user?->id,
                    'name'  => $this->user?->name,
                    'email' => $this->user?->email,
                    'role'  => $this->user?->roles->first()?->name,
                ];
            }),
        ];
    }
}
