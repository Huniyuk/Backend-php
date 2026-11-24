<?php

namespace App\Services\Implementasi;

use App\Enums\RoleName;
use App\Enums\StatusTagihan;
use App\Enums\StatusTransaksi;
use App\Models\TagihanSewa;
use App\Models\User;
use App\Repositories\Contracts\TagihanSewaRepositoryInterface;
use App\Services\Contracts\PaymentGatewayServiceInterface;
use App\Services\Contracts\TagihanSewaServiceInterface;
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

        return $this->tagihanRepository->create($data);
    }

    public function getTagihanOwner(User $owner, array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        return $this->tagihanRepository->getTagihanByOwner($owner->id, $filters, $perPage);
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
