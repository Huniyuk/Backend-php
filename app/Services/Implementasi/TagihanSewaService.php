<?php

namespace App\Services\Implementasi;

use App\Enums\KategoriNotifikasi;
use App\Enums\RoleName;
use App\Enums\StatusTagihan;
use App\Enums\StatusTransaksi;
use App\Enums\TipeBadgeNotifikasi;
use App\Models\TagihanSewa;
use App\Models\User;
use App\Repositories\Contracts\TagihanSewaRepositoryInterface;
use App\Services\Contracts\NotifikasiServiceInterface;
use App\Services\Contracts\PaymentGatewayServiceInterface;
use App\Services\Contracts\TagihanSewaServiceInterface;
use App\Services\Contracts\WhatsAppNotificationServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class TagihanSewaService implements TagihanSewaServiceInterface
{
    public function __construct(
        protected TagihanSewaRepositoryInterface $tagihanRepository,
        protected PaymentGatewayServiceInterface $paymentGateway
    ) {}

    public function getTagihanAktif(User $user): ?TagihanSewa
    {
        return $this->tagihanRepository->getTagihanAktifByUser($user->id);
    }

    public function getDetailTagihan(string $id, User $currentUser): TagihanSewa
    {
        $tagihan = $this->tagihanRepository->findById($id);

        if (!$tagihan) {
            throw new NotFoundHttpException('Tagihan sewa tidak ditemukan.');
        }

        $this->authorizeAccess($tagihan, $currentUser);

        return $tagihan;
    }

    public function checkout(string $id, User $user, string $metode): array
    {
        $tagihan = $this->tagihanRepository->findById($id);

        if (!$tagihan) {
            throw new NotFoundHttpException('Tagihan sewa tidak ditemukan.');
        }

        if ($tagihan->user_id !== $user->id) {
            throw new AccessDeniedHttpException('Anda tidak berhak membayar tagihan ini.');
        }

        if ($tagihan->status === StatusTagihan::LUNAS->value) {
            throw new UnprocessableEntityHttpException('Tagihan ini sudah lunas.');
        }

        return DB::transaction(function () use ($tagihan, $metode) {
            $chargeData = $this->paymentGateway->createCharge($tagihan, $metode);

            $transaksi = $this->tagihanRepository->createTransaksi([
                'tagihan_id'        => $tagihan->id,
                'order_id'          => $chargeData['order_id'],
                'metode_pembayaran' => $chargeData['metode_pembayaran'],
                'tipe_pembayaran'   => $chargeData['tipe_pembayaran'],
                'nomor_va'          => $chargeData['nomor_va'],
                'bank'              => $chargeData['bank'],
                'qr_code_url'       => $chargeData['qr_code_url'],
                'deeplink_url'      => $chargeData['deeplink_url'],
                'nominal'           => $tagihan->total_tagihan,
                'status_transaksi'  => StatusTransaksi::PENDING->value,
                'waktu_kadaluarsa'  => $chargeData['waktu_kadaluarsa'],
                'payload_gateway'   => $chargeData['raw_response'],
            ]);

            $updatedTagihan = $this->tagihanRepository->update($tagihan->id, [
                'status' => StatusTagihan::SEDANG_DIPROSES->value,
            ]);

            return [
                'tagihan'   => $updatedTagihan,
                'transaksi' => $transaksi,
            ];
        });
    }

    public function cekStatusPembayaran(string $id, User $user): TagihanSewa
    {
        $tagihan = $this->tagihanRepository->findById($id);

        if (!$tagihan) {
            throw new NotFoundHttpException('Tagihan sewa tidak ditemukan.');
        }

        $this->authorizeAccess($tagihan, $user);

        return $tagihan;
    }

    public function getRiwayat(User $user, array $filters = [], int $perPage = 10): array
    {
        $statistik = $this->tagihanRepository->getStatistikByUser($user->id);
        $riwayat = $this->tagihanRepository->getRiwayatByUser($user->id, $filters, $perPage);

        return [
            'statistik' => $statistik,
            'riwayat'   => $riwayat,
        ];
    }

    public function toggleAutoDebit(string $id, User $user, bool $status): TagihanSewa
    {
        $tagihan = $this->tagihanRepository->findById($id);

        if (!$tagihan) {
            throw new NotFoundHttpException('Tagihan sewa tidak ditemukan.');
        }

        if ($tagihan->user_id !== $user->id) {
            throw new AccessDeniedHttpException('Anda tidak berhak mengubah preferensi tagihan ini.');
        }

        return $this->tagihanRepository->update($id, [
            'auto_debit' => $status,
        ]);
    }

    public function handleWebhook(array $payload): array
    {
        $orderId = $payload['order_id'] ?? null;

        if (!$orderId) {
            return [
                'status'  => 'ok',
                'message' => 'Ping notification received successfully.',
            ];
        }

        $transaksi = $this->tagihanRepository->findTransaksiByOrderId($orderId);

        if (!$transaksi) {
            // Menerima ping uji coba dari tombol "Test notification URL" Midtrans
            return [
                'status'  => 'ok',
                'message' => "Test notification diterima untuk order ID: {$orderId}.",
            ];
        }

        $transactionStatus = $payload['transaction_status'] ?? '';
        $fraudStatus = $payload['fraud_status'] ?? 'accept';

        $isSettled = in_array($transactionStatus, ['settlement', 'capture'], true) && $fraudStatus === 'accept';
        $isExpired = $transactionStatus === 'expire';
        $isCancelled = in_array($transactionStatus, ['cancel', 'deny'], true);

        return DB::transaction(function () use ($transaksi, $isSettled, $isExpired, $isCancelled, $payload, $transactionStatus) {
            $tagihan = $transaksi->tagihan;

            if ($isSettled) {
                $this->tagihanRepository->updateTransaksi($transaksi->id, [
                    'status_transaksi' => StatusTransaksi::SETTLEMENT->value,
                    'waktu_pembayaran' => now(),
                    'payload_gateway'  => $payload,
                ]);

                $nomorInvoice = $tagihan->nomor_invoice ?: TagihanSewa::generateNomorInvoice();

                $this->tagihanRepository->update($tagihan->id, [
                    'status'        => StatusTagihan::LUNAS->value,
                    'nomor_invoice' => $nomorInvoice,
                    'tanggal_bayar' => now(),
                ]);

                try {
                    $userPenghuni = $tagihan->user;
                    if ($userPenghuni) {
                        $notifService = app(NotifikasiServiceInterface::class);
                        $notifService->kirimNotifikasi($userPenghuni, [
                            'kategori'        => KategoriNotifikasi::TAGIHAN_PEMBAYARAN->value,
                            'tipe_badge'      => TipeBadgeNotifikasi::PEMBAYARAN_LUNAS->value,
                            'label_badge'     => 'PEMBAYARAN LUNAS',
                            'warna_badge'     => 'success',
                            'judul'           => 'Pembayaran Sewa ' . $tagihan->kamar_nomor . ' Terverifikasi',
                            'pesan'           => "Kwitansi digital resmi nomor #{$nomorInvoice} senilai Rp " . number_format($tagihan->total_tagihan, 0, ',', '.') . " telah lunas dan siap diunduh untuk arsip Anda.",
                            'referensi_tipe'  => 'tagihan_sewa',
                            'referensi_id'    => $tagihan->id,
                            'referensi_nomor' => $nomorInvoice,
                            'pengirim_nama'   => 'Sistem HuniYuk',
                            'actions'         => [
                                [
                                    'label'      => 'Unduh Kuitansi (PDF)',
                                    'tipe'       => 'outline',
                                    'action_key' => 'unduh_kuitansi',
                                    'url'        => "/api/penghuni/tagihan/{$tagihan->id}/kuitansi",
                                    'extra_info' => 'Ukuran: 164 KB',
                                ],
                            ],
                        ]);
                    }

                    $ownerUser = $tagihan->kost?->user;
                    if ($ownerUser) {
                        $notifService->kirimNotifikasi($ownerUser, [
                            'kategori'        => KategoriNotifikasi::KEUANGAN->value,
                            'tipe_badge'      => TipeBadgeNotifikasi::DANA_MASUK->value,
                            'label_badge'     => 'DANA MASUK',
                            'warna_badge'     => 'success',
                            'judul'           => "Pembayaran Sewa Diterima — {$tagihan->kamar_nomor}",
                            'pesan'           => "Pembayaran sewa senilai Rp " . number_format($tagihan->total_tagihan, 0, ',', '.') . " untuk {$tagihan->kamar_nomor} dari " . ($tagihan->user?->name ?? 'Penghuni') . " telah berhasil diterima.",
                            'referensi_tipe'  => 'tagihan_sewa',
                            'referensi_id'    => $tagihan->id,
                            'referensi_nomor' => $nomorInvoice,
                            'pengirim_nama'   => 'Sistem Pembayaran HuniYuk',
                            'actions'         => [
                                [
                                    'label'      => 'Detail Tagihan',
                                    'tipe'       => 'primary',
                                    'action_key' => 'detail_tagihan',
                                    'url'        => "/api/owner/tagihan/{$tagihan->id}",
                                ],
                            ],
                        ]);
                    }
                } catch (\Throwable) {
                }

                try {
                    $waService = app(WhatsAppNotificationServiceInterface::class);
                    $waService->sendPembayaranLunasNotification($tagihan);
                } catch (\Throwable) {
                }

                return [
                    'status'        => 'success',
                    'message'       => 'Pembayaran berhasil dikonfirmasi dan status diubah menjadi LUNAS.',
                    'nomor_invoice' => $nomorInvoice,
                ];
            }

            if ($isExpired) {
                $this->tagihanRepository->updateTransaksi($transaksi->id, [
                    'status_transaksi' => StatusTransaksi::EXPIRE->value,
                    'payload_gateway'  => $payload,
                ]);

                $this->tagihanRepository->update($tagihan->id, [
                    'status' => StatusTagihan::MENUNGGU_PEMBAYARAN->value,
                ]);

                try {
                    $userPenghuni = $tagihan->user;
                    if ($userPenghuni) {
                        $notifService = app(NotifikasiServiceInterface::class);
                        $notifService->kirimNotifikasi($userPenghuni, [
                            'kategori'        => KategoriNotifikasi::TAGIHAN_PEMBAYARAN->value,
                            'tipe_badge'      => TipeBadgeNotifikasi::PEMBAYARAN_EXPIRED->value,
                            'label_badge'     => 'KADALUARSA',
                            'warna_badge'     => 'danger',
                            'judul'           => 'Pembayaran Tagihan Kadaluarsa',
                            'pesan'           => "Batas waktu pembayaran tagihan sewa untuk {$tagihan->kamar_nomor} telah berakhir. Silakan checkout ulang untuk membuat kode pembayaran baru.",
                            'referensi_tipe'  => 'tagihan_sewa',
                            'referensi_id'    => $tagihan->id,
                            'referensi_nomor' => $tagihan->nomor_tagihan,
                            'pengirim_nama'   => 'Sistem Pembayaran HuniYuk',
                            'actions'         => [
                                [
                                    'label'      => 'Bayar Ulang',
                                    'tipe'       => 'primary',
                                    'action_key' => 'bayar_sekarang',
                                    'url'        => "/api/penghuni/tagihan/{$tagihan->id}/checkout",
                                ],
                            ],
                        ]);
                    }
                } catch (\Throwable) {
                }

                return [
                    'status'  => 'expired',
                    'message' => 'Waktu transaksi telah kadaluarsa.',
                ];
            }

            if ($isCancelled) {
                $this->tagihanRepository->updateTransaksi($transaksi->id, [
                    'status_transaksi' => StatusTransaksi::CANCEL->value,
                    'payload_gateway'  => $payload,
                ]);

                return [
                    'status'  => 'cancelled',
                    'message' => 'Transaksi dibatalkan atau ditolak.',
                ];
            }

            return [
                'status'  => $transactionStatus,
                'message' => 'Status transaksi diperbarui.',
            ];
        });
    }

    public function buatTagihan(User $owner, array $data): TagihanSewa
    {
        $kostId = $data['kost_id'];

        if (!$owner->hasRole(RoleName::ADMIN->value)) {
            $ownerKost = $owner->kosts()->where('kost_id', $kostId)->first()
                ?? ($owner->kost?->kost_id === $kostId ? $owner->kost : null);

            if (!$ownerKost) {
                throw new AccessDeniedHttpException('Anda bukan pemilik dari kost ini.');
            }
        }

        $subtotal = ($data['biaya_sewa'] ?? 0)
            + ($data['biaya_listrik_air'] ?? 0)
            + ($data['biaya_kebersihan_keamanan'] ?? 0);
        $diskon = $data['diskon'] ?? 0;
        $data['total_tagihan'] = max(0, $subtotal - $diskon);
        $data['status'] = StatusTagihan::MENUNGGU_PEMBAYARAN->value;

        $tagihan = $this->tagihanRepository->create($data);

        try {
            $userPenghuni = $tagihan->user;
            if ($userPenghuni) {
                $notifService = app(NotifikasiServiceInterface::class);
                $notifService->kirimNotifikasi($userPenghuni, [
                    'kategori'        => KategoriNotifikasi::TAGIHAN_PEMBAYARAN->value,
                    'tipe_badge'      => TipeBadgeNotifikasi::JATUH_TEMPO->value,
                    'label_badge'     => 'JATUH TEMPO',
                    'warna_badge'     => 'danger',
                    'judul'           => 'Tagihan Sewa ' . $tagihan->kamar_nomor . ' Telah Terbit',
                    'pesan'           => "Tagihan sewa untuk {$tagihan->kamar_nomor} sebesar Rp " . number_format($tagihan->total_tagihan, 0, ',', '.') . " jatuh tempo pada tanggal " . $tagihan->jatuh_tempo->format('d M Y') . ". Segera lakukan pembayaran untuk menghindari denda keterlambatan.",
                    'referensi_tipe'  => 'tagihan_sewa',
                    'referensi_id'    => $tagihan->id,
                    'referensi_nomor' => $tagihan->nomor_tagihan,
                    'pengirim_nama'   => $owner->name ?? 'Pengelola Kos',
                    'actions'         => [
                        [
                            'label'      => 'Bayar Sekarang',
                            'tipe'       => 'primary',
                            'action_key' => 'bayar_sekarang',
                            'url'        => "/api/penghuni/tagihan/{$tagihan->id}/checkout",
                        ],
                        [
                            'label'      => 'Lihat Rincian Tagihan',
                            'tipe'       => 'link',
                            'action_key' => 'lihat_tagihan',
                            'url'        => "/api/penghuni/tagihan/{$tagihan->id}",
                        ],
                    ],
                ]);
            }
        } catch (\Throwable) {
        }

        try {
            $waService = app(WhatsAppNotificationServiceInterface::class);
            $waService->sendTagihanBaruNotification($tagihan);
        } catch (\Throwable) {
        }

        return $tagihan;
    }

    public function getTagihanOwner(User $owner, array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        return $this->tagihanRepository->getTagihanByOwner($owner->id, $filters, $perPage);
    }

    public function generateTagihanBerkala(int $daysAhead = 7): array
    {
        $candidates = $this->tagihanRepository->getTagihanPerluPerpanjangan($daysAhead);

        $created = [];
        $processedRooms = [];

        foreach ($candidates as $tagihan) {
            $roomKey = "{$tagihan->user_id}_{$tagihan->kost_id}_{$tagihan->kamar_nomor}";

            if (isset($processedRooms[$roomKey])) {
                continue;
            }
            $processedRooms[$roomKey] = true;

            $nextPeriodeMulai = $tagihan->periode_sewa_selesai->copy()->addDay();

            if ($this->tagihanRepository->existsTagihanBerikutnya(
                $tagihan->user_id,
                $tagihan->kost_id,
                $tagihan->kamar_nomor,
                $nextPeriodeMulai
            )) {
                continue;
            }

            $nextPeriodeSelesai = $nextPeriodeMulai->copy()->addMonth()->subDay();
            $jatuhTempo = $nextPeriodeMulai->copy()->setTime(23, 59, 59);

            $subtotal = $tagihan->biaya_sewa + $tagihan->biaya_listrik_air + $tagihan->biaya_kebersihan_keamanan;
            $diskon = 0;
            $totalTagihan = max(0, $subtotal - $diskon);

            $tagihanBaru = $this->tagihanRepository->create([
                'user_id'                   => $tagihan->user_id,
                'kost_id'                   => $tagihan->kost_id,
                'kamar_nomor'               => $tagihan->kamar_nomor,
                'periode_sewa_mulai'        => $nextPeriodeMulai->toDateString(),
                'periode_sewa_selesai'      => $nextPeriodeSelesai->toDateString(),
                'jatuh_tempo'               => $jatuhTempo,
                'biaya_sewa'                => $tagihan->biaya_sewa,
                'biaya_listrik_air'         => $tagihan->biaya_listrik_air,
                'biaya_kebersihan_keamanan' => $tagihan->biaya_kebersihan_keamanan,
                'diskon'                    => $diskon,
                'total_tagihan'             => $totalTagihan,
                'status'                    => StatusTagihan::MENUNGGU_PEMBAYARAN->value,
                'auto_debit'                => (bool) $tagihan->auto_debit,
                'catatan'                   => 'Tagihan otomatis perpanjangan sewa ' . $nextPeriodeMulai->format('d/m/Y') . ' - ' . $nextPeriodeSelesai->format('d/m/Y'),
            ]);

            $created[] = $tagihanBaru;
        }

        return [
            'total_kandidat' => $candidates->count(),
            'total_dibuat'   => count($created),
            'data'           => $created,
        ];
    }

    protected function authorizeAccess(TagihanSewa $tagihan, User $user): void
    {
        if ($user->hasRole(RoleName::ADMIN->value)) {
            return;
        }

        if ($tagihan->user_id === $user->id) {
            return;
        }

        if ($user->hasRole(RoleName::OWNER_KOS->value) && $tagihan->kost && $tagihan->kost->user_id === $user->id) {
            return;
        }

        throw new AccessDeniedHttpException('Anda tidak memiliki izin untuk melihat tagihan ini.');
    }
}
