<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class KategoriResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this->kategori_id,
            'kategori_id'   => $this->kategori_id,
            'nama_kategori' => $this->nama_kategori,
            'deskripsi'     => $this->deskripsi,
            'created_at'    => $this->created_at?->toISOString(),
        ];
    }
}
