<?php

namespace App\Services;

use App\Enums\MetodePembayaran;
use App\Models\TagihanSewa;
use App\Services\Contracts\PaymentGatewayServiceInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class MidtransPaymentService implements PaymentGatewayServiceInterface
{
    protected string $serverKey;
    protected string $clientKey;
    protected string $merchantId;
    protected bool $isProduction;
    protected string $baseUrl;

    public function __construct()
    {
        $this->serverKey = trim((string) config('services.midtrans.server_key', ''));
        $this->clientKey = trim((string) config('services.midtrans.client_key', ''));
        $this->merchantId = trim((string) config('services.midtrans.merchant_id', ''));
        $this->isProduction = (bool) config('services.midtrans.is_production', false);
        $this->baseUrl = $this->isProduction
            ? 'https://api.midtrans.com/v2'
            : 'https://api.sandbox.midtrans.com/v2';
    }

    public function isConfigured(): bool
    {
        return $this->serverKey !== '';
    }

    public function createCharge(TagihanSewa $tagihan, string $metode): array
    {
        $orderId = 'HNY-' . str_replace(['#', '/', '-'], '', $tagihan->nomor_tagihan) . '-' . time();
        $grossAmount = (int) $tagihan->total_tagihan;

        $user = $tagihan->user;
        $payload = [
            'transaction_details' => [
                'order_id'     => $orderId,
                'gross_amount' => $grossAmount,
            ],
            'customer_details' => [
                'first_name' => $user?->name ?? 'Penghuni Kos',
                'email'      => $user?->email ?? 'penghuni@huniyuk.com',
                'phone'      => $user?->phone_number ?? '081234567890',
            ],
            'item_details' => [
                [
                    'id'       => $tagihan->id,
                    'price'    => $grossAmount,
                    'quantity' => 1,
                    'name'     => 'Sewa ' . $tagihan->kamar_nomor,
                ],
            ],
        ];

        $paymentDefaults = $this->buildPaymentTypePayload($payload, $metode, $orderId, $user?->phone_number);
        $nomorVa = $paymentDefaults['nomor_va'];
        $qrCodeUrl = $paymentDefaults['qr_code_url'];
        $deeplinkUrl = $paymentDefaults['deeplink_url'];
        $rawResponse = $payload;

        if ($this->isConfigured() && (!app()->environment('testing') || config('services.midtrans.force_http_in_testing', false))) {
            $response = Http::withBasicAuth($this->serverKey, '')
                ->acceptJson()
                ->asJson()
                ->timeout(10)
                ->post($this->baseUrl . '/charge', $payload);

            $json = $response->json() ?? [];
            $statusCode = (string) ($json['status_code'] ?? $response->status());

            if ($response->failed() || !in_array($statusCode, ['200', '201', '202'], true)) {
                $statusMessage = $json['status_message'] ?? 'Gagal menghubungi gateway pembayaran Midtrans.';

                Log::error('Midtrans charge failed', [
                    'order_id'       => $orderId,
                    'http_status'    => $response->status(),
                    'status_code'    => $statusCode,
                    'status_message' => $statusMessage,
                    'is_production'  => $this->isProduction,
                ]);

                if ($statusCode === '401' || $response->status() === 401) {
                    throw new UnprocessableEntityHttpException(
                        'Kredensial Midtrans (MIDTRANS_SERVER_KEY / mode sandbox-production) tidak valid: ' . $statusMessage
                    );
                }

                throw new UnprocessableEntityHttpException(
                    "Pembayaran Midtrans gagal diproses ({$statusCode}): {$statusMessage}"
                );
            }

            $rawResponse = $json;

            if (!empty($json['va_numbers'][0]['va_number'])) {
                $nomorVa = $json['va_numbers'][0]['va_number'];
            } elseif (!empty($json['permata_va_number'])) {
                $nomorVa = $json['permata_va_number'];
            } elseif (!empty($json['bill_key'])) {
                $nomorVa = trim(($json['biller_code'] ?? '') . ' ' . $json['bill_key']);
            }

            foreach ($json['actions'] ?? [] as $action) {
                if (($action['name'] ?? null) === 'generate-qr-code') {
                    $qrCodeUrl = $action['url'] ?? $qrCodeUrl;
                } elseif (($action['name'] ?? null) === 'deeplink-redirect') {
                    $deeplinkUrl = $action['url'] ?? $deeplinkUrl;
                }
            }
        }

        return [
            'order_id'          => $orderId,
            'tipe_pembayaran'   => $paymentDefaults['tipe_pembayaran'],
            'metode_pembayaran' => $metode,
            'nomor_va'          => $nomorVa,
            'bank'              => $paymentDefaults['bank'],
            'qr_code_url'       => $qrCodeUrl,
            'deeplink_url'      => $deeplinkUrl,
            'waktu_kadaluarsa'  => now()->addHours(24)->toISOString(),
            'raw_response'      => $rawResponse,
        ];
    }

    public function getTransactionStatus(string $orderId): ?array
    {
        $orderId = trim($orderId);
        if (!$this->isConfigured() || $orderId === '') {
            return null;
        }

        $response = Http::withBasicAuth($this->serverKey, '')
            ->acceptJson()
            ->timeout(10)
            ->get($this->baseUrl . '/' . rawurlencode($orderId) . '/status');

        $json = $response->json();
        if ($response->failed() || !is_array($json) || !isset($json['transaction_status'])) {
            Log::warning('Midtrans status check failed', [
                'order_id'       => $orderId,
                'http_status'    => $response->status(),
                'status_message' => is_array($json) ? ($json['status_message'] ?? null) : null,
            ]);

            return null;
        }

        // Lengkapi signature_key agar payload hasil pengecekan status bisa
        // diproses oleh PembayaranWebhookService yang sama dengan notifikasi.
        $json['order_id'] = $json['order_id'] ?? $orderId;
        $json['signature_key'] = hash(
            'sha512',
            (string) $json['order_id']
            . (string) ($json['status_code'] ?? '')
            . (string) ($json['gross_amount'] ?? '')
            . $this->serverKey
        );

        return $json;
    }

    public function verifyWebhookSignature(array $payload): bool
    {
        if (!$this->isConfigured()) {
            return false;
        }

        $orderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $signatureKey = (string) ($payload['signature_key'] ?? '');

        if ($orderId === '' || $statusCode === '' || $grossAmount === '' || $signatureKey === '') {
            return false;
        }

        $expectedSignature = hash('sha512', $orderId . $statusCode . $grossAmount . $this->serverKey);

        return hash_equals($expectedSignature, $signatureKey);
    }

    /**
     * @return array<string, ?string>
     */
    private function buildPaymentTypePayload(array &$payload, string $metode, string $orderId, ?string $phoneNumber): array
    {
        $suffix = substr((string) time(), -8);
        $simulatorBase = $this->isProduction
            ? 'https://api.midtrans.com'
            : 'https://simulator.sandbox.midtrans.com';

        return match ($metode) {
            MetodePembayaran::BCA_VA->value => $this->bankTransferPayload(
                $payload,
                'bca',
                '8277' . ($phoneNumber ? substr($phoneNumber, -8) : '08123456')
            ),
            MetodePembayaran::BRI_VA->value => $this->bankTransferPayload($payload, 'bri', '0123' . $suffix),
            MetodePembayaran::BNI_VA->value => $this->bankTransferPayload($payload, 'bni', '8808' . $suffix),
            MetodePembayaran::MANDIRI_VA->value => (function () use (&$payload, $suffix): array {
                $payload['payment_type'] = 'echannel';
                $payload['echannel'] = ['bill_info1' => 'Payment for', 'bill_info2' => 'Kos Rent'];

                return ['tipe_pembayaran' => 'echannel', 'bank' => 'mandiri', 'nomor_va' => '8902' . $suffix, 'qr_code_url' => null, 'deeplink_url' => null];
            })(),
            MetodePembayaran::QRIS->value => (function () use (&$payload, $orderId): array {
                $payload['payment_type'] = 'qris';
                $payload['qris'] = ['acquirer' => 'gopay'];

                return ['tipe_pembayaran' => 'qris', 'bank' => null, 'nomor_va' => null, 'qr_code_url' => "{$this->baseUrl}/qris/{$orderId}/qr-code", 'deeplink_url' => null];
            })(),
            MetodePembayaran::GOPAY->value => (function () use (&$payload, $simulatorBase): array {
                $payload['payment_type'] = 'gopay';

                return ['tipe_pembayaran' => 'gopay', 'bank' => null, 'nomor_va' => null, 'qr_code_url' => null, 'deeplink_url' => "{$simulatorBase}/gopay/partner/app/payment-pin?id=" . Str::uuid()];
            })(),
            MetodePembayaran::SHOPEEPAY->value => (function () use (&$payload, $simulatorBase): array {
                $payload['payment_type'] = 'shopeepay';

                return ['tipe_pembayaran' => 'shopeepay', 'bank' => null, 'nomor_va' => null, 'qr_code_url' => null, 'deeplink_url' => "{$simulatorBase}/shopeepay/partner/app/payment-pin?id=" . Str::uuid()];
            })(),
            default => ['tipe_pembayaran' => 'bank_transfer', 'bank' => null, 'nomor_va' => null, 'qr_code_url' => null, 'deeplink_url' => null],
        };
    }

    /**
     * @return array<string, ?string>
     */
    private function bankTransferPayload(array &$payload, string $bank, string $va): array
    {
        $payload['payment_type'] = 'bank_transfer';
        $payload['bank_transfer'] = ['bank' => $bank];

        return [
            'tipe_pembayaran' => 'bank_transfer',
            'bank'            => $bank,
            'nomor_va'        => $va,
            'qr_code_url'     => null,
            'deeplink_url'    => null,
        ];
    }
}
