<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FasilitasResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->fasilitas_id,
            'fasilitas_id'   => $this->fasilitas_id,
            'nama_fasilitas' => $this->nama_fasilitas,
            'created_at'     => $this->created_at?->toISOString(),
        ];
    }
}
