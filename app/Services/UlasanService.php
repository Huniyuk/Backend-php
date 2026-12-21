<?php

namespace App\Services;

use App\Enums\RoleName;
use App\Models\Ulasan;
use App\Models\User;
use App\Policies\UlasanPolicy;
use App\Repositories\Interfaces\KostRepositoryInterface;
use App\Repositories\Interfaces\UlasanRepositoryInterface;
use App\Services\Contracts\UlasanServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class UlasanService implements UlasanServiceInterface
{
    public function __construct(
        protected UlasanRepositoryInterface $ulasanRepository,
        protected KostRepositoryInterface $kostRepository
    ) {}

    public function tambahUlasan(User $user, array $data): Ulasan
    {
        $kost = $this->kostRepository->findByName($data['nama_kost']);
        if (!$kost) {
            throw new NotFoundHttpException('Kost tidak ditemukan.');
        }

        /** @var Ulasan $ulasan */
        $ulasan = $this->ulasanRepository->create([
            'kost_users_id' => $user->id,
            'kost_id'       => $kost->kost_id,
            'rating'        => $data['rating'],
            'komentar'      => $data['komentar'],
        ]);

        return $ulasan->load(['kosts', 'users']);
    }

    public function lihatSemuaUlasan(int $perPage = 10): LengthAwarePaginator
    {
        return $this->ulasanRepository->paginateAll($perPage);
    }

    public function updateUlasan(User $user, string $id, array $data): Ulasan
    {
        /** @var Ulasan $ulasan */
        $ulasan = $this->ulasanRepository->findOrFail($id);
        $this->ensureWithinEditWindow($user, $ulasan);
        Gate::forUser($user)->authorize('update', $ulasan);

        $kost = $this->kostRepository->findByName($data['nama_kost']);
        if (!$kost) {
            throw new NotFoundHttpException('Kost tidak ditemukan.');
        }

        /** @var Ulasan $updated */
        $updated = $this->ulasanRepository->update($ulasan, [
            'kost_id'  => $kost->kost_id,
            'rating'   => $data['rating'],
            'komentar' => $data['komentar'],
        ]);

        return $updated->load(['kosts', 'users']);
    }

    public function hapusUlasan(User $user, string $id): bool
    {
        /** @var Ulasan $ulasan */
        $ulasan = $this->ulasanRepository->findOrFail($id);
        $this->ensureWithinEditWindow($user, $ulasan);
        Gate::forUser($user)->authorize('delete', $ulasan);

        return $this->ulasanRepository->delete($ulasan);
    }

    private function ensureWithinEditWindow(User $user, Ulasan $ulasan): void
    {
        if ($user->hasRole(RoleName::ADMIN->value)) {
            return;
        }

        if ($ulasan->kost_users_id !== $user->id) {
            return; // biarkan policy yang memberi pesan 403
        }

        $batas = $ulasan->created_at?->copy()->addMinutes(UlasanPolicy::EDIT_WINDOW_MINUTES);
        if ($batas !== null && now()->greaterThan($batas)) {
            throw ValidationException::withMessages([
                'ulasan' => [
                    'Ulasan hanya dapat diubah atau dihapus dalam '
                    . UlasanPolicy::EDIT_WINDOW_MINUTES
                    . ' menit setelah dibuat.',
                ],
            ]);
        }
    }
}
