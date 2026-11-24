<?php

namespace App\Services\Implementasi;

use App\Enums\KategoriNotifikasi;
use App\Enums\TipeBadgeNotifikasi;
use App\Models\Kost;
use App\Models\Notifikasi;
use App\Models\PengaturanNotifikasi;
use App\Models\TagihanSewa;
use App\Models\User;
use App\Repositories\Contracts\NotifikasiRepositoryInterface;
use App\Services\Contracts\NotifikasiServiceInterface;
use Illuminate\Http\Exceptions\HttpResponseException;
use Symfony\Component\HttpFoundation\Response;

class NotifikasiService implements NotifikasiServiceInterface
{
    public function __construct(
        protected NotifikasiRepositoryInterface $notifikasiRepo
    ) {}

    public function getDaftarNotifikasi(User $user, array $filters = []): array
    {
        $perPage = (int) ($filters['per_page'] ?? 15);
        $paginator = $this->notifikasiRepo->getNotifikasiForUser($user, $filters, $perPage);

        // Group items on this page by period
        $grouped = [
            'hari_ini'   => [],
            'kemarin'    => [],
            'minggu_ini' => [],
            'lebih_lama' => [],
        ];

        foreach ($paginator->items() as $item) {
            $grup = $item->periode_grup;
            if ($grup === 'HARI INI (TERBARU)') {
                $grouped['hari_ini'][] = $item;
            } elseif ($grup === 'KEMARIN') {
                $grouped['kemarin'][] = $item;
            } elseif ($grup === 'MINGGU INI') {
                $grouped['minggu_ini'][] = $item;
            } else {
                $grouped['lebih_lama'][] = $item;
            }
        }

        $unreadCount = $this->notifikasiRepo->countUnreadForUser($user);
        $countsByCategory = $this->notifikasiRepo->countByCategoryForUser($user);

        return [
            'paginator'          => $paginator,
            'grouped'            => $grouped,
            'unread_total'       => $unreadCount,
            'counts_by_category' => $countsByCategory,
        ];
    }

    public function getSummary(User $user): array
    {
        $unreadTotal = $this->notifikasiRepo->countUnreadForUser($user);
        $countsByCategory = $this->notifikasiRepo->countByCategoryForUser($user);
        $latestUnread = $this->notifikasiRepo->getUnreadForUser($user, 5);

        return [
            'unread_total'       => $unreadTotal,
            'counts_by_category' => $countsByCategory,
            'latest_unread'      => $latestUnread,
        ];
    }

    public function getDetail(string $id, User $user): Notifikasi
    {
        $notifikasi = $this->notifikasiRepo->findById($id, $user);

        if (!$notifikasi) {
            throw new HttpResponseException(
                response()->json([
                    'message' => 'Notifikasi tidak ditemukan atau Anda tidak memiliki akses.',
                ], Response::HTTP_NOT_FOUND)
            );
        }

        // Tandai otomatis sudah dibaca jika belum
        if (is_null($notifikasi->dibaca_pada)) {
            $this->notifikasiRepo->markAsRead($id, $user);
            $notifikasi->refresh();
        }

        return $notifikasi;
    }

    public function markAsRead(string $id, User $user): bool
    {
        $notifikasi = $this->notifikasiRepo->findById($id, $user);

        if (!$notifikasi) {
            throw new HttpResponseException(
                response()->json([
                    'message' => 'Notifikasi tidak ditemukan.',
                ], Response::HTTP_NOT_FOUND)
            );
        }

        return $this->notifikasiRepo->markAsRead($id, $user);
    }

    public function markAllAsRead(User $user): int
    {
        return $this->notifikasiRepo->markAllAsRead($user);
    }

    public function delete(string $id, User $user): bool
    {
        $notifikasi = $this->notifikasiRepo->findById($id, $user);

        if (!$notifikasi) {
            throw new HttpResponseException(
                response()->json([
                    'message' => 'Notifikasi tidak ditemukan.',
                ], Response::HTTP_NOT_FOUND)
            );
        }

        return $this->notifikasiRepo->delete($id, $user);
    }

    public function getPengaturan(User $user): PengaturanNotifikasi
    {
        return $this->notifikasiRepo->getOrCreatePengaturan($user);
    }

    public function updatePengaturan(User $user, array $data): PengaturanNotifikasi
    {
        return $this->notifikasiRepo->updatePengaturan($user, $data);
    }

    public function kirimNotifikasi(User $user, array $data): ?Notifikasi
    {
        // Cek pengaturan notifikasi user
        $pengaturan = $this->notifikasiRepo->getOrCreatePengaturan($user);
        $kategori = $data['kategori'] ?? KategoriNotifikasi::INFO_KAMAR->value;

        $isEnabled = match ($kategori) {
            KategoriNotifikasi::TAGIHAN_PEMBAYARAN->value => $pengaturan->notif_tagihan,
            KategoriNotifikasi::LAPORAN_KELUHAN->value    => $pengaturan->notif_laporan,
            KategoriNotifikasi::INFO_KAMAR->value         => $pengaturan->notif_info_kamar,
            KategoriNotifikasi::PROMO_KOMUNITAS->value    => $pengaturan->notif_promo,
            default                                      => true,
        };

        if (!$isEnabled) {
            return null;
        }

        $payload = array_merge([
            'user_id'     => $user->id,
            'warna_badge' => $data['warna_badge'] ?? 'info',
        ], $data);

        return $this->notifikasiRepo->create($payload);
    }

    public function broadcastPengumuman(User $owner, array $data): array
    {
        $kostQuery = Kost::where('user_id', $owner->id);
        if (!empty($data['kost_id'])) {
            $kostQuery->where('kost_id', $data['kost_id']);
        }
        $ownerKostIds = $kostQuery->pluck('kost_id')->toArray();

        // Cari user penghuni yang terdaftar di kost owner melalui TagihanSewa
        $tenantUserIds = TagihanSewa::whereIn('kost_id', $ownerKostIds)
            ->pluck('user_id')
            ->unique()
            ->toArray();

        if (empty($tenantUserIds)) {
            return [
                'recipient_count' => 0,
                'message'         => 'Tidak ada penghuni aktif yang ditemukan di kost ini.',
            ];
        }

        $template = [
            'kategori'        => KategoriNotifikasi::INFO_KAMAR->value,
            'tipe_badge'      => TipeBadgeNotifikasi::PENGUMUMAN_KOS->value,
            'label_badge'     => $data['label_badge'] ?? 'PENGUMUMAN KOS',
            'warna_badge'     => 'info',
            'judul'           => $data['judul'],
            'pesan'           => $data['pesan'],
            'pengirim_nama'   => $owner->name ?? 'Pengelola Utama',
            'actions'         => $data['actions'] ?? [
                [
                    'label'      => 'Saya Mengerti',
                    'tipe'       => 'link',
                    'action_key' => 'saya_mengerti',
                    'url'        => null,
                ]
            ],
            'referensi_tipe'  => 'pengumuman',
            'referensi_id'    => $data['kost_id'] ?? ($ownerKostIds[0] ?? null),
            'referensi_nomor' => null,
            'data_tambahan'   => $data['data_tambahan'] ?? null,
        ];

        $sentCount = $this->notifikasiRepo->createForUsers($tenantUserIds, $template);

        return [
            'recipient_count' => $sentCount,
            'message'         => "Pengumuman berhasil dikirim ke {$sentCount} penghuni.",
        ];
    }
}
