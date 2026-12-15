<?php

namespace App\Services\Contracts;

use App\Models\TagihanSewa;

interface PaymentGatewayServiceInterface
{
    /**
     * @return array{
     *     order_id: string,
     *     tipe_pembayaran: string,
     *     metode_pembayaran: string,
     *     nomor_va: ?string,
     *     bank: ?string,
     *     qr_code_url: ?string,
     *     deeplink_url: ?string,
     *     waktu_kadaluarsa: string,
     *     raw_response: array
     * }
     */
    public function createCharge(TagihanSewa $tagihan, string $metode): array;

    public function verifyWebhookSignature(array $payload): bool;

    /**
     * Mengecek status transaksi langsung ke gateway (mis. Midtrans).
     * Hasilnya memakai bentuk payload notifikasi webhook agar dapat
     * diproses oleh service yang sama.
     *
     * @return array<string, mixed>|null
     */
    public function getTransactionStatus(string $orderId): ?array;

    public function isConfigured(): bool;
}
