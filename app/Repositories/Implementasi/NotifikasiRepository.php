<?php

namespace App\Repositories\Implementasi;

use App\Enums\KategoriNotifikasi;
use App\Models\Notifikasi;
use App\Models\PengaturanNotifikasi;
use App\Models\User;
use App\Repositories\Contracts\NotifikasiRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class NotifikasiRepository implements NotifikasiRepositoryInterface
{
    public function getNotifikasiForUser(User $user, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Notifikasi::where('user_id', $user->id);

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
                    ->orWhere('pengirim_nama', 'like', $search);
            });
        }

        return $query->latest('created_at')->paginate($perPage);
    }

    public function getUnreadForUser(User $user, int $limit = 5): Collection
    {
        return Notifikasi::where('user_id', $user->id)
            ->whereNull('dibaca_pada')
            ->latest('created_at')
            ->limit($limit)
            ->get();
    }

    public function countUnreadForUser(User $user): int
    {
        return Notifikasi::where('user_id', $user->id)
            ->whereNull('dibaca_pada')
            ->count();
    }

    public function countByCategoryForUser(User $user): array
    {
        $baseQuery = Notifikasi::where('user_id', $user->id);

        $counts = [
            'semua'              => (clone $baseQuery)->count(),
            'tagihan_pembayaran' => (clone $baseQuery)->where('kategori', KategoriNotifikasi::TAGIHAN_PEMBAYARAN->value)->count(),
            'info_kamar'         => (clone $baseQuery)->where('kategori', KategoriNotifikasi::INFO_KAMAR->value)->count(),
            'laporan_keluhan'    => (clone $baseQuery)->where('kategori', KategoriNotifikasi::LAPORAN_KELUHAN->value)->count(),
            'promo_komunitas'    => (clone $baseQuery)->where('kategori', KategoriNotifikasi::PROMO_KOMUNITAS->value)->count(),
        ];

        return $counts;
    }

    public function findById(string $id, User $user): ?Notifikasi
    {
        return Notifikasi::where('user_id', $user->id)
            ->where('id', $id)
            ->first();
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
        return Notifikasi::where('user_id', $user->id)
            ->whereNull('dibaca_pada')
            ->update(['dibaca_pada' => now()]);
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
