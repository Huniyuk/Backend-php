<?php

namespace App\Services;

use App\Enums\RoleName;
use App\Enums\StatusLaporanKerusakan;
use App\Events\LaporanKerusakanCreated;
use App\Events\LaporanKerusakanStatusUpdated;
use App\Models\Kamar;
use App\Models\KostUser;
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
        $activeRent = $this->resolveActiveRentForTenant($user);

        return [
            'counters'   => $this->laporanRepository->getCountersByUser($user->id),
            'laporan'    => $this->laporanRepository->getLaporanByUser($user->id, $filters, $perPage),
            'kost_aktif' => $this->formatActiveRent($activeRent),
        ];
    }

    public function getDashboardSummaryPenghuni(User $user): array
    {
        $activeRent = $this->resolveActiveRentForTenant($user);

        return [
            'counters'       => $this->laporanRepository->getCountersByUser($user->id),
            'recent_laporan' => $this->laporanRepository->getRecentByUser($user->id, 3),
            'kost_aktif'     => $this->formatActiveRent($activeRent),
        ];
    }

    public function getDetailLaporan(string $id, User $currentUser): LaporanKerusakan
    {
        if ($currentUser->hasRole(RoleName::PENGHUNI_KOS->value)) {
            $this->resolveActiveRentForTenant($currentUser);
        }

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
        $activeRent = $this->resolveActiveRentForTenant($user);

        $freshLaporan = DB::transaction(function () use ($user, $activeRent, $data, $uploadedFiles, $isDraft) {
            $data['user_id'] = $user->id;
            $data['kost_id'] = $activeRent->kost_id;

            if (empty($data['kamar_id']) && !empty($activeRent->kamar_id)) {
                $data['kamar_id'] = $activeRent->kamar_id;
            }

            if (empty($data['kamar_nomor']) && $activeRent->kamar) {
                $data['kamar_nomor'] = $activeRent->kamar->nomor_kamar ?: $activeRent->kamar->nama_kamar;
            }

            $data['status'] = $isDraft
                ? StatusLaporanKerusakan::DRAFT->value
                : StatusLaporanKerusakan::MENUNGGU->value;

            if (empty($data['kontak_pelapor'])) {
                $data['kontak_pelapor'] = $user->phone_number;
            }

            if (!empty($data['kamar_id'])) {
                $data['kamar_nomor'] = $this->resolveKamarNomor($data['kamar_id'], $data['kost_id'], $data['kamar_nomor'] ?? null);
            }

            /** @var LaporanKerusakan $laporan */
            $laporan = $this->laporanRepository->create($data);

            if (!empty($uploadedFiles)) {
                $filesData = $this->fileStorage->storeManyWithMetadata($uploadedFiles, 'laporan_bukti');
                $this->laporanRepository->addFiles($laporan, $filesData);
            }

            return $laporan->fresh(['files', 'kost.user', 'kamar', 'user']);
        });

        if (!$isDraft) {
            LaporanKerusakanCreated::dispatch($freshLaporan);
        }

        return $freshLaporan;
    }

    public function updateLaporan(string $id, User $currentUser, array $data, array $uploadedFiles = []): LaporanKerusakan
    {
        if ($currentUser->hasRole(RoleName::PENGHUNI_KOS->value)) {
            $this->resolveActiveRentForTenant($currentUser);
        }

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

            if (!empty($data['kamar_id'])) {
                $targetKostId = $data['kost_id'] ?? $laporan->kost_id;
                $data['kamar_nomor'] = $this->resolveKamarNomor(
                    $data['kamar_id'],
                    $targetKostId,
                    $data['kamar_nomor'] ?? $laporan->kamar_nomor
                );
            }

            /** @var LaporanKerusakan $updated */
            $updated = $this->laporanRepository->update($laporan, $data);

            if (!empty($uploadedFiles)) {
                $filesData = $this->fileStorage->storeManyWithMetadata($uploadedFiles, 'laporan_bukti');
                $this->laporanRepository->addFiles($updated, $filesData);
            }

            return $updated->fresh(['files', 'kost', 'kamar', 'user']);
        });
    }

    protected function resolveKamarNomor(string $kamarId, string $kostId, ?string $currentNomor): ?string
    {
        $kamar = Kamar::query()
            ->where('kamar_id', $kamarId)
            ->where('kost_id', $kostId)
            ->first();

        if (!$kamar) {
            throw new UnprocessableEntityHttpException('Kamar yang dipilih tidak ditemukan pada kost ini.');
        }

        return $currentNomor ?: ($kamar->nomor_kamar ?: $kamar->nama_kamar);
    }

    protected function resolveActiveRentForTenant(User $user): KostUser
    {
        $activeRent = KostUser::query()
            ->with(['kost', 'kamar'])
            ->where('user_id', $user->id)
            ->where('status', 'disetujui')
            ->latest()
            ->first();

        if (! $activeRent) {
            throw new AccessDeniedHttpException('Anda belum memiliki atau menempati kos aktif, sehingga tidak dapat mengakses fitur laporan kerusakan.');
        }

        return $activeRent;
    }

    protected function formatActiveRent(KostUser $activeRent): array
    {
        return [
            'kost_id'     => $activeRent->kost_id,
            'nama_kost'   => $activeRent->kost?->nama_kost,
            'kamar_id'    => $activeRent->kamar_id,
            'kamar_nomor' => $activeRent->kamar?->nomor_kamar ?: $activeRent->kamar?->nama_kamar,
            'nama_kamar'  => $activeRent->kamar?->nama_kamar,
        ];
    }

    public function deleteDraft(string $id, User $currentUser): bool
    {
        if ($currentUser->hasRole(RoleName::PENGHUNI_KOS->value)) {
            $this->resolveActiveRentForTenant($currentUser);
        }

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
