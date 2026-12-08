<?php

namespace App\Http\Resources;

use App\Support\PublicStorageUrl;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class KostMediaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'         => $this->id,
            'file_name'  => $this->file_name,
            'file_url'   => PublicStorageUrl::resolve($this->file_path),
            'file_type'  => $this->file_type,
            'tipe_media' => $this->tipe_media,
            'file_size'  => (int) ($this->file_size ?? 0),
            'is_utama'   => (bool) ($this->is_utama ?? false),
            'urutan'     => (int) ($this->urutan ?? 0),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
