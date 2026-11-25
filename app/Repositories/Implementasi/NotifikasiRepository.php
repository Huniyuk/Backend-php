<?php

namespace App\Repositories\Implementasi;

use App\Enums\KategoriNotifikasi;
use App\Enums\RoleName;
use App\Models\Notifikasi;
use App\Models\PengaturanNotifikasi;
use App\Models\User;
use App\Repositories\Contracts\NotifikasiRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class NotifikasiRepository implements NotifikasiRepositoryInterface
{
    /**
     * Cek apakah user memiliki peran admin sistem.
     */
    protected function isAdmin(User $user): bool
    {
        return $user->hasRole(RoleName::ADMIN->value);
    }

    public function getNotifikasiForUser(User $user, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Notifikasi::with(['user', 'user.roles']);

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
            $query->where('kategori', $filters['kategori']);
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
        if (!empty($filters['rentang_waktu'])) {
            switch ($filters['rentang_waktu']) {
                case 'hari_ini':
                    $query->whereDate('created_at', now()->today());
                    break;
                case '7_hari':
                    $query->where('created_at', '>=', now()->subDays(7));
                    break;
                case '30_hari':
                    $query->where('created_at', '>=', now()->subDays(30));
                    break;
            }
        }

        // Filter Pencarian
        if (!empty($filters['search'])) {
            $search = '%' . $filters['search'] . '%';
            $query->where(function ($q) use ($search) {
                $q->where('judul', 'like', $search)
                    ->orWhere('pesan', 'like', $search)
                    ->orWhere('referensi_nomor', 'like', $search)
                    ->orWhere('pengirim_nama', 'like', $search)
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', $search)
                            ->orWhere('email', 'like', $search);
                    });
            });
        }

        return $query->latest('created_at')->paginate($perPage);
    }

    public function getUnreadForUser(User $user, int $limit = 5): Collection
    {
        $query = Notifikasi::with(['user', 'user.roles'])->whereNull('dibaca_pada');

        if (!$this->isAdmin($user)) {
            $query->where('user_id', $user->id);
        }

        return $query->latest('created_at')
            ->limit($limit)
            ->get();
    }

    public function countUnreadForUser(User $user): int
    {
        $query = Notifikasi::whereNull('dibaca_pada');

        if (!$this->isAdmin($user)) {
            $query->where('user_id', $user->id);
        }

        return $query->count();
    }

    public function countByCategoryForUser(User $user): array
    {
        $baseQuery = $this->isAdmin($user)
            ? Notifikasi::query()
            : Notifikasi::where('user_id', $user->id);

        return [
            'semua'              => (clone $baseQuery)->count(),
            'tagihan_pembayaran' => (clone $baseQuery)->where('kategori', KategoriNotifikasi::TAGIHAN_PEMBAYARAN->value)->count(),
            'info_kamar'         => (clone $baseQuery)->where('kategori', KategoriNotifikasi::INFO_KAMAR->value)->count(),
            'laporan_keluhan'    => (clone $baseQuery)->where('kategori', KategoriNotifikasi::LAPORAN_KELUHAN->value)->count(),
            'promo_komunitas'    => (clone $baseQuery)->where('kategori', KategoriNotifikasi::PROMO_KOMUNITAS->value)->count(),
        ];
    }

    public function findById(string $id, User $user): ?Notifikasi
    {
        $query = Notifikasi::with(['user', 'user.roles'])->where('id', $id);

        if (!$this->isAdmin($user)) {
            $query->where('user_id', $user->id);
        }

        return $query->first();
    }

    public function markAsRead(string $id, User $user): bool
    {
        $notif = $this->findById($id, $user);
        if (!$notif) {
            return false;
        }

        if (is_null($notif->dibaca_pada)) {
            $notif->update(['dibaca_pada' => now()]);
        }

        return true;
    }

    public function markAllAsRead(User $user): int
    {
        $query = Notifikasi::whereNull('dibaca_pada');

        if (!$this->isAdmin($user)) {
            $query->where('user_id', $user->id);
        }

        return $query->update(['dibaca_pada' => now()]);
    }

    public function delete(string $id, User $user): bool
    {
        $notif = $this->findById($id, $user);
        if (!$notif) {
            return false;
        }

        return (bool) $notif->delete();
    }

    public function create(array $data): Notifikasi
    {
        return Notifikasi::create($data);
    }

    public function createForUsers(array $userIds, array $dataTemplate): int
    {
        $count = 0;
        foreach ($userIds as $userId) {
            $data = $dataTemplate;
            $data['user_id'] = $userId;
            Notifikasi::create($data);
            $count++;
        }
        return $count;
    }

    public function getOrCreatePengaturan(User $user): PengaturanNotifikasi
    {
        return PengaturanNotifikasi::firstOrCreate(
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
}
