<?php

namespace App\Services\Contracts;

use App\Models\Kost;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use App\Models\KostUser;

interface KostServiceInterface
{
    /**
     * @param array<mixed> $data
     * @param array<\Illuminate\Http\UploadedFile> $uploadedMedia
     */
    public function tambahKost(User $user, array $data, array $uploadedMedia = []): Kost;

    public function lihatSemua(int $perPage = 15): LengthAwarePaginator;

    public function lihatKost(string $id): Kost;

    /**
     * @param array<mixed> $data
     * @param array<\Illuminate\Http\UploadedFile> $uploadedMedia
     */
    public function ubahKost(User $user, array $data, array $uploadedMedia = []): Kost;

    public function hapusKost(User $user, string $id): bool;

    public function filterKost(array $filters, int $perPage = 10): LengthAwarePaginator;
    public function lihatKostOwner(User $user, int $perPage = 15): LengthAwarePaginator;
    public function getOwnerKostByUserId(User $user);
    public function rent(User $user, string $kostId, array $data): KostUser;
}
