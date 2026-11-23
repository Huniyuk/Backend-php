<?php

namespace App\Services\Contracts;

use App\Models\LaporanKerusakan;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface LaporanKerusakanServiceInterface
{
    public function getLaporanPenghuni(User $user, array $filters = [], int $perPage = 10): array;

    public function getDashboardSummaryPenghuni(User $user): array;

    public function getDetailLaporan(string $id, User $currentUser): LaporanKerusakan;

    public function buatLaporan(User $user, array $data, array $uploadedFiles = [], bool $isDraft = false): LaporanKerusakan;

    public function updateLaporan(string $id, User $currentUser, array $data, array $uploadedFiles = []): LaporanKerusakan;

    public function deleteDraft(string $id, User $currentUser): bool;

    public function getLaporanOwner(User $owner, array $filters = [], int $perPage = 10): LengthAwarePaginator;

    public function updateStatusPenanganan(string $id, User $staff, array $data): LaporanKerusakan;
}
