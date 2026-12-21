<?php

namespace App\Repositories;

use App\Enums\KategoriNotifikasi;
use App\Enums\RoleName;
use App\Enums\TipeBadgeNotifikasi;
use App\Models\Kost;
use App\Models\Notifikasi;
use App\Models\PengaturanNotifikasi;
use App\Models\TagihanSewa;
use App\Models\User;
use App\Repositories\Interfaces\NotifikasiRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class NotifikasiRepository extends BaseRepository implements NotifikasiRepositoryInterface
{
    public function __construct(
        Notifikasi $model,
        protected PengaturanNotifikasi $pengaturanModel,
        protected Kost $kostModel,
        protected TagihanSewa $tagihanModel
    ) {
        parent::__construct($model);
    }

    /**
     * Cek apakah user memiliki peran admin sistem.
     */
    protected function isAdmin(User $user): bool
    {
        return $user->hasRole(RoleName::ADMIN->value);
    }

    public function getNotifikasiForUser(User $user, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $perPage = min(max((int) ($filters['per_page'] ?? $perPage), 1), 100);
        $page = !empty($filters['page']) ? (int) $filters['page'] : null;
        $query = $this->model->newQuery()->with(['user', 'user.roles']);

        // Jika bukan admin, hanya ambil notifikasi miliknya sendiri
        if (!$this->isAdmin($user)) {
            $query->where('user_id', $user->id);
        } else {
            // Khusus admin: dapat memfilter berdasarkan user_id atau role jika disediakan
            if (!empty($filters['user_id'])) {
                $query->where('user_id', $filters['user_id']);
            }
            if (!empty($filters['role'])) {
                $role = $filters['role'];
                $query->whereHas('user', function ($uq) use ($role) {
                    $uq->whereHas('roles', fn($rq) => $rq->where('name', $role));
                });
            }
        }

        // Filter Kategori (tab)
        if (!empty($filters['kategori']) && $filters['kategori'] !== KategoriNotifikasi::SEMUA->value) {
            $this->applyCategoryFilter($query, (string) $filters['kategori']);
        }

        // Filter Status Pembacaan
        if (!empty($filters['status'])) {
            if ($filters['status'] === 'belum_dibaca') {
                $query->whereNull('dibaca_pada');
            } elseif ($filters['status'] === 'sudah_dibaca') {
                $query->whereNotNull('dibaca_pada');
            }
        }

        // Filter Rentang Waktu
        $rentangWaktu = $filters['rentang_waktu'] ?? $filters['waktu'] ?? null;
        if (!empty($rentangWaktu)) {
            match ($rentangWaktu) {
                'hari_ini' => $query->whereDate('created_at', now()->today()),
                'kemarin'  => $query->whereDate('created_at', now()->subDay()->toDateString()),
                '7_hari'   => $query->where('created_at', '>=', now()->subDays(7)),
                '30_hari'  => $query->where('created_at', '>=', now()->subDays(30)),
                default    => null,
            };
        }

        // Filter Pencarian
        $searchTerm = $filters['search'] ?? $filters['q'] ?? null;
        if (!empty($searchTerm)) {
            $search = '%' . $searchTerm . '%';
            $query->where(function ($q) use ($search) {
                $q->where('judul', 'like', $search)
                    ->orWhere('pesan', 'like', $search)
                    ->orWhere('label_badge', 'like', $search)
                    ->orWhere('tipe_badge', 'like', $search)
                    ->orWhere('referensi_nomor', 'like', $search)
                    ->orWhere('pengirim_nama', 'like', $search)
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', $search)
                            ->orWhere('email', 'like', $search);
                    });
            });
        }

        return $query->latest('created_at')->paginate(
            perPage: $perPage,
            columns: ['*'],
            pageName: 'page',
            page: $page
        )->withQueryString();
    }

    public function getUnreadForUser(User $user, int $limit = 5): Collection
    {
        $query = $this->model->newQuery()->with(['user', 'user.roles'])->whereNull('dibaca_pada');

        if (!$this->isAdmin($user)) {
            $query->where('user_id', $user->id);
        }

        return $query->latest('created_at')
            ->limit($limit)
            ->get();
    }

    public function countUnreadForUser(User $user): int
    {
        $query = $this->model->newQuery()->whereNull('dibaca_pada');

        if (!$this->isAdmin($user)) {
            $query->where('user_id', $user->id);
        }

        return $query->count();
    }

    public function countByCategoryForUser(User $user): array
    {
        $baseQuery = $this->isAdmin($user)
            ? $this->model->newQuery()
            : $this->model->newQuery()->where('user_id', $user->id);

        $tagihanQuery = clone $baseQuery;
        $this->applyCategoryFilter($tagihanQuery, KategoriNotifikasi::TAGIHAN_PEMBAYARAN->value);

        $infoKamarQuery = clone $baseQuery;
        $this->applyCategoryFilter($infoKamarQuery, KategoriNotifikasi::INFO_KAMAR->value);

        $laporanQuery = clone $baseQuery;
        $this->applyCategoryFilter($laporanQuery, KategoriNotifikasi::LAPORAN_KELUHAN->value);

        $promoQuery = clone $baseQuery;
        $this->applyCategoryFilter($promoQuery, KategoriNotifikasi::PROMO_KOMUNITAS->value);

        return [
            'semua'              => (clone $baseQuery)->count(),
            'tagihan_pembayaran' => $tagihanQuery->count(),
            'info_kamar'         => $infoKamarQuery->count(),
            'laporan_keluhan'    => $laporanQuery->count(),
            'promo_komunitas'    => $promoQuery->count(),
        ];
    }

    public function findByIdForUser(string $id, User $user): ?Notifikasi
    {
        $query = $this->model->newQuery()->with(['user', 'user.roles'])->where('id', $id);

        if (!$this->isAdmin($user)) {
            $query->where('user_id', $user->id);
        }

        return $query->first();
    }

    /**
     * Cari notifikasi yang benar-benar milik user (tanpa bypass admin).
     * Dipakai untuk aksi mutasi agar admin tidak dapat mengubah notifikasi user lain.
     */
    protected function findOwnedByUser(string $id, User $user): ?Notifikasi
    {
        return $this->model->newQuery()
            ->with(['user', 'user.roles'])
            ->where('id', $id)
            ->where('user_id', $user->id)
            ->first();
    }

    public function markAsRead(string $id, User $user): bool
    {
        $notif = $this->findOwnedByUser($id, $user);
        if (!$notif) {
            return false;
        }

        if (is_null($notif->dibaca_pada)) {
            $notif->update(['dibaca_pada' => now()]);
        }

        return true;
    }

    public function markAllAsRead(User $user, ?string $kategori = null): int
    {
        $query = $this->model->newQuery()
            ->where('user_id', $user->id)
            ->whereNull('dibaca_pada');

        if (!empty($kategori) && $kategori !== KategoriNotifikasi::SEMUA->value) {
            $this->applyCategoryFilter($query, $kategori);
        }

        return $query->update(['dibaca_pada' => now()]);
    }

    /**
     * Terapkan filter kategori notifikasi secara konsisten untuk daftar, counter, dan mark-all-read.
     */
    protected function applyCategoryFilter(Builder $query, string $kategori): void
    {
        match ($kategori) {
            KategoriNotifikasi::TAGIHAN_PEMBAYARAN->value => $query->whereIn('kategori', [
                KategoriNotifikasi::TAGIHAN_PEMBAYARAN->value,
                KategoriNotifikasi::KEUANGAN->value,
                KategoriNotifikasi::BOOKING->value,
            ]),
            KategoriNotifikasi::LAPORAN_KELUHAN->value => $query->where(function (Builder $q): void {
                $q->whereIn('kategori', [
                    KategoriNotifikasi::LAPORAN_KELUHAN->value,
                    KategoriNotifikasi::MODERASI->value,
                ])
                    ->orWhere('tipe_badge', TipeBadgeNotifikasi::LAPORAN_BARU->value)
                    ->orWhere('referensi_tipe', 'laporan_kerusakan');
            }),
            KategoriNotifikasi::INFO_KAMAR->value => $query
                ->whereIn('kategori', [
                    KategoriNotifikasi::INFO_KAMAR->value,
                    KategoriNotifikasi::PROPERTI->value,
                    KategoriNotifikasi::VERIFIKASI->value,
                    KategoriNotifikasi::PENGHUNI->value,
                ])
                ->where(function (Builder $q): void {
                    $q->whereNull('tipe_badge')
                        ->orWhere('tipe_badge', '!=', TipeBadgeNotifikasi::LAPORAN_BARU->value);
                })
                ->where(function (Builder $q): void {
                    $q->whereNull('referensi_tipe')
                        ->orWhere('referensi_tipe', '!=', 'laporan_kerusakan');
                }),
            KategoriNotifikasi::PROMO_KOMUNITAS->value => $query->where('kategori', KategoriNotifikasi::PROMO_KOMUNITAS->value),
            default                                   => $query->where('kategori', $kategori),
        };
    }

    public function deleteForUser(string $id, User $user): bool
    {
        $notif = $this->findOwnedByUser($id, $user);
        if (!$notif) {
            return false;
        }

        return (bool) $notif->delete();
    }

    public function createForUsers(array $userIds, array $dataTemplate): int
    {
        $count = 0;
        foreach ($userIds as $userId) {
            $data = $dataTemplate;
            $data['user_id'] = $userId;
            $this->create($data);
            $count++;
        }

        return $count;
    }

    public function getOrCreatePengaturan(User $user): PengaturanNotifikasi
    {
        return $this->pengaturanModel->newQuery()->firstOrCreate(
            ['user_id' => $user->id],
            [
                'notif_tagihan'    => true,
                'notif_laporan'    => true,
                'notif_info_kamar' => true,
                'notif_promo'      => true,
                'email_notif'      => true,
                'whatsapp_notif'   => false,
            ]
        );
    }

    public function updatePengaturan(User $user, array $data): PengaturanNotifikasi
    {
        $pengaturan = $this->getOrCreatePengaturan($user);
        $pengaturan->update($data);

        return $pengaturan->fresh();
    }

    public function getTenantUserIdsByOwner(User $owner, ?string $kostId = null): array
    {
        $kostQuery = $this->kostModel->newQuery()->where('user_id', $owner->id);
        if (!empty($kostId)) {
            $kostQuery->where('kost_id', $kostId);
        }

        $ownerKostIds = $kostQuery->pluck('kost_id')->toArray();
        if (empty($ownerKostIds)) {
            return [];
        }

        return $this->tagihanModel->newQuery()
            ->whereIn('kost_id', $ownerKostIds)
            ->pluck('user_id')
            ->unique()
            ->values()
            ->toArray();
    }
}
