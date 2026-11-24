<?php

namespace App\Services\Contracts;

use App\Models\TagihanSewa;

interface WhatsAppNotificationServiceInterface
{
    /**
     * Kirim pesan notifikasi tagihan baru ke nomor WhatsApp penghuni.
     */
    public function sendTagihanBaruNotification(TagihanSewa $tagihan): array;

    /**
     * Kirim konfirmasi pembayaran lunas ke nomor WhatsApp penghuni.
     */
    public function sendPembayaranLunasNotification(TagihanSewa $tagihan): array;

    /**
     * Kirim pengingat jatuh tempo ke nomor WhatsApp penghuni.
     */
    public function sendReminderJatuhTempoNotification(TagihanSewa $tagihan): array;

    /**
     * Kirim pengingat harian otomatis ke seluruh penghuni yang belum membayar (maksimal 1x per hari).
     */
    public function sendDailyReminders(): array;

    /**
     * Generate direct deep link wa.me ke nomor penghuni dengan pesan siap kirim.
     */
    public function generateDeepLinkTagihan(TagihanSewa $tagihan): ?string;

    /**
     * Standarisasi format nomor telepon ke format internasional Indonesia (628xxx).
     */
    public function formatPhoneNumber(?string $phone): ?string;
}
