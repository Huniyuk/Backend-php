<?php

namespace App\Http\Resources\Auth;

use App\Enums\RoleName;
use App\Support\PublicStorageUrl;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Attributes as OA;

/**
 * @OA\Schema(
 *     schema="UserResource",
 *     @OA\Property(property="id", type="string", example="01j9z6m3w8k2n4p6q8r0s2t4v6"),
 *     @OA\Property(property="name", type="string", example="Budi Santoso"),
 *     @OA\Property(property="email", type="string", format="email", example="budi@example.com"),
 *     @OA\Property(property="phone_number", type="string", nullable=true, example="081234567890"),
 *     @OA\Property(property="alamat_domisili", type="string", nullable=true),
 *     @OA\Property(property="avatar", type="string", nullable=true),
 *     @OA\Property(property="role", ref="#/components/schemas/RoleName"),
 *     @OA\Property(property="two_factor_enabled", type="boolean", example=false),
 *     @OA\Property(property="nama_kos", type="string", nullable=true, description="Hanya diisi untuk owner."),
 *     @OA\Property(property="created_at", type="string", format="date-time")
 * )
 */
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
