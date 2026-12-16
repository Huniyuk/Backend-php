<?php

namespace App\Services;

use App\Enums\StatusTagihan;
use App\Enums\StatusTransaksi;
use App\Events\TagihanPembayaranExpired;
use App\Events\TagihanPembayaranSettled;
use App\Models\TagihanSewa;
use App\Repositories\Interfaces\TagihanSewaRepositoryInterface;
use App\Services\Contracts\PaymentGatewayServiceInterface;
use App\Services\Contracts\PembayaranWebhookServiceInterface;
use App\Services\Contracts\WalletLedgerServiceInterface;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class PembayaranWebhookService implements PembayaranWebhookServiceInterface
{
    public function __construct(
        protected TagihanSewaRepositoryInterface $tagihanRepository,
        protected ?PaymentGatewayServiceInterface $paymentGateway = null,
        protected ?WalletLedgerServiceInterface $walletLedger = null
    ) {}

    public function handle(array $payload): array
    {
        $orderId = $payload['order_id'] ?? null;

        if (!$orderId) {
            return [
                'status'  => 'ok',
                'message' => 'Ping notification received successfully.',
            ];
        }

        $gateway = $this->paymentGateway ?? app(PaymentGatewayServiceInterface::class);
        $shouldVerifySignature = isset($payload['signature_key'])
            || ($gateway->isConfigured() && !app()->environment('testing'));

        if ($shouldVerifySignature && !$gateway->verifyWebhookSignature($payload)) {
            throw new AccessDeniedHttpException('Signature webhook Midtrans tidak valid.');
        }

        $transactionStatus = $payload['transaction_status'] ?? '';
        $fraudStatus = $payload['fraud_status'] ?? 'accept';

        $isSettled = in_array($transactionStatus, ['settlement', 'capture'], true) && $fraudStatus === 'accept';
        $isExpired = $transactionStatus === 'expire';
        $isCancelled = in_array($transactionStatus, ['cancel', 'deny'], true);

        return DB::transaction(function () use ($orderId, $isSettled, $isExpired, $isCancelled, $payload, $transactionStatus) {
            $transaksi = $this->tagihanRepository->findTransaksiByOrderIdForUpdate($orderId);

            if (!$transaksi) {
                return [
                    'status'  => 'ok',
                    'message' => "Test notification diterima untuk order ID: {$orderId}.",
                ];
            }

            /** @var TagihanSewa|null $tagihan */
            $tagihan = $this->tagihanRepository->findForUpdate($transaksi->tagihan_id, ['kost', 'user']);
            if (!$tagihan) {
                $tagihan = $transaksi->tagihan;
            }

            if ($isSettled) {
                return $this->processSettlement($transaksi->id, $tagihan, $payload);
            }

            if ($isExpired) {
                return $this->processExpiration($transaksi->id, $tagihan, $payload);
            }

            if ($isCancelled) {
                if ($tagihan->status === StatusTagihan::LUNAS->value) {
                    return [
                        'status'        => 'already_paid',
                        'message'       => 'Tagihan sudah lunas, notifikasi pembatalan diabaikan.',
                        'nomor_invoice' => $tagihan->nomor_invoice,
                    ];
                }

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

    private function processSettlement(string $transaksiId, TagihanSewa $tagihan, array $payload): array
    {
        // Idempotency guard: jangan proses ulang atau credit saldo owner dua kali
        // jika Midtrans mengirim webhook settlement secara berulang/bersamaan.
        if ($tagihan->status === StatusTagihan::LUNAS->value) {
            return [
                'status'        => 'already_paid',
                'message'       => 'Pembayaran sudah pernah dikonfirmasi (idempotent).',
                'nomor_invoice' => $tagihan->nomor_invoice,
            ];
        }

        $this->tagihanRepository->updateTransaksi($transaksiId, [
            'status_transaksi' => StatusTransaksi::SETTLEMENT->value,
            'waktu_pembayaran' => now(),
            'payload_gateway'  => $payload,
        ]);

        $nomorInvoice = $tagihan->nomor_invoice ?: TagihanSewa::generateNomorInvoice();

        /** @var TagihanSewa $updatedTagihan */
        $updatedTagihan = $this->tagihanRepository->update($tagihan, [
            'status'        => StatusTagihan::LUNAS->value,
            'nomor_invoice' => $nomorInvoice,
            'tanggal_bayar' => now(),
        ]);

        $ledger = $this->walletLedger ?? app(WalletLedgerServiceInterface::class);
        $ledger->creditFromTagihan($updatedTagihan);

        TagihanPembayaranSettled::dispatch($updatedTagihan, $nomorInvoice);

        return [
            'status'        => 'success',
            'message'       => 'Pembayaran berhasil dikonfirmasi dan status diubah menjadi LUNAS.',
            'nomor_invoice' => $nomorInvoice,
        ];
    }

    private function processExpiration(string $transaksiId, TagihanSewa $tagihan, array $payload): array
    {
        // Jangan timpa tagihan yang sudah LUNAS dengan status kadaluarsa.
        if ($tagihan->status === StatusTagihan::LUNAS->value) {
            return [
                'status'        => 'already_paid',
                'message'       => 'Tagihan sudah lunas, notifikasi kadaluarsa diabaikan.',
                'nomor_invoice' => $tagihan->nomor_invoice,
            ];
        }

        $this->tagihanRepository->updateTransaksi($transaksiId, [
            'status_transaksi' => StatusTransaksi::EXPIRE->value,
            'payload_gateway'  => $payload,
        ]);

        /** @var TagihanSewa $updatedTagihan */
        $updatedTagihan = $this->tagihanRepository->update($tagihan, [
            'status' => StatusTagihan::MENUNGGU_PEMBAYARAN->value,
        ]);

        TagihanPembayaranExpired::dispatch($updatedTagihan);

        return [
            'status'  => 'expired',
            'message' => 'Waktu transaksi telah kadaluarsa.',
        ];
    }
}
