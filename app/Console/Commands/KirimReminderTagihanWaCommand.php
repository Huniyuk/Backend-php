<?php

namespace App\Console\Commands;

use App\Services\Contracts\WhatsAppNotificationServiceInterface;
use Illuminate\Console\Command;

class KirimReminderTagihanWaCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tagihan:kirim-reminder-wa';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Otomatis mengirimkan pengingat WhatsApp harian kepada penghuni yang belum membayar tagihan (maksimal 1x per hari)';

    /**
     * Execute the console command.
     */
    public function handle(WhatsAppNotificationServiceInterface $waService): int
    {
        $this->info("Memeriksa tagihan yang belum dibayar untuk pengiriman pengingat WhatsApp harian...");

        $result = $waService->sendDailyReminders();

        $this->info("Proses selesai: {$result['total_dikirim']} pengingat WhatsApp berhasil diproses dari {$result['total_kandidat']} tagihan belum lunas.");

        if (!empty($result['details'])) {
            $rows = array_map(function ($item) {
                return [
                    $item['nomor_tagihan'],
                    $item['kamar_nomor'],
                    $item['penghuni'],
                    $item['target_phone'],
                    $item['is_overdue'] ? 'Lewat Jatuh Tempo' : 'Mendekati Jatuh Tempo',
                    'Pengingat ke-' . $item['pengingat_ke'],
                ];
            }, $result['details']);

            $this->table(
                ['Nomor Tagihan', 'Kamar', 'Penghuni', 'No. WhatsApp', 'Status Tempo', 'Iterasi'],
                $rows
            );
        }

        return Command::SUCCESS;
    }
}
