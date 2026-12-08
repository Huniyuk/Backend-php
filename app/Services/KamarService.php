<?php

namespace App\Services;

use App\Models\Kamar;
use App\Models\Kost;
use App\Models\User;
use App\Repositories\Interfaces\KamarRepositoryInterface;
use App\Repositories\Interfaces\KostRepositoryInterface;
use App\Services\Contracts\FileStorageServiceInterface;
use App\Services\Contracts\KamarServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Throwable;

class KamarService implements KamarServiceInterface
{
    public function __construct(
        protected KamarRepositoryInterface $kamarRepository,
        protected KostRepositoryInterface $kostRepository,
        protected FileStorageServiceInterface $fileStorage
    ) {}

    public function lihatSemua(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->kamarRepository->paginateAll($filters, $perPage);
    }

    public function lihatByKost(string $kostId, array $filters = [], int $perPage = 15, ?User $ownerActor = null): LengthAwarePaginator
    {
        /** @var Kost $kost */
        $kost = $this->kostRepository->findOrFail($kostId);

        if ($ownerActor !== null) {
            Gate::forUser($ownerActor)->authorize('viewOwned', $kost);
        }

        return $this->kamarRepository->getByKost($kostId, $filters, $perPage);
    }

    public function lihatByOwner(User $owner, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        if (!empty($filters['kost_id'])) {
            /** @var Kost $kost */
            $kost = $this->kostRepository->findOrFail((string) $filters['kost_id']);
            Gate::forUser($owner)->authorize('viewOwned', $kost);
        }

        return $this->kamarRepository->getByOwner($owner->id, $filters, $perPage);
    }

    public function ringkasanByOwner(User $owner, array $filters = []): array
    {
        if (!empty($filters['kost_id'])) {
            /** @var Kost $kost */
            $kost = $this->kostRepository->findOrFail((string) $filters['kost_id']);
            Gate::forUser($owner)->authorize('viewOwned', $kost);
        }

        return $this->kamarRepository->getOwnerSummary($owner->id, $filters);
    }

    public function lihatDetail(string $id, ?User $ownerActor = null): Kamar
    {
        /** @var Kamar $kamar */
        $kamar = $this->kamarRepository->findOrFail($id);

        if ($ownerActor !== null) {
            Gate::forUser($ownerActor)->authorize('viewOwned', $kamar);
        }

        return $kamar;
    }

    public function tambahKamar(User $actor, string $kostId, array $data, array $uploadedFiles = []): Kamar
    {
        /** @var Kost $kost */
        $kost = $this->kostRepository->findOrFail($kostId);
        Gate::forUser($actor)->authorize('create', [Kamar::class, $kost]);

        $data['kost_id'] = $kost->kost_id;
        $storedMedia = !empty($uploadedFiles)
            ? $this->fileStorage->storeManyWithMetadata($uploadedFiles, 'kamar')
            : [];

        try {
            return DB::transaction(function () use ($data, $storedMedia, $kost) {
                $kamar = $this->kamarRepository->createKamar($data);

                $fasilitas = $this->extractFasilitasPayload($data);
                if (!is_null($fasilitas)) {
                    $this->kamarRepository->syncFasilitas($kamar, $fasilitas);
                }

                if (!empty($storedMedia)) {
                    $utamaIndex = isset($data['foto_utama_index']) ? (int) $data['foto_utama_index'] : null;
                    $this->kamarRepository->addMedia($kamar, $storedMedia, $utamaIndex);
                }

                $this->kostRepository->syncSummaryFromKamars($kost->kost_id);

                /** @var Kamar */
                return $this->kamarRepository->findOrFail($kamar->kamar_id);
            });
        } catch (Throwable $e) {
            $this->deleteStoredPaths(array_column($storedMedia, 'file_path'));
            throw $e;
        }
    }

    public function ubahKamar(User $actor, string $kamarId, array $data, array $uploadedFiles = []): Kamar
    {
        /** @var Kamar $kamar */
        $kamar = $this->kamarRepository->findOrFail($kamarId);
        Gate::forUser($actor)->authorize('update', $kamar);

        $storedMedia = !empty($uploadedFiles)
            ? $this->fileStorage->storeManyWithMetadata($uploadedFiles, 'kamar')
            : [];
        $deletedPaths = [];

        try {
            $updated = DB::transaction(function () use ($kamar, $data, $storedMedia, &$deletedPaths) {
                $updatedKamar = $this->kamarRepository->updateKamar($kamar->kamar_id, $data);

                $fasilitas = $this->extractFasilitasPayload($data);
                if (!is_null($fasilitas)) {
                    $this->kamarRepository->syncFasilitas($updatedKamar, $fasilitas);
                }

                if (!empty($data['hapus_media_ids'])) {
                    $deletedPaths = $this->kamarRepository->deleteMediaByIds(
                        $updatedKamar,
                        (array) $data['hapus_media_ids']
                    );
                }

                if (!empty($storedMedia)) {
                    $this->kamarRepository->addMedia($updatedKamar, $storedMedia);
                }

                if (!empty($data['foto_utama_id'])) {
                    $this->kamarRepository->setMediaUtama($updatedKamar, (string) $data['foto_utama_id']);
                }

                $this->kostRepository->syncSummaryFromKamars($updatedKamar->kost_id);

                /** @var Kamar */
                return $this->kamarRepository->findOrFail($updatedKamar->kamar_id);
            });
        } catch (Throwable $e) {
            $this->deleteStoredPaths(array_column($storedMedia, 'file_path'));
            throw $e;
        }

        $this->deleteStoredPaths($deletedPaths);

        return $updated;
    }

    public function hapusKamar(User $actor, string $kamarId): bool
    {
        /** @var Kamar $kamar */
        $kamar = $this->kamarRepository->findOrFail($kamarId);
        Gate::forUser($actor)->authorize('delete', $kamar);

        $kostId = $kamar->kost_id;
        $mediaPaths = $kamar->media->pluck('file_path')->filter()->values()->all();

        $deleted = DB::transaction(function () use ($kamar, $kostId) {
            $result = $this->kamarRepository->delete($kamar);
            $this->kostRepository->syncSummaryFromKamars($kostId);

            return $result;
        });

        if ($deleted) {
            $this->deleteStoredPaths($mediaPaths);
        }

        return $deleted;
    }

    protected function extractFasilitasPayload(array $data): ?array
    {
        $hasKeys = array_key_exists('fasilitas_ids', $data)
            || array_key_exists('fasilitas', $data)
            || array_key_exists('nama_fasilitas', $data);

        if (!$hasKeys) {
            return null;
        }

        $ids = is_array($data['fasilitas_ids'] ?? null) ? $data['fasilitas_ids'] : [];
        $names = [];

        foreach (['fasilitas', 'nama_fasilitas'] as $key) {
            $val = $data[$key] ?? null;
            if (is_array($val)) {
                $names = array_merge($names, $val);
            } elseif (is_string($val) && trim($val) !== '') {
                $names = array_merge($names, explode(',', $val));
            }
        }

        return [
            'ids'   => $ids,
            'names' => $names,
        ];
    }

    /**
     * @param array<string> $paths
     */
    protected function deleteStoredPaths(array $paths): void
    {
        foreach ($paths as $path) {
            $this->fileStorage->delete($path);
        }
    }
}
