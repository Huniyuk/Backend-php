<?php

namespace App\Http\Resources;

use App\Support\PublicStorageUrl;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class KamarMediaResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'         => $this->id,
            'file_name'  => $this->file_name,
            'file_path'  => $this->file_path,
            'file_url'   => PublicStorageUrl::resolve($this->file_path),
            'file_type'  => $this->file_type,
            'tipe_media' => $this->tipe_media,
            'file_size'  => $this->file_size,
            'is_utama'   => (bool) $this->is_utama,
            'urutan'     => $this->urutan,
        ];
    }
}
