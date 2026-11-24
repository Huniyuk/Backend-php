<?php

namespace App\Services\Implementasi;

use App\Models\TagihanSewa;
use App\Services\Contracts\WhatsAppNotificationServiceInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppNotificationService implements WhatsAppNotificationServiceInterface
{
    protected string $provider;
    protected string $apiToken;
    protected string $apiUrl;
    protected string $frontendUrl;

    public function __construct()
    {
        $this->provider = config('services.whatsapp.provider', env('WHATSAPP_PROVIDER', 'fonnte'));
        $this->apiToken = config('services.whatsapp.api_token', env('WHATSAPP_API_TOKEN', ''));
        $this->apiUrl = config('services.whatsapp.api_url', env('WHATSAPP_API_URL', 'https://api.fonnte.com/send'));
        $this->frontendUrl = rtrim(config('services.whatsapp.frontend_url', env('FRONTEND_URL', 'http://localhost:3000')), '/');
    }

    public function sendTagihanBaruNotification(TagihanSewa $tagihan): array
    {
        $targetPhone = $this->formatPhoneNumber($tagihan->user?->phone_number);
        if (!$targetPhone) {
            return [
                'success' => false,
                'message' => 'Nomor WhatsApp penghuni tidak tersedia.',
            ];
        }

        $message = $this->buildTagihanBaruMessage($tagihan);
        $result = $this->dispatchWhatsAppMessage($targetPhone, $message);

        $tagihan->update([
            'wa_terkirim_pada'   => now(),
            'wa_terkirim_count'  => ($tagihan->wa_terkirim_count ?? 0) + 1,
            'wa_terakhir_status' => $result['is_sent_via_api'] ? 'terkirim_api' : 'link_dibuat',
        ]);

        return $result;
    }

    public function sendPembayaranLunasNotification(TagihanSewa $tagihan): array
    {
        $targetPhone = $this->formatPhoneNumber($tagihan->user?->phone_number);
        if (!$targetPhone) {
            return [
                'success' => false,
                'message' => 'Nomor WhatsApp penghuni tidak tersedia.',
            ];
        }

        $message = $this->buildPembayaranLunasMessage($tagihan);
        return $this->dispatchWhatsAppMessage($targetPhone, $message);
    }

    public function sendReminderJatuhTempoNotification(TagihanSewa $tagihan): array
    {
        $targetPhone = $this->formatPhoneNumber($tagihan->user?->phone_number);
        if (!$targetPhone) {
            return [
                'success' => false,
                'message' => 'Nomor WhatsApp penghuni tidak tersedia.',
            ];
        }

        $isOverdue = $tagihan->jatuh_tempo && now()->greaterThan($tagihan->jatuh_tempo);
        $message = $isOverdue
            ? $this->buildOverdueMessage($tagihan)
            : $this->buildReminderJatuhTempoMessage($tagihan);

        $result = $this->dispatchWhatsAppMessage($targetPhone, $message);

        $tagihan->update([
            'wa_terkirim_pada'   => now(),
            'wa_terkirim_count'  => ($tagihan->wa_terkirim_count ?? 0) + 1,
            'wa_terakhir_status' => $result['is_sent_via_api'] ? 'terkirim_api' : 'reminder_manual',
        ]);

        return $result;
    }

    public function sendDailyReminders(): array
    {
        // Cari tagihan yang belum lunas dan HARI INI belum dikirim pesan WA (mencegah duplikasi di hari yang sama)
        $unpaidBills = TagihanSewa::with(['user', 'kost.user'])
            ->where('status', 'menunggu_pembayaran')
            ->where(function ($q) {
                $q->whereNull('wa_terkirim_pada')
                  ->orWhere('wa_terkirim_pada', '<', now()->startOfDay());
            })
            ->get();

        $sentCount = 0;
        $results = [];

        foreach ($unpaidBills as $tagihan) {
            $phone = $this->formatPhoneNumber($tagihan->user?->phone_number);
            if (!$phone) {
                continue;
            }

            $isOverdue = $tagihan->jatuh_tempo && now()->greaterThan($tagihan->jatuh_tempo);
            $message = $isOverdue
                ? $this->buildOverdueMessage($tagihan)
                : $this->buildReminderJatuhTempoMessage($tagihan);

            $dispatch = $this->dispatchWhatsAppMessage($phone, $message);

            $newCount = ($tagihan->wa_terkirim_count ?? 0) + 1;
            $tagihan->update([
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
            ? $this->buildOverdueMessage($tagihan)
            : $this->buildTagihanBaruMessage($tagihan);

        return "https://wa.me/{$targetPhone}?text=" . urlencode($message);
    }

    public function formatPhoneNumber(?string $phone): ?string
    {
        if (empty($phone)) {
            return null;
        }

        // Hapus karakter non-angka
        $cleaned = preg_replace('/[^0-9]/', '', $phone);
        if (empty($cleaned)) {
            return null;
        }

        // Ubah 08xxx menjadi 628xxx
        if (str_starts_with($cleaned, '08')) {
            return '62' . substr($cleaned, 1);
        }

        // Jika diawali 8xxx langsung (misal: 81234567890)
        if (str_starts_with($cleaned, '8')) {
            return '62' . $cleaned;
        }

        // Jika sudah 62xxx
        if (str_starts_with($cleaned, '62')) {
            return $cleaned;
        }

        return $cleaned;
    }

    protected function buildTagihanBaruMessage(TagihanSewa $tagihan): string
    {
        $namaPenghuni = $tagihan->user?->name ?? 'Penghuni';
        $kost = $tagihan->kost;
        $namaKos = $kost?->nama_kost ?? 'Kost HuniYuk';
        $namaOwner = $kost?->user?->name;
        $kontakOwner = $kost?->user?->phone_number;
        $totalFormatted = number_format($tagihan->total_tagihan, 0, ',', '.');
        $jatuhTempoFormatted = $tagihan->jatuh_tempo ? $tagihan->jatuh_tempo->format('d M Y') : '-';
        $paymentUrl = "{$this->frontendUrl}/tagihan/{$tagihan->id}";

        $pengelolaText = $namaOwner ? "{$namaKos} ({$namaOwner})" : $namaKos;
        $kontakInfo = $kontakOwner ? "\nInfo/Konfirmasi ke Owner: wa.me/" . $this->formatPhoneNumber($kontakOwner) : '';

        return "Halo Kak *{$namaPenghuni}*,\n\n"
            . "Pemberitahuan dari *{$pengelolaText}*:\n"
            . "Tagihan sewa kamar Anda telah terbit dengan rincian berikut:\n\n"
            . "📋 *No. Tagihan* : {$tagihan->nomor_tagihan}\n"
            . "🚪 *Kamar*        : {$tagihan->kamar_nomor}\n"
            . "💰 *Total Tagihan*: Rp {$totalFormatted}\n"
            . "📅 *Jatuh Tempo*  : {$jatuhTempoFormatted}\n\n"
            . "Segera lakukan pembayaran sebelum jatuh tempo melalui tautan resmi berikut:\n"
            . "👉 {$paymentUrl}\n"
            . "{$kontakInfo}\n\n"
            . "Terima kasih atas kerja samanya,\n"
            . "_Manajemen {$pengelolaText}_";
    }

    protected function buildPembayaranLunasMessage(TagihanSewa $tagihan): string
    {
        $namaPenghuni = $tagihan->user?->name ?? 'Penghuni';
        $kost = $tagihan->kost;
        $namaKos = $kost?->nama_kost ?? 'Kost HuniYuk';
        $namaOwner = $kost?->user?->name;
        $totalFormatted = number_format($tagihan->total_tagihan, 0, ',', '.');
        $invoice = $tagihan->nomor_invoice ?: '-';
        $receiptUrl = "{$this->frontendUrl}/tagihan/{$tagihan->id}/kuitansi";

        $pengelolaText = $namaOwner ? "{$namaKos} ({$namaOwner})" : $namaKos;

        return "Halo Kak *{$namaPenghuni}*,\n\n"
            . "Terima kasih! Pembayaran sewa kamar Anda di *{$pengelolaText}* telah kami terima:\n\n"
            . "📋 *No. Tagihan* : {$tagihan->nomor_tagihan}\n"
            . "🧾 *No. Invoice* : #{$invoice}\n"
            . "🚪 *Kamar*        : {$tagihan->kamar_nomor}\n"
            . "💰 *Nominal*      : Rp {$totalFormatted}\n"
            . "✅ *Status*       : *LUNAS*\n\n"
            . "Kwitansi resmi pembayaran dapat diunduh melalui tautan berikut:\n"
            . "👉 {$receiptUrl}\n\n"
            . "Terima kasih,\n"
            . "_Manajemen {$pengelolaText}_";
    }

    protected function buildReminderJatuhTempoMessage(TagihanSewa $tagihan): string
    {
        $namaPenghuni = $tagihan->user?->name ?? 'Penghuni';
        $kost = $tagihan->kost;
        $namaKos = $kost?->nama_kost ?? 'Kost HuniYuk';
        $namaOwner = $kost?->user?->name;
        $totalFormatted = number_format($tagihan->total_tagihan, 0, ',', '.');
        $jatuhTempoFormatted = $tagihan->jatuh_tempo ? $tagihan->jatuh_tempo->format('d M Y') : '-';
        $paymentUrl = "{$this->frontendUrl}/tagihan/{$tagihan->id}";

        $pengelolaText = $namaOwner ? "{$namaKos} ({$namaOwner})" : $namaKos;

        return "Halo Kak *{$namaPenghuni}*,\n\n"
            . "Pengingat dari *{$pengelolaText}*:\n"
            . "Tagihan sewa kamar Anda (*{$tagihan->kamar_nomor}*) sebesar *Rp {$totalFormatted}* akan jatuh tempo pada *{$jatuhTempoFormatted}*.\n\n"
            . "Mohon segera menyelesaikan pembayaran untuk menghindari denda melalui tautan berikut:\n"
            . "👉 {$paymentUrl}\n\n"
            . "Terima kasih,\n"
            . "_Manajemen {$pengelolaText}_";
    }

    protected function buildOverdueMessage(TagihanSewa $tagihan): string
    {
        $namaPenghuni = $tagihan->user?->name ?? 'Penghuni';
        $kost = $tagihan->kost;
        $namaKos = $kost?->nama_kost ?? 'Kost HuniYuk';
        $namaOwner = $kost?->user?->name;
        $kontakOwner = $kost?->user?->phone_number;
        $totalFormatted = number_format($tagihan->total_tagihan, 0, ',', '.');
        $jatuhTempoFormatted = $tagihan->jatuh_tempo ? $tagihan->jatuh_tempo->format('d M Y') : '-';
        $paymentUrl = "{$this->frontendUrl}/tagihan/{$tagihan->id}";
        $pengelolaText = $namaOwner ? "{$namaKos} ({$namaOwner})" : $namaKos;
        $kontakInfo = $kontakOwner ? "\nInfo/Konfirmasi ke Owner: wa.me/" . $this->formatPhoneNumber($kontakOwner) : '';

        return "Halo Kak *{$namaPenghuni}*,\n\n"
            . "⚠️ *PEMBERITAHUAN JATUH TEMPO* dari *{$pengelolaText}*:\n"
            . "Tagihan sewa kamar Anda (*{$tagihan->kamar_nomor}*) sebesar *Rp {$totalFormatted}* telah *MELEWATI BATAS JATUH TEMPO* ({$jatuhTempoFormatted}).\n\n"
            . "Mohon untuk segera menyelesaikan pembayaran hari ini melalui tautan berikut:\n"
            . "👉 {$paymentUrl}\n"
            . "{$kontakInfo}\n\n"
            . "Jika Anda telah melakukan pembayaran, silakan abaikan pesan ini.\n\n"
            . "Terima kasih,\n"
            . "_Manajemen {$pengelolaText}_";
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
        } else {
            Log::info("[WhatsApp Notification Simulator] Mengirim ke {$targetPhone}:\n{$message}");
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
