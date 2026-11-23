<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class LaporanKerusakanFileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'        => $this->id,
            'file_name' => $this->file_name,
            'file_url'  => $this->file_path ? Storage::disk('public')->url($this->file_path) : null,
            'file_type' => $this->file_type,
            'file_size' => $this->file_size,
        ];
    }
}
