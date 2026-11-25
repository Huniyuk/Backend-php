<?php

namespace App\Services;

use App\Enums\RoleName;
use App\Enums\StatusLaporanKerusakan;
use App\Events\LaporanKerusakanCreated;
use App\Events\LaporanKerusakanStatusUpdated;
use App\Models\LaporanKerusakan;
use App\Models\User;
use App\Repositories\Interfaces\LaporanKerusakanRepositoryInterface;
use App\Services\Contracts\FileStorageServiceInterface;
use App\Services\Contracts\LaporanKerusakanServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class LaporanKerusakanService implements LaporanKerusakanServiceInterface
{
    public function __construct(
        protected LaporanKerusakanRepositoryInterface $laporanRepository,
        protected FileStorageServiceInterface $fileStorage
    ) {}

    public function getLaporanPenghuni(User $user, array $filters = [], int $perPage = 10): array
    {
        return [
            'counters' => $this->laporanRepository->getCountersByUser($user->id),
            'laporan'  => $this->laporanRepository->getLaporanByUser($user->id, $filters, $perPage),
        ];
    }

    public function getDashboardSummaryPenghuni(User $user): array
    {
        return [
            'counters'       => $this->laporanRepository->getCountersByUser($user->id),
            'recent_laporan' => $this->laporanRepository->getRecentByUser($user->id, 3),
        ];
    }

    public function getDetailLaporan(string $id, User $currentUser): LaporanKerusakan
    {
        /** @var LaporanKerusakan|null $laporan */
        $laporan = $this->laporanRepository->findById($id);

        if (!$laporan) {
            throw new NotFoundHttpException('Laporan kerusakan tidak ditemukan.');
        }

        Gate::forUser($currentUser)->authorize('view', $laporan);

        return $laporan;
    }

    public function buatLaporan(User $user, array $data, array $uploadedFiles = [], bool $isDraft = false): LaporanKerusakan
    {
        $freshLaporan = DB::transaction(function () use ($user, $data, $uploadedFiles, $isDraft) {
            $data['user_id'] = $user->id;
            $data['status'] = $isDraft
                ? StatusLaporanKerusakan::DRAFT->value
                : StatusLaporanKerusakan::MENUNGGU->value;

            if (empty($data['kontak_pelapor'])) {
                $data['kontak_pelapor'] = $user->phone_number;
            }

            /** @var LaporanKerusakan $laporan */
            $laporan = $this->laporanRepository->create($data);

            if (!empty($uploadedFiles)) {
                $filesData = $this->fileStorage->storeManyWithMetadata($uploadedFiles, 'laporan_bukti');
                $this->laporanRepository->addFiles($laporan, $filesData);
            }

            return $laporan->fresh(['files', 'kost.user', 'user']);
        });

        if (!$isDraft) {
            LaporanKerusakanCreated::dispatch($freshLaporan);
        }

        return $freshLaporan;
    }

    public function updateLaporan(string $id, User $currentUser, array $data, array $uploadedFiles = []): LaporanKerusakan
    {
        /** @var LaporanKerusakan|null $laporan */
        $laporan = $this->laporanRepository->findById($id);

        if (!$laporan) {
            throw new NotFoundHttpException('Laporan kerusakan tidak ditemukan.');
        }

        Gate::forUser($currentUser)->authorize('update', $laporan);

        if (!in_array($laporan->status, [StatusLaporanKerusakan::DRAFT->value, StatusLaporanKerusakan::MENUNGGU->value], true)) {
            throw new UnprocessableEntityHttpException('Laporan yang sedang diproses atau sudah selesai tidak dapat diubah.');
        }

        return DB::transaction(function () use ($laporan, $data, $uploadedFiles) {
            if (isset($data['is_draft']) && !$data['is_draft'] && $laporan->status === StatusLaporanKerusakan::DRAFT->value) {
                $data['status'] = StatusLaporanKerusakan::MENUNGGU->value;
            }
            unset($data['is_draft']);

            /** @var LaporanKerusakan $updated */
            $updated = $this->laporanRepository->update($laporan, $data);

            if (!empty($uploadedFiles)) {
                $filesData = $this->fileStorage->storeManyWithMetadata($uploadedFiles, 'laporan_bukti');
                $this->laporanRepository->addFiles($updated, $filesData);
            }

            return $updated->fresh(['files', 'kost', 'user']);
        });
    }

    public function deleteDraft(string $id, User $currentUser): bool
    {
        /** @var LaporanKerusakan|null $laporan */
        $laporan = $this->laporanRepository->findById($id);

        if (!$laporan) {
            throw new NotFoundHttpException('Laporan kerusakan tidak ditemukan.');
        }

        Gate::forUser($currentUser)->authorize('delete', $laporan);

        if ($laporan->status !== StatusLaporanKerusakan::DRAFT->value) {
            throw new UnprocessableEntityHttpException('Hanya laporan berstatus draft yang dapat dihapus.');
        }

        return DB::transaction(function () use ($laporan) {
            foreach ($laporan->files as $file) {
                $this->fileStorage->delete($file->file_path);
            }

            return $this->laporanRepository->delete($laporan);
        });
    }

    public function getLaporanOwner(User $owner, array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        if (!$owner->hasRole(RoleName::OWNER_KOS->value)) {
            throw new AccessDeniedHttpException('Hanya owner kos yang dapat mengakses data ini.');
        }

        return $this->laporanRepository->getLaporanByOwner($owner->id, $filters, $perPage);
    }

    public function updateStatusPenanganan(string $id, User $staff, array $data): LaporanKerusakan
    {
        /** @var LaporanKerusakan|null $laporan */
        $laporan = $this->laporanRepository->findById($id);

        if (!$laporan) {
            throw new NotFoundHttpException('Laporan kerusakan tidak ditemukan.');
        }

        Gate::forUser($staff)->authorize('updateStatus', $laporan);

        if (!empty($data['status']) && $data['status'] === StatusLaporanKerusakan::SELESAI->value && empty($laporan->tanggal_selesai)) {
            $data['tanggal_selesai'] = now();
        }

        /** @var LaporanKerusakan $updated */
        $updated = $this->laporanRepository->update($laporan, $data);

        LaporanKerusakanStatusUpdated::dispatch($updated, $staff);

        return $updated;
    }
}
