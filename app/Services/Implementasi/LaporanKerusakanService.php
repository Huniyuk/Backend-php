<?php

namespace App\Services\Implementasi;

use App\Enums\KategoriNotifikasi;
use App\Enums\RoleName;
use App\Enums\StatusLaporanKerusakan;
use App\Enums\TipeBadgeNotifikasi;
use App\Models\LaporanKerusakan;
use App\Models\User;
use App\Repositories\Contracts\LaporanKerusakanRepositoryInterface;
use App\Services\Contracts\LaporanKerusakanServiceInterface;
use App\Services\Contracts\NotifikasiServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class LaporanKerusakanService implements LaporanKerusakanServiceInterface
{
    public function __construct(
        protected LaporanKerusakanRepositoryInterface $laporanRepository
    ) {}

    public function getLaporanPenghuni(User $user, array $filters = [], int $perPage = 10): array
    {
        $counters = $this->laporanRepository->getCountersByUser($user->id);
        $laporan = $this->laporanRepository->getLaporanByUser($user->id, $filters, $perPage);

        return [
            'counters' => $counters,
            'laporan'  => $laporan,
        ];
    }

    public function getDashboardSummaryPenghuni(User $user): array
    {
        $counters = $this->laporanRepository->getCountersByUser($user->id);
        $recentLaporan = $this->laporanRepository->getRecentByUser($user->id, 3);

        return [
            'counters'       => $counters,
            'recent_laporan' => $recentLaporan,
        ];
    }

    public function getDetailLaporan(string $id, User $currentUser): LaporanKerusakan
    {
        $laporan = $this->laporanRepository->findById($id);

        if (!$laporan) {
            throw new NotFoundHttpException('Laporan kerusakan tidak ditemukan.');
        }

        $this->authorizeAccess($laporan, $currentUser);

        return $laporan;
    }

    public function buatLaporan(User $user, array $data, array $uploadedFiles = [], bool $isDraft = false): LaporanKerusakan
    {
        return DB::transaction(function () use ($user, $data, $uploadedFiles, $isDraft) {
            $data['user_id'] = $user->id;
            $data['status'] = $isDraft
                ? StatusLaporanKerusakan::DRAFT->value
                : StatusLaporanKerusakan::MENUNGGU->value;

            if (empty($data['kontak_pelapor'])) {
                $data['kontak_pelapor'] = $user->phone_number;
            }

            $laporan = $this->laporanRepository->create($data);

            if (!empty($uploadedFiles)) {
                $filesData = $this->storeFiles($uploadedFiles);
                $this->laporanRepository->addFiles($laporan, $filesData);
            }

            $freshLaporan = $laporan->fresh(['files', 'kost.user', 'user']);

            if (!$isDraft && $freshLaporan->kost?->user) {
                try {
                    $notifService = app(NotifikasiServiceInterface::class);
                    $nomorTiket = $freshLaporan->nomor_laporan ? "#{$freshLaporan->nomor_laporan}" : "#TKT-{$freshLaporan->id}";
                    $notifService->kirimNotifikasi($freshLaporan->kost->user, [
                        'kategori'        => KategoriNotifikasi::PENGHUNI->value,
                        'tipe_badge'      => TipeBadgeNotifikasi::LAPORAN_BARU->value,
                        'label_badge'     => 'LAPORAN BARU',
                        'warna_badge'     => 'warning',
                        'judul'           => "Laporan Kerusakan Baru dari Kamar {$freshLaporan->kamar_nomor}",
                        'pesan'           => "Penghuni {$freshLaporan->user?->name} melaporkan: {$freshLaporan->judul} ({$nomorTiket}).",
                        'referensi_tipe'  => 'laporan_kerusakan',
                        'referensi_id'    => $freshLaporan->id,
                        'referensi_nomor' => $nomorTiket,
                        'pengirim_nama'   => $freshLaporan->user?->name ?? 'Penghuni Kos',
                        'actions'         => [
                            [
                                'label'      => 'Tinjau Laporan',
                                'tipe'       => 'primary',
                                'action_key' => 'tinjau_laporan',
                                'url'        => "/api/owner/laporan/{$freshLaporan->id}",
                            ],
                        ],
                    ]);
                } catch (\Throwable) {
                }
            }

            return $freshLaporan;
        });
    }

    public function updateLaporan(string $id, User $currentUser, array $data, array $uploadedFiles = []): LaporanKerusakan
    {
        $laporan = $this->laporanRepository->findById($id);

        if (!$laporan) {
            throw new NotFoundHttpException('Laporan kerusakan tidak ditemukan.');
        }

        if ($laporan->user_id !== $currentUser->id) {
            throw new AccessDeniedHttpException('Anda tidak memiliki akses untuk mengubah laporan ini.');
        }

        if (!in_array($laporan->status, [StatusLaporanKerusakan::DRAFT->value, StatusLaporanKerusakan::MENUNGGU->value], true)) {
            throw new UnprocessableEntityHttpException('Laporan yang sedang diproses atau sudah selesai tidak dapat diubah.');
        }

        return DB::transaction(function () use ($laporan, $data, $uploadedFiles) {
            if (isset($data['is_draft']) && !$data['is_draft'] && $laporan->status === StatusLaporanKerusakan::DRAFT->value) {
                $data['status'] = StatusLaporanKerusakan::MENUNGGU->value;
            }
            unset($data['is_draft']);

            $updated = $this->laporanRepository->update($laporan->id, $data);

            if (!empty($uploadedFiles)) {
                $filesData = $this->storeFiles($uploadedFiles);
                $this->laporanRepository->addFiles($updated, $filesData);
            }

            return $updated->fresh(['files', 'kost', 'user']);
        });
    }

    public function deleteDraft(string $id, User $currentUser): bool
    {
        $laporan = $this->laporanRepository->findById($id);

        if (!$laporan) {
            throw new NotFoundHttpException('Laporan kerusakan tidak ditemukan.');
        }

        if ($laporan->user_id !== $currentUser->id) {
            throw new AccessDeniedHttpException('Anda tidak berhak menghapus laporan ini.');
        }

        if ($laporan->status !== StatusLaporanKerusakan::DRAFT->value) {
            throw new UnprocessableEntityHttpException('Hanya laporan berstatus draft yang dapat dihapus.');
        }

        return $this->laporanRepository->delete($id);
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
        $laporan = $this->laporanRepository->findById($id);

        if (!$laporan) {
            throw new NotFoundHttpException('Laporan kerusakan tidak ditemukan.');
        }

        if (!$staff->hasRole(RoleName::OWNER_KOS->value) || !$laporan->kost || $laporan->kost->user_id !== $staff->id) {
            throw new AccessDeniedHttpException('Anda tidak memiliki otoritas atas kost laporan ini.');
        }

        if (!empty($data['status']) && $data['status'] === StatusLaporanKerusakan::SELESAI->value && empty($laporan->tanggal_selesai)) {
            $data['tanggal_selesai'] = now();
        }

        $updated = $this->laporanRepository->update($id, $data);

        try {
            $pelapor = $updated->user;
            if ($pelapor) {
                $notifService = app(NotifikasiServiceInterface::class);
                $nomorTiket = $updated->nomor_laporan ? "#{$updated->nomor_laporan}" : "#TKT-{$updated->id}";
                $statusVal = $data['status'] ?? $updated->status;

                if ($statusVal === StatusLaporanKerusakan::DIPROSES->value) {
                    $notifService->kirimNotifikasi($pelapor, [
                        'kategori'        => KategoriNotifikasi::LAPORAN_KELUHAN->value,
                        'tipe_badge'      => TipeBadgeNotifikasi::DALAM_PENGERJAAN->value,
                        'label_badge'     => 'DALAM PENGERJAAN',
                        'warna_badge'     => 'warning',
                        'judul'           => "Laporan Kerusakan {$updated->judul} Sedang Ditangani",
                        'pesan'           => "Teknisi telah ditugaskan oleh pengelola untuk pengecekan dan perbaikan unit kamar Anda.",
                        'referensi_tipe'  => 'laporan_kerusakan',
                        'referensi_id'    => $updated->id,
                        'referensi_nomor' => $nomorTiket,
                        'pengirim_nama'   => $staff->name ?? 'Pengelola Kos',
                        'actions'         => [
                            [
                                'label'      => "Detail Tiket {$nomorTiket}",
                                'tipe'       => 'secondary',
                                'action_key' => 'detail_tiket',
                                'url'        => "/api/penghuni/laporan/{$updated->id}",
                            ],
                            [
                                'label'      => 'Hubungi Teknisi',
                                'tipe'       => 'primary',
                                'action_key' => 'hubungi_teknisi',
                                'url'        => null,
                            ],
                        ],
                    ]);
                }
            }
        } catch (\Throwable) {
        }

        return $updated;
    }

    protected function authorizeAccess(LaporanKerusakan $laporan, User $user): void
    {
        if ($laporan->user_id === $user->id) {
            return;
        }

        if ($user->hasRole(RoleName::OWNER_KOS->value) && $laporan->kost && $laporan->kost->user_id === $user->id) {
            return;
        }

        throw new AccessDeniedHttpException('Anda tidak memiliki hak akses untuk melihat laporan ini.');
    }

    /**
     * @param array<UploadedFile> $files
     * @return array<array<string, mixed>>
     */
    protected function storeFiles(array $files): array
    {
        $stored = [];

        foreach ($files as $file) {
            if ($file instanceof UploadedFile) {
                $path = $file->store('laporan_bukti', 'public');
                $stored[] = [
                    'file_path' => $path,
                    'file_name' => $file->getClientOriginalName(),
                    'file_type' => $file->getClientMimeType(),
                    'file_size' => $file->getSize(),
                ];
            }
        }

        return $stored;
    }
}
