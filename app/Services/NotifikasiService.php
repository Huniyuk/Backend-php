<?php

namespace App\Services;

use App\Enums\KategoriNotifikasi;
use App\Enums\TipeBadgeNotifikasi;
use App\Models\Notifikasi;
use App\Models\PengaturanNotifikasi;
use App\Models\User;
use App\Repositories\Interfaces\NotifikasiRepositoryInterface;
use App\Services\Contracts\NotifikasiServiceInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class NotifikasiService implements NotifikasiServiceInterface
{
    public function __construct(
        protected NotifikasiRepositoryInterface $notifikasiRepo
    ) {}

    public function getDaftarNotifikasi(User $user, array $filters = []): array
    {
        $perPage = (int) ($filters['per_page'] ?? 15);
        $paginator = $this->notifikasiRepo->getNotifikasiForUser($user, $filters, $perPage);

        $grouped = [
            'hari_ini'   => [],
            'kemarin'    => [],
            'minggu_ini' => [],
            'lebih_lama' => [],
        ];

        foreach ($paginator->items() as $item) {
            match ($item->periode_grup) {
                'HARI INI (TERBARU)' => $grouped['hari_ini'][] = $item,
                'KEMARIN'            => $grouped['kemarin'][] = $item,
                'MINGGU INI'         => $grouped['minggu_ini'][] = $item,
                default              => $grouped['lebih_lama'][] = $item,
            };
        }

        return [
            'paginator'          => $paginator,
            'grouped'            => $grouped,
            'unread_total'       => $this->notifikasiRepo->countUnreadForUser($user),
            'counts_by_category' => $this->notifikasiRepo->countByCategoryForUser($user),
        ];
    }

    public function getSummary(User $user): array
    {
        return [
            'unread_total'       => $this->notifikasiRepo->countUnreadForUser($user),
            'counts_by_category' => $this->notifikasiRepo->countByCategoryForUser($user),
            'latest_unread'      => $this->notifikasiRepo->getUnreadForUser($user, 5),
        ];
    }

    public function getDetail(string $id, User $user): Notifikasi
    {
        $notifikasi = $this->notifikasiRepo->findByIdForUser($id, $user);

        if (!$notifikasi) {
            throw new NotFoundHttpException('Notifikasi tidak ditemukan atau Anda tidak memiliki akses.');
        }

        if (is_null($notifikasi->dibaca_pada) && $notifikasi->user_id === $user->id) {
            $this->notifikasiRepo->markAsRead($id, $user);
            $notifikasi->refresh();
        }

        return $notifikasi;
    }

    public function markAsRead(string $id, User $user): bool
    {
        $notifikasi = $this->notifikasiRepo->findByIdForUser($id, $user);

        if (!$notifikasi || $notifikasi->user_id !== $user->id) {
            throw new NotFoundHttpException('Notifikasi tidak ditemukan.');
        }

        return $this->notifikasiRepo->markAsRead($id, $user);
    }

    public function markAllAsRead(User $user, ?string $kategori = null): int
    {
        return $this->notifikasiRepo->markAllAsRead($user, $kategori);
    }

    public function delete(string $id, User $user): bool
    {
        $notifikasi = $this->notifikasiRepo->findByIdForUser($id, $user);

        if (!$notifikasi || $notifikasi->user_id !== $user->id) {
            throw new NotFoundHttpException('Notifikasi tidak ditemukan.');
        }

        return $this->notifikasiRepo->deleteForUser($id, $user);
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

        /** @var Notifikasi */
        return $this->notifikasiRepo->create(array_merge([
            'user_id'     => $user->id,
            'warna_badge' => $data['warna_badge'] ?? 'info',
        ], $data));
    }

    public function broadcastPengumuman(User $owner, array $data): array
    {
        $tenantUserIds = $this->notifikasiRepo->getTenantUserIdsByOwner($owner, $data['kost_id'] ?? null);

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
                ],
            ],
            'referensi_tipe'  => 'pengumuman',
            'referensi_id'    => $data['kost_id'] ?? null,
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
