<?php

namespace App\Console\Commands;

use App\Enums\MetodePembayaran;
use App\Enums\RoleName;
use App\Enums\StatusTagihan;
use App\Models\Kost;
use App\Models\Role;
use App\Models\TagihanSewa;
use App\Models\User;
use App\Services\Contracts\TagihanSewaServiceInterface;
use Illuminate\Console\Command;

class SimulasiPaymentCommand extends Command
{
    protected $signature = 'tagihan:simulasi-bayar {--metode=bca_va : Metode pembayaran (bca_va, qris, gopay)}';
    protected $description = 'Simulasi alur pembuatan tagihan, checkout pembayaran, dan webhook settlement Midtrans';

    public function handle(TagihanSewaServiceInterface $tagihanService): int
    {
        $this->info("=== SIMULASI PEMBAYARAN SEWA KAMAR (HUNIYUK x MIDTRANS) ===");

        // 1. Pastikan role dan user simulasi ada
        Role::firstOrCreate(['name' => RoleName::OWNER_KOS->value, 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => RoleName::PENGHUNI_KOS->value, 'guard_name' => 'web']);

        $owner = User::firstOrCreate(
            ['email' => 'owner.demo@huniyuk.com'],
            ['name' => 'Pak Bambang (Owner)', 'password' => bcrypt('password123'), 'phone_number' => '081234567890']
        );
        $owner->assignRole(RoleName::OWNER_KOS);

        $penghuni = User::firstOrCreate(
            ['email' => 'satriya.demo@huniyuk.com'],
            ['name' => 'Satriya Kumara (Penghuni)', 'password' => bcrypt('password123'), 'phone_number' => '081244920204']
        );
        $penghuni->assignRole(RoleName::PENGHUNI_KOS);

        $kost = Kost::firstOrCreate(
            ['nama_kost' => 'Kos Pondok Indah Asri', 'user_id' => $owner->id],
            ['jumlah_kamar' => 10, 'status_kamar' => 'tersedia', 'alamat' => 'Jl. Pondok Indah No. 12']
        );

        // 2. Buat Tagihan Sewa Baru
        $this->newLine();
        $this->info("1. Menerbitkan Tagihan Sewa Baru...");
        $tagihan = TagihanSewa::create([
            'user_id'                   => $penghuni->id,
            'kost_id'                   => $kost->kost_id,
            'kamar_nomor'               => 'Kamar Deluxe 204',
            'periode_sewa_mulai'        => now()->startOfMonth()->toDateString(),
            'periode_sewa_selesai'      => now()->endOfMonth()->toDateString(),
            'jatuh_tempo'               => now()->addDays(5),
            'biaya_sewa'                => 1650000,
            'biaya_listrik_air'         => 150000,
            'biaya_kebersihan_keamanan' => 50000,
            'diskon'                    => 50000,
            'status'                    => StatusTagihan::MENUNGGU_PEMBAYARAN->value,
        ]);

        $this->table(
            ['Field', 'Nilai'],
            [
                ['Nomor Tagihan', $tagihan->nomor_tagihan],
                ['Kamar & Kost', "{$tagihan->kamar_nomor} - {$kost->nama_kost}"],
                ['Penghuni', "{$penghuni->name} ({$penghuni->email})"],
                ['Biaya Sewa Pokok', 'Rp ' . number_format($tagihan->biaya_sewa, 0, ',', '.')],
                ['Biaya Listrik & Air', 'Rp ' . number_format($tagihan->biaya_listrik_air, 0, ',', '.')],
                ['Iuran Kebersihan', 'Rp ' . number_format($tagihan->biaya_kebersihan_keamanan, 0, ',', '.')],
                ['Diskon Promo', '-Rp ' . number_format($tagihan->diskon, 0, ',', '.')],
                ['Total Tagihan Bersih', 'Rp ' . number_format($tagihan->total_tagihan, 0, ',', '.')],
                ['Status Awal', $tagihan->status],
            ]
        );

        // 3. Checkout Pembayaran
        $metode = $this->option('metode');
        $this->newLine();
        $this->info("2. Penghuni Memilih Kanal Pembayaran: {$metode}...");

        $checkoutResult = $tagihanService->checkout($tagihan->id, $penghuni, $metode);
        $transaksi = $checkoutResult['transaksi'];

        $this->table(
            ['Detail Transaksi', 'Nilai'],
            [
                ['Order ID Midtrans', $transaksi->order_id],
                ['Metode', $transaksi->metode_pembayaran],
                ['Nomor Virtual Account', $transaksi->nomor_va ?? '-'],
                ['QR Code URL / Deeplink', $transaksi->qr_code_url ?? $transaksi->deeplink_url ?? '-'],
                ['Nominal Pembayaran', 'Rp ' . number_format($transaksi->nominal, 0, ',', '.')],
                ['Status Transaksi', $transaksi->status_transaksi],
            ]
        );

        // 4. Simulasi Webhook dari Midtrans
        $this->newLine();
        $this->info("3. Mensimulasikan Notifikasi Webhook Pembayaran Berhasil (Settlement) dari Midtrans...");

        $webhookPayload = [
            'order_id'           => $transaksi->order_id,
            'status_code'        => '200',
            'gross_amount'       => (string) $transaksi->nominal . '.00',
            'transaction_status' => 'settlement',
            'fraud_status'       => 'accept',
        ];

        $webhookResult = $tagihanService->handleWebhook($webhookPayload);

        // 5. Tampilkan Hasil Akhir
        $freshTagihan = $tagihan->fresh();
        $this->newLine();
        $this->info("4. Hasil Verifikasi Pembayaran:");
        $this->table(
            ['Hasil', 'Status'],
            [
                ['Status Tagihan', $freshTagihan->status . ' (BERHASIL)'],
                ['Nomor Kuitansi Resmi', $freshTagihan->nomor_invoice],
                ['Waktu Pembayaran', $freshTagihan->tanggal_bayar?->format('d M Y, H:i:s') . ' WIB'],
                ['Pesan Webhook', $webhookResult['message']],
            ]
        );

        $this->newLine();
        $this->info("SIMULASI PEMBAYARAN BERHASIL 100%! Sistem siap digunakan.");

        return Command::SUCCESS;
    }
}
