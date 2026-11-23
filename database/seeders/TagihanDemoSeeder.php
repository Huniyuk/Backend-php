<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Enums\StatusTagihan;
use App\Models\Kost;
use App\Models\Role;
use App\Models\TagihanSewa;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class TagihanDemoSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Roles
        Role::firstOrCreate(['name' => RoleName::ADMIN->value, 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => RoleName::OWNER_KOS->value, 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => RoleName::PENGHUNI_KOS->value, 'guard_name' => 'web']);

        // 2. Owner Kos
        $owner = User::firstOrCreate(
            ['email' => 'owner@huniyuk.com'],
            [
                'name'         => 'Bapak Bambang (Owner)',
                'password'     => Hash::make('password123'),
                'phone_number' => '081234567890',
            ]
        );
        $owner->assignRole(RoleName::OWNER_KOS);

        // 3. Penghuni Kos
        $penghuni = User::firstOrCreate(
            ['email' => 'penghuni@huniyuk.com'],
            [
                'name'         => 'Satriya Kumara (Penghuni)',
                'password'     => Hash::make('password123'),
                'phone_number' => '081244920204',
            ]
        );
        $penghuni->assignRole(RoleName::PENGHUNI_KOS);

        // 4. Data Kost
        $kost = Kost::firstOrCreate(
            ['nama_kost' => 'Kos Pondok Indah Asri'],
            [
                'jumlah_kamar' => 15,
                'status_kamar' => 'tersedia',
                'alamat'       => 'Jl. Pondok Indah Asri No. 12, Jakarta Selatan',
                'harga'        => 1650000,
                'user_id'      => $owner->id,
            ]
        );

        // 5. Buat Tagihan Aktif Sesuai Desain Figma (Kamar Deluxe 204)
        $tagihan = TagihanSewa::updateOrCreate(
            [
                'user_id'     => $penghuni->id,
                'kamar_nomor' => 'Kamar Deluxe 204',
                'status'      => StatusTagihan::MENUNGGU_PEMBAYARAN->value,
            ],
            [
                'kost_id'                   => $kost->kost_id,
                'periode_sewa_mulai'        => now()->startOfMonth()->toDateString(),
                'periode_sewa_selesai'      => now()->endOfMonth()->toDateString(),
                'jatuh_tempo'               => now()->addDays(7),
                'biaya_sewa'                => 1650000,
                'biaya_listrik_air'         => 150000,
                'biaya_kebersihan_keamanan' => 50000,
                'diskon'                    => 50000,
                'total_tagihan'             => 1800000,
                'auto_debit'                => false,
                'catatan'                   => 'Tagihan sewa kamar periode berjalan.',
            ]
        );

        // Generate token untuk penghuni agar bisa langsung dicoba
        $token = $penghuni->createToken('test-token')->plainTextToken;

        echo "\n=======================================================\n";
        echo " DEMO TAGIHAN SEWA BERHASIL DIBUAT!\n";
        echo "=======================================================\n";
        echo " ID Tagihan      : {$tagihan->id}\n";
        echo " Nomor Tagihan   : {$tagihan->nomor_tagihan}\n";
        echo " Kamar           : {$tagihan->kamar_nomor}\n";
        echo " Kos             : {$kost->nama_kost}\n";
        echo " Penghuni        : {$penghuni->name} ({$penghuni->email})\n";
        echo " Total Tagihan   : Rp " . number_format($tagihan->total_tagihan, 0, ',', '.') . "\n";
        echo " Status          : {$tagihan->status}\n";
        echo "-------------------------------------------------------\n";
        echo " AKUN LOGIN PENGHUNI:\n";
        echo " Email           : penghuni@huniyuk.com\n";
        echo " Password        : password123\n";
        echo " Bearer Token    : {$token}\n";
        echo "=======================================================\n\n";
    }
}
