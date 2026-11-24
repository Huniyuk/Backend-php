<?php

namespace App\Console\Commands;

use App\Services\Contracts\TagihanSewaServiceInterface;
use Illuminate\Console\Command;

class GenerateTagihanBerkalaCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tagihan:generate-berkala {--days=7 : Jumlah hari sebelum periode sewa selesai untuk menerbitkan tagihan berikutnya}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Otomatis menerbitkan tagihan sewa baru untuk penghuni yang masa sewanya segera berakhir';

    /**
     * Execute the console command.
     */
    public function handle(TagihanSewaServiceInterface $tagihanService): int
    {
        $days = (int) $this->option('days');
        $this->info("Menjalankan auto-generate tagihan berkala (target: H-{$days} sebelum sewa habis)...");

        $result = $tagihanService->generateTagihanBerkala($days);

        $this->info("Proses selesai: {$result['total_dibuat']} tagihan baru berhasil diterbitkan dari {$result['total_kandidat']} sewa yang mendekati jatuh tempo.");

        if (!empty($result['data'])) {
            $rows = array_map(function ($tagihan) {
                return [
                    $tagihan->nomor_tagihan,
                    $tagihan->kamar_nomor,
                    $tagihan->periode_sewa_mulai?->format('d/m/Y') . ' - ' . $tagihan->periode_sewa_selesai?->format('d/m/Y'),
                    'Rp ' . number_format($tagihan->total_tagihan, 0, ',', '.'),
                    $tagihan->auto_debit ? 'Aktif' : 'Non-aktif',
                ];
            }, $result['data']);

            $this->table(
                ['Nomor Tagihan', 'Kamar', 'Periode Sewa Baru', 'Total Tagihan', 'Auto Debit'],
                $rows
            );
        }

        return Command::SUCCESS;
    }
}
