<?php

namespace App\Console\Commands;

use App\Models\TagihanSewa;
use App\Models\User;
use App\Services\Contracts\WhatsAppNotificationServiceInterface;
use Illuminate\Console\Command;

class TesKirimWaCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tagihan:tes-kirim-wa {phone : Nomor WhatsApp tujuan (contoh: 0812xxxxxxxx)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Tes kirim notifikasi tagihan langsung ke nomor WhatsApp tertentu via Fonnte Gateway';

    /**
     * Execute the console command.
     */
    public function handle(WhatsAppNotificationServiceInterface $waService): int
    {
        $phone = $this->argument('phone');

        $this->info("Menyiapkan pengujian pengiriman WhatsApp ke nomor: {$phone}...");

        // Ambil data tagihan demo terbaru
        $tagihan = TagihanSewa::with(['user', 'kost.user'])->latest()->first();

        if (!$tagihan) {
            $this->error('Data tagihan belum ditemukan di database. Silakan jalankan seeder TagihanDemoSeeder terlebih dahulu.');
            return Command::FAILURE;
        }

        // Perbarui nomor telepon penghuni agar sesuai target pengujian
        $user = $tagihan->user;
        if ($user) {
            $user->update(['phone_number' => $phone]);
            $tagihan->load('user');
        }

        $this->info("Mengirim pesan tagihan sewa [{$tagihan->nomor_tagihan}] kamar {$tagihan->kamar_nomor} senilai Rp " . number_format($tagihan->total_tagihan, 0, ',', '.') . "...");

        $result = $waService->sendTagihanBaruNotification($tagihan);

        if (!$result['success']) {
            $this->error("Gagal mengirim pesan: " . ($result['message'] ?? 'Unknown error'));
            return Command::FAILURE;
        }

        $this->newLine();
        $this->info("=======================================================");
        $this->info(" STATUS PENGIRIMAN WHATSAPP:");
        $this->info("=======================================================");
        $this->info(" Target Nomor : {$result['target_phone']}");
        $this->info(" Melalui API  : " . ($result['is_sent_via_api'] ? 'YA (Fonnte Gateway)' : 'TIDAK (Mode Simulasi)'));

        if (!empty($result['provider_response'])) {
            $this->info(" Respon Fonnte: " . json_encode($result['provider_response'], JSON_PRETTY_PRINT));
        }

        $this->newLine();
        $this->info(" Teks Pesan Terkirim:");
        $this->line("-------------------------------------------------------");
        $this->line($result['message']);
        $this->line("-------------------------------------------------------");
        $this->info(" Direct Link  : {$result['deep_link']}");
        $this->info("=======================================================");
        $this->newLine();

        return Command::SUCCESS;
    }
}
