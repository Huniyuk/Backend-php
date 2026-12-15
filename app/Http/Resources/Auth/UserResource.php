<?php

namespace App\Http\Resources\Auth;

use App\Enums\RoleName;
use App\Support\PublicStorageUrl;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'name'         => $this->name,
            'email'        => $this->email,
            'phone_number'       => $this->phone_number,
            'alamat_domisili'    => $this->alamat_domisili,
            'avatar'             => PublicStorageUrl::resolve($this->avatar),
            'role'               => $this->getRoleNames()->first(),
            'two_factor_enabled' => $this->hasTwoFactorEnabled(),
            'nama_kos'           => $this->when(
                $this->hasRole(RoleName::OWNER_KOS),
                fn() => $this->kost?->nama_kost
            ),
            'created_at'   => $this->created_at?->toISOString(),
        ];
    }
}
