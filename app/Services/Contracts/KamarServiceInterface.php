<?php

namespace App\Services\Contracts;

use App\Models\Kamar;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;

interface KamarServiceInterface
{
    public function lihatSemua(array $filters = [], int $perPage = 15): LengthAwarePaginator;

    public function lihatByKost(string $kostId, array $filters = [], int $perPage = 15, ?User $ownerActor = null): LengthAwarePaginator;

    public function lihatByOwner(User $owner, array $filters = [], int $perPage = 15): LengthAwarePaginator;

    /**
     * @return array<string, mixed>
     */
    public function ringkasanByOwner(User $owner, array $filters = []): array;

    public function lihatDetail(string $id, ?User $ownerActor = null): Kamar;

    /**
     * @param array<UploadedFile> $uploadedFiles
     */
    public function tambahKamar(User $actor, string $kostId, array $data, array $uploadedFiles = []): Kamar;

    /**
     * @param array<UploadedFile> $uploadedFiles
     */
    public function ubahKamar(User $actor, string $kamarId, array $data, array $uploadedFiles = []): Kamar;

    public function hapusKamar(User $actor, string $kamarId): bool;
}
