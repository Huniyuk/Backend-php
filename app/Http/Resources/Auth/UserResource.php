<?php

namespace App\Http\Resources\Auth;

use App\Enums\RoleName;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'name'         => $this->name,
            'email'        => $this->email,
            'phone_number' => $this->phone_number,
            'avatar'       => $this->avatar ? Storage::disk('public')->url($this->avatar) : null,
            'role'         => $this->getRoleNames()->first(),
            'nama_kos'     => $this->when(
                $this->hasRole(RoleName::OWNER_KOS),
                fn() => $this->kost?->nama_kost
            ),
            'created_at'   => $this->created_at?->toISOString(),
        ];
    }
}
