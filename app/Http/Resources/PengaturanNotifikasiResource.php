<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PengaturanNotifikasiResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'notif_tagihan'    => (bool) $this->notif_tagihan,
            'notif_laporan'    => (bool) $this->notif_laporan,
            'notif_info_kamar' => (bool) $this->notif_info_kamar,
            'notif_promo'      => (bool) $this->notif_promo,
            'email_notif'      => (bool) $this->email_notif,
            'whatsapp_notif'   => (bool) $this->whatsapp_notif,
            'updated_at'       => $this->updated_at?->toIso8601String(),
        ];
    }
}
