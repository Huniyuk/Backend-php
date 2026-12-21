<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UlasanResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $canManage = $user !== null && $user->can('update', $this->resource);

        return [
            'ulasan_id' => $this->ulasan_id,
            'nama_kost' => $this->kosts?->nama_kost,
            'nama_user' => $this->users?->name,
            'rating' => $this->rating,
            'komentar' => $this->komentar,
            'created_at' => $this->created_at?->toIso8601String(),
            'can_manage' => $canManage,
        ];
    }
}
