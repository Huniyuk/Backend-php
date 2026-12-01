<?php

namespace App\Services;

use App\Enums\KategoriNotifikasi;
use App\Enums\TipeBadgeNotifikasi;
use App\Models\Kost;
use App\Models\User;
use App\Repositories\Interfaces\KategoriRepositoryInterface;
use App\Repositories\Interfaces\KostRepositoryInterface;
use App\Services\Contracts\FileStorageServiceInterface;
use App\Services\Contracts\KostServiceInterface;
use App\Services\Contracts\NotifikasiServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use App\Services\Contracts\ReservasiServiceInterface;
use App\Models\KostUser;
use Illuminate\Validation\ValidationException;

class KostService implements KostServiceInterface
{
    public function __construct(
        protected KostRepositoryInterface $kostRepository,
        protected KategoriRepositoryInterface $kategoriRepository,
        protected FileStorageServiceInterface $fileStorage,
        protected ?NotifikasiServiceInterface $notifikasiService = null,
        protected ?ReservasiServiceInterface $reservasiService = null
    ) {}

    public function tambahKost(User $user, array $data, array $uploadedMedia = []): Kost
    {
        Gate::forUser($user)->authorize('create', Kost::class);
        $data['user_id'] = $data['user_id'] ?? $user->id;

        return DB::transaction(function () use ($data, $uploadedMedia) {
            /** @var Kost $kost */
            $kost = $this->kostRepository->createKost($data);

            if (!empty($uploadedMedia)) {
                $filesData = $this->fileStorage->storeManyWithMetadata($uploadedMedia, 'kost_media');
                $filesDataWithTipe = array_map(function ($item) {
                    $item['tipe_media'] = str_starts_with($item['file_type'] ?? '', 'video/') ? 'video' : 'foto';
                    return $item;
                }, $filesData);

                $this->kostRepository->addMedia($kost, $filesDataWithTipe);

                if (empty($kost->foto_kost)) {
                    $firstFoto = collect($filesDataWithTipe)->firstWhere('tipe_media', 'foto');
                    if ($firstFoto) {
                        $kost->update(['foto_kost' => $firstFoto['file_path']]);
                    }
                }
            }

            return $kost->fresh(['kategori', 'fasilitas', 'user', 'media']);
        });
    }

    public function lihatSemua(int $perPage = 15): LengthAwarePaginator
    {
        return $this->kostRepository->paginateAll($perPage);
    }

    public function lihatKost(string $id): Kost
    {
        /** @var Kost */
        return $this->kostRepository->findOrFail($id);
    }

    public function ubahKost(User $user, array $data, array $uploadedMedia = []): Kost
    {
        $id = $data['kost_id'] ?? $data['id'] ?? '';
        /** @var Kost $kost */
        $kost = $this->kostRepository->findOrFail($id);

        Gate::forUser($user)->authorize('update', $kost);

        if (!empty($data['nama_kategori'])) {
            $kategori = $this->kategoriRepository->findByName($data['nama_kategori']);
            if ($kategori) {
                $data['kategori_id'] = $kategori->kategori_id;
            }
        }

        /** @var Kost $updatedKost */
        $updatedKost = DB::transaction(function () use ($kost, $data, $uploadedMedia) {
            $updated = $this->kostRepository->updateKost($kost->kost_id, $data);

            if (!empty($data['hapus_media_ids']) && is_array($data['hapus_media_ids'])) {
                $deletedPaths = $this->kostRepository->deleteMedia($updated, $data['hapus_media_ids']);
                foreach ($deletedPaths as $path) {
                    $this->fileStorage->delete($path);
                }
            }

            if (!empty($uploadedMedia)) {
                $filesData = $this->fileStorage->storeManyWithMetadata($uploadedMedia, 'kost_media');
                $filesDataWithTipe = array_map(function ($item) {
                    $item['tipe_media'] = str_starts_with($item['file_type'] ?? '', 'video/') ? 'video' : 'foto';
                    return $item;
                }, $filesData);

                $this->kostRepository->addMedia($updated, $filesDataWithTipe);
            }

            if (!empty($data['foto_utama_id'])) {
                $this->kostRepository->setMediaUtama($updated, $data['foto_utama_id']);
            } elseif (empty($updated->foto_kost)) {
                $firstFoto = $updated->media()->where('tipe_media', 'foto')->first();
                if ($firstFoto) {
                    $updated->update(['foto_kost' => $firstFoto->file_path]);
                }
            }

            return $updated->fresh(['kategori', 'fasilitas', 'user', 'media']);
        });

        if (isset($data['status_verifikasi'])) {
            $this->kirimNotifikasiStatusVerifikasi(
                actor: $user,
                kost: $updatedKost,
                statusVerifikasi: (string) $data['status_verifikasi'],
                catatanAdmin: $data['catatan_admin'] ?? $updatedKost->catatan_admin
            );
        }

        return $updatedKost;
    }

    protected function kirimNotifikasiStatusVerifikasi(
        User $actor,
        Kost $kost,
        string $statusVerifikasi,
        ?string $catatanAdmin
    ): void {
        $owner = $kost->user ?? User::find($kost->user_id);
        if (!$owner) {
            return;
        }

        $notifikasiService = $this->notifikasiService ?? app(NotifikasiServiceInterface::class);
        $statusNormalized = strtolower(trim($statusVerifikasi));

        if (in_array($statusNormalized, ['ditolak', 'revisi', 'perlu_revisi'])) {
            $pesan = !empty($catatanAdmin)
                ? "Pengajuan kos \"{$kost->nama_kost}\" memerlukan revisi: {$catatanAdmin}. Silakan perbarui data pengajuan Anda agar dapat diproses kembali."
                : "Pengajuan kos \"{$kost->nama_kost}\" memerlukan revisi. Silakan periksa catatan admin dan perbarui data pengajuan Anda agar dapat diproses kembali.";

            $notifikasiService->kirimNotifikasi($owner, [
                'kategori'        => KategoriNotifikasi::PROPERTI->value,
                'tipe_badge'      => TipeBadgeNotifikasi::REVISI_PENGAJUAN->value,
                'label_badge'     => 'PERLU REVISI',
                'warna_badge'     => 'warning',
                'judul'           => "Revisi Pengajuan Kos: {$kost->nama_kost}",
                'pesan'           => $pesan,
                'pengirim_nama'   => $actor->name ?? 'Admin Huniyuk',
                'referensi_tipe'  => 'kost',
                'referensi_id'    => $kost->kost_id,
                'referensi_nomor' => $kost->kost_id,
                'actions'         => [
                    [
                        'label'      => 'Revisi Pengajuan',
                        'tipe'       => 'primary',
                        'action_key' => 'revisi_pengajuan',
                        'url'        => "/owner/kost/{$kost->kost_id}/edit",
                    ],
                ],
            ]);
        } elseif (in_array($statusNormalized, ['terverifikasi', 'disetujui'])) {
            $notifikasiService->kirimNotifikasi($owner, [
                'kategori'        => KategoriNotifikasi::PROPERTI->value,
                'tipe_badge'      => TipeBadgeNotifikasi::LISTING_STATUS->value,
                'label_badge'     => 'TERVERIFIKASI',
                'warna_badge'     => 'success',
                'judul'           => "Pengajuan Kos Disetujui: {$kost->nama_kost}",
                'pesan'           => "Selamat! Pengajuan kos \"{$kost->nama_kost}\" telah disetujui dan kini aktif ditampilkan.",
                'pengirim_nama'   => $actor->name ?? 'Admin Huniyuk',
                'referensi_tipe'  => 'kost',
                'referensi_id'    => $kost->kost_id,
                'referensi_nomor' => $kost->kost_id,
                'actions'         => [
                    [
                        'label'      => 'Lihat Kos',
                        'tipe'       => 'primary',
                        'action_key' => 'lihat_kost',
                        'url'        => "/owner/kost/{$kost->kost_id}",
                    ],
                ],
            ]);
        }
    }

    public function hapusKost(User $user, string $id): bool
    {
        /** @var Kost $kost */
        $kost = $this->kostRepository->findOrFail($id, ['media']);

        Gate::forUser($user)->authorize('delete', $kost);

        foreach ($kost->media as $media) {
            $this->fileStorage->delete($media->file_path);
        }

        return $this->kostRepository->delete($kost);
    }

    public function filterKost(array $filters, int $perPage = 10): LengthAwarePaginator
    {
        return $this->kostRepository->filter($filters, $perPage);
    }

    public function lihatKostOwner(User $user, int $perPage = 15): LengthAwarePaginator
{
    return $this->kostRepository->paginateByOwner(
        $user->id,
        $perPage
    );
}

public function getOwnerKostByUserId(User $user)
{
    return $this->kostRepository->getOwnerKostByUserId(
        $user->id
    );
}

public function rent(
        User $user,
        string $kostId,
        array $data
    ): KostUser {
        if (!$this->reservasiService) {
            throw new \RuntimeException(
                'ReservasiService belum tersedia.'
            );
        }

        // Cari kost berdasarkan ID.
        $kost = $this->kostRepository->findOrFail($kostId);

        // Validasi status kamar.
        if (strtolower(trim($kost->status_kamar ?? '')) === 'penuh') {
            throw ValidationException::withMessages([
                'kost_id' => [
                    'Maaf, kamar kost ini sudah penuh dan tidak dapat disewa.'
                ],
            ]);
        }

        // Validasi apakah user sudah memiliki penyewaan aktif.
        if ($this->kostRepository->hasActiveRentByUser($user->id)) {
            throw ValidationException::withMessages([
                'user_id' => [
                    'Anda sudah memiliki pengajuan sewa atau kost yang sedang aktif.'
                ],
            ]);
        }

        // Jika semua validasi lolos, proses pengajuan sewa.
        return $this->reservasiService->ajukanSewa(
            $user,
            $kostId,
            $data
        );
    }
    
}
