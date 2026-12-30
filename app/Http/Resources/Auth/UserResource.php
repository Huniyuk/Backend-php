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
            'account_status'     => $this->account_status ?? 'active',
            'rejection_reason'   => $this->rejection_reason,
            'approved_at'        => $this->approved_at?->toISOString(),
            'two_factor_enabled' => $this->hasTwoFactorEnabled(),
            'nama_kos'           => $this->when(
                $this->hasRole(RoleName::OWNER_KOS),
                fn() => $this->kost?->nama_kost
            ),
            'kost'               => $this->when(
                $this->hasRole(RoleName::OWNER_KOS) && $this->kost !== null,
                fn() => [
                    'id'                => $this->kost->kost_id,
                    'nama_kost'         => $this->kost->nama_kost,
                    'alamat'            => $this->kost->alamat,
                    'jumlah_kamar'      => $this->kost->jumlah_kamar,
                    'harga'             => $this->kost->harga,
                    'deskripsi'         => $this->kost->deskripsi,
                    'status_verifikasi' => $this->kost->status_verifikasi,
                    'latitude'          => $this->kost->latitude,
                    'longitude'         => $this->kost->longitude,
                    'nama_kategori'     => $this->kost->kategori?->nama_kategori,
                ]
            ),
            'created_at'   => $this->created_at?->toISOString(),
        ];
    }
}
