<?php

namespace App\Services\Contracts;

use App\Models\Notifikasi;
use App\Models\PengaturanNotifikasi;
use App\Models\User;

interface NotifikasiServiceInterface
{
    public function getDaftarNotifikasi(User $user, array $filters = []): array;

    public function getSummary(User $user): array;

    public function getDetail(string $id, User $user): Notifikasi;

    public function markAsRead(string $id, User $user): bool;

    public function markAllAsRead(User $user, ?string $kategori = null): int;

    public function delete(string $id, User $user): bool;

    public function getPengaturan(User $user): PengaturanNotifikasi;

    public function updatePengaturan(User $user, array $data): PengaturanNotifikasi;

    public function kirimNotifikasi(User $user, array $data): ?Notifikasi;

    public function broadcastPengumuman(User $owner, array $data): array;
}
