<?php

namespace App\Services;

use App\Models\TagihanSewa;
use App\Repositories\Interfaces\TagihanSewaRepositoryInterface;
use App\Services\Contracts\WhatsAppNotificationServiceInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppNotificationService implements WhatsAppNotificationServiceInterface
{
    protected string $provider;
    protected string $apiToken;
    protected string $apiUrl;
    protected string $frontendUrl;

    public function __construct(
        protected TagihanSewaRepositoryInterface $tagihanRepository,
        protected WhatsAppMessageFormatter $formatter
    ) {
        $this->provider = (string) config('services.whatsapp.provider', 'fonnte');
        $this->apiToken = (string) config('services.whatsapp.api_token', '');
        $this->apiUrl = (string) config('services.whatsapp.api_url', 'https://api.fonnte.com/send');
        $this->frontendUrl = rtrim((string) config('services.whatsapp.frontend_url', config('app.frontend_url', 'http://localhost:5173')), '/');
    }

    public function sendTagihanBaruNotification(TagihanSewa $tagihan): array
    {
        $targetPhone = $this->formatPhoneNumber($tagihan->user?->phone_number);
        if (!$targetPhone) {
            return ['success' => false, 'message' => 'Nomor WhatsApp penghuni tidak tersedia.'];
        }

        $message = $this->formatter->buildTagihanBaruMessage($tagihan, $this->frontendUrl);
        $result = $this->dispatchWhatsAppMessage($targetPhone, $message);

        $updatedTagihan = $this->tagihanRepository->update($tagihan, [
            'wa_terkirim_pada'   => now(),
            'wa_terkirim_count'  => ($tagihan->wa_terkirim_count ?? 0) + 1,
            'wa_terakhir_status' => $result['is_sent_via_api'] ? 'terkirim_api' : 'link_dibuat',
        ]);

        $result['wa_terkirim_count'] = $updatedTagihan->wa_terkirim_count;
        $result['wa_terkirim_pada'] = $updatedTagihan->wa_terkirim_pada?->toISOString();

        return $result;
    }

    public function sendPembayaranLunasNotification(TagihanSewa $tagihan): array
    {
        $targetPhone = $this->formatPhoneNumber($tagihan->user?->phone_number);
        if (!$targetPhone) {
            return ['success' => false, 'message' => 'Nomor WhatsApp penghuni tidak tersedia.'];
        }

        $message = $this->formatter->buildPembayaranLunasMessage($tagihan, $this->frontendUrl);

        return $this->dispatchWhatsAppMessage($targetPhone, $message);
    }

    public function sendReminderJatuhTempoNotification(TagihanSewa $tagihan): array
    {
        $targetPhone = $this->formatPhoneNumber($tagihan->user?->phone_number);
        if (!$targetPhone) {
            return ['success' => false, 'message' => 'Nomor WhatsApp penghuni tidak tersedia.'];
        }

        $isOverdue = $tagihan->jatuh_tempo && now()->greaterThan($tagihan->jatuh_tempo);
        $message = $isOverdue
            ? $this->formatter->buildOverdueMessage($tagihan, $this->frontendUrl)
            : $this->formatter->buildReminderJatuhTempoMessage($tagihan, $this->frontendUrl);

        $result = $this->dispatchWhatsAppMessage($targetPhone, $message);

        $this->tagihanRepository->update($tagihan, [
            'wa_terkirim_pada'   => now(),
            'wa_terkirim_count'  => ($tagihan->wa_terkirim_count ?? 0) + 1,
            'wa_terakhir_status' => $result['is_sent_via_api'] ? 'terkirim_api' : 'reminder_manual',
        ]);

        return $result;
    }

    public function sendDailyReminders(): array
    {
        $unpaidBills = $this->tagihanRepository->getUnpaidBillsNeedingDailyWaReminder();
        $sentCount = 0;
        $results = [];

        foreach ($unpaidBills as $tagihan) {
            $phone = $this->formatPhoneNumber($tagihan->user?->phone_number);
            if (!$phone) {
                continue;
            }

            $isOverdue = $tagihan->jatuh_tempo && now()->greaterThan($tagihan->jatuh_tempo);
            $message = $isOverdue
                ? $this->formatter->buildOverdueMessage($tagihan, $this->frontendUrl)
                : $this->formatter->buildReminderJatuhTempoMessage($tagihan, $this->frontendUrl);

            $dispatch = $this->dispatchWhatsAppMessage($phone, $message);
            $newCount = ($tagihan->wa_terkirim_count ?? 0) + 1;

            $this->tagihanRepository->update($tagihan, [
                'wa_terkirim_pada'   => now(),
                'wa_terkirim_count'  => $newCount,
                'wa_terakhir_status' => $dispatch['is_sent_via_api'] ? 'terkirim_api' : 'reminder_harian',
            ]);

            $sentCount++;
            $results[] = [
                'tagihan_id'    => $tagihan->id,
                'nomor_tagihan' => $tagihan->nomor_tagihan,
                'kamar_nomor'   => $tagihan->kamar_nomor,
                'penghuni'      => $tagihan->user?->name,
                'target_phone'  => $phone,
                'is_overdue'    => $isOverdue,
                'pengingat_ke'  => $newCount,
            ];
        }

        return [
            'total_kandidat' => $unpaidBills->count(),
            'total_dikirim'  => $sentCount,
            'details'        => $results,
        ];
    }

    public function generateDeepLinkTagihan(TagihanSewa $tagihan): ?string
    {
        $targetPhone = $this->formatPhoneNumber($tagihan->user?->phone_number);
        if (!$targetPhone) {
            return null;
        }

        $isOverdue = $tagihan->jatuh_tempo && now()->greaterThan($tagihan->jatuh_tempo);
        $message = $isOverdue
            ? $this->formatter->buildOverdueMessage($tagihan, $this->frontendUrl)
            : $this->formatter->buildTagihanBaruMessage($tagihan, $this->frontendUrl);

        return "https://wa.me/{$targetPhone}?text=" . urlencode($message);
    }

    public function formatPhoneNumber(?string $phone): ?string
    {
        return $this->formatter->formatPhoneNumber($phone);
    }

    protected function dispatchWhatsAppMessage(string $targetPhone, string $message): array
    {
        $deepLink = "https://wa.me/{$targetPhone}?text=" . urlencode($message);
        $providerResponse = null;
        $isSentViaApi = false;

        if (!empty($this->apiToken) && !app()->environment('testing')) {
            try {
                $response = Http::withHeaders([
                    'Authorization' => $this->apiToken,
                ])->timeout(10)->post($this->apiUrl, [
                    'target'  => $targetPhone,
                    'message' => $message,
                ]);

                $providerResponse = $response->json();
                $isSentViaApi = $response->successful();
            } catch (\Throwable $e) {
                Log::error("Gagal mengirim WhatsApp ke {$targetPhone}: " . $e->getMessage());
            }
        }

        return [
            'success'           => true,
            'target_phone'      => $targetPhone,
            'message'           => $message,
            'deep_link'         => $deepLink,
            'is_sent_via_api'   => $isSentViaApi,
            'provider_response' => $providerResponse,
        ];
    }
}
