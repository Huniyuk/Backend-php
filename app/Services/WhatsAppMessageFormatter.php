<?php

namespace App\Services;

use App\Models\TagihanSewa;

class WhatsAppMessageFormatter
{
    public function formatPhoneNumber(?string $phone): ?string
    {
        if (empty($phone)) {
            return null;
        }

        $cleaned = preg_replace('/[^0-9]/', '', $phone);
        if (empty($cleaned)) {
            return null;
        }

        if (str_starts_with($cleaned, '08')) {
            return '62' . substr($cleaned, 1);
        }

        if (str_starts_with($cleaned, '8')) {
            return '62' . $cleaned;
        }

        return $cleaned;
    }

    public function buildTagihanBaruMessage(TagihanSewa $tagihan, string $frontendUrl): string
    {
        $ctx = $this->extractContext($tagihan, $frontendUrl);

        return "Halo Kak *{$ctx['namaPenghuni']}*,\n\n"
            . "Pemberitahuan dari *{$ctx['pengelolaText']}*:\n"
            . "Tagihan sewa kamar Anda telah terbit dengan rincian berikut:\n\n"
            . "📋 *No. Tagihan* : {$tagihan->nomor_tagihan}\n"
            . "🚪 *Kamar*        : {$tagihan->kamar_nomor}\n"
            . "💰 *Total Tagihan*: Rp {$ctx['totalFormatted']}\n"
            . "📅 *Jatuh Tempo*  : {$ctx['jatuhTempoFormatted']}\n\n"
            . "Segera lakukan pembayaran sebelum jatuh tempo melalui tautan resmi berikut:\n"
            . "👉 {$ctx['paymentUrl']}\n"
            . "{$ctx['kontakInfo']}\n\n"
            . "Terima kasih atas kerja samanya,\n"
            . "_Manajemen {$ctx['pengelolaText']}_";
    }

    public function buildPembayaranLunasMessage(TagihanSewa $tagihan, string $frontendUrl): string
    {
        $ctx = $this->extractContext($tagihan, $frontendUrl);
        $invoice = $tagihan->nomor_invoice ?: '-';
        $receiptUrl = "{$frontendUrl}/tagihan/{$tagihan->id}/kuitansi";

        return "Halo Kak *{$ctx['namaPenghuni']}*,\n\n"
            . "Terima kasih! Pembayaran sewa kamar Anda di *{$ctx['pengelolaText']}* telah kami terima:\n\n"
            . "📋 *No. Tagihan* : {$tagihan->nomor_tagihan}\n"
            . "🧾 *No. Invoice* : #{$invoice}\n"
            . "🚪 *Kamar*        : {$tagihan->kamar_nomor}\n"
            . "💰 *Nominal*      : Rp {$ctx['totalFormatted']}\n"
            . "✅ *Status*       : *LUNAS*\n\n"
            . "Kwitansi resmi pembayaran dapat diunduh melalui tautan berikut:\n"
            . "👉 {$receiptUrl}\n\n"
            . "Terima kasih,\n"
            . "_Manajemen {$ctx['pengelolaText']}_";
    }

    public function buildReminderJatuhTempoMessage(TagihanSewa $tagihan, string $frontendUrl): string
    {
        $ctx = $this->extractContext($tagihan, $frontendUrl);

        return "Halo Kak *{$ctx['namaPenghuni']}*,\n\n"
            . "Pengingat dari *{$ctx['pengelolaText']}*:\n"
            . "Tagihan sewa kamar Anda (*{$tagihan->kamar_nomor}*) sebesar *Rp {$ctx['totalFormatted']}* akan jatuh tempo pada *{$ctx['jatuhTempoFormatted']}*.\n\n"
            . "Mohon segera menyelesaikan pembayaran untuk menghindari denda melalui tautan berikut:\n"
            . "👉 {$ctx['paymentUrl']}\n\n"
            . "Terima kasih,\n"
            . "_Manajemen {$ctx['pengelolaText']}_";
    }

    public function buildOverdueMessage(TagihanSewa $tagihan, string $frontendUrl): string
    {
        $ctx = $this->extractContext($tagihan, $frontendUrl);

        return "Halo Kak *{$ctx['namaPenghuni']}*,\n\n"
            . "⚠️ *PEMBERITAHUAN JATUH TEMPO* dari *{$ctx['pengelolaText']}*:\n"
            . "Tagihan sewa kamar Anda (*{$tagihan->kamar_nomor}*) sebesar *Rp {$ctx['totalFormatted']}* telah *MELEWATI BATAS JATUH TEMPO* ({$ctx['jatuhTempoFormatted']}).\n\n"
            . "Mohon untuk segera menyelesaikan pembayaran hari ini melalui tautan berikut:\n"
            . "👉 {$ctx['paymentUrl']}\n"
            . "{$ctx['kontakInfo']}\n\n"
            . "Jika Anda telah melakukan pembayaran, silakan abaikan pesan ini.\n\n"
            . "Terima kasih,\n"
            . "_Manajemen {$ctx['pengelolaText']}_";
    }

    /**
     * @return array<string, string>
     */
    private function extractContext(TagihanSewa $tagihan, string $frontendUrl): array
    {
        $kost = $tagihan->kost;
        $namaKos = $kost?->nama_kost ?? 'Kost HuniYuk';
        $namaOwner = $kost?->user?->name;
        $kontakOwner = $kost?->user?->phone_number;

        return [
            'namaPenghuni'        => $tagihan->user?->name ?? 'Penghuni',
            'pengelolaText'       => $namaOwner ? "{$namaKos} ({$namaOwner})" : $namaKos,
            'totalFormatted'      => number_format($tagihan->total_tagihan, 0, ',', '.'),
            'jatuhTempoFormatted' => $tagihan->jatuh_tempo ? $tagihan->jatuh_tempo->format('d M Y') : '-',
            'paymentUrl'          => "{$frontendUrl}/tagihan/{$tagihan->id}",
            'kontakInfo'          => $kontakOwner ? "\nInfo/Konfirmasi ke Owner: wa.me/" . $this->formatPhoneNumber($kontakOwner) : '',
        ];
    }
}
