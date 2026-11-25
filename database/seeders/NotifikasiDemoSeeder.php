<?php

namespace Database\Seeders;

use App\Enums\KategoriNotifikasi;
use App\Enums\RoleName;
use App\Enums\TipeBadgeNotifikasi;
use App\Models\Notifikasi;
use App\Models\PengaturanNotifikasi;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class NotifikasiDemoSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Pastikan Role & Penghuni tersedia
        Role::firstOrCreate(['name' => RoleName::PENGHUNI_KOS->value, 'guard_name' => 'web']);

        $penghuni = User::firstOrCreate(
            ['email' => 'penghuni@huniyuk.com'],
            [
                'name'         => 'Satriya Kumara (Penghuni)',
                'password'     => Hash::make('password123'),
                'phone_number' => '081244920204',
            ]
        );
        $penghuni->assignRole(RoleName::PENGHUNI_KOS);

        // 2. Buat Pengaturan Notifikasi Default
        PengaturanNotifikasi::firstOrCreate(
            ['user_id' => $penghuni->id],
            [
                'notif_tagihan'    => true,
                'notif_laporan'    => true,
                'notif_info_kamar' => true,
                'notif_promo'      => true,
                'email_notif'      => true,
                'whatsapp_notif'   => false,
            ]
        );

        // Bersihkan notifikasi lama milik penghuni ini agar bersih sesuai demo Figma
        Notifikasi::where('user_id', $penghuni->id)->delete();

        // 3. Masukkan 6 Notifikasi Persis Sesuai Desain Figma
        $items = [
            // Item 1: Tagihan Terbit (Belum Dibaca, Hari Ini - 10 Menit Lalu)
            [
                'user_id'         => $penghuni->id,
                'kategori'        => KategoriNotifikasi::TAGIHAN_PEMBAYARAN->value,
                'tipe_badge'      => TipeBadgeNotifikasi::JATUH_TEMPO->value,
                'label_badge'     => 'JATUH TEMPO',
                'warna_badge'     => 'danger',
                'judul'           => 'Tagihan Sewa Bulan Maret 2025 Telah Terbit',
                'pesan'           => 'Tagihan sewa untuk Kamar Deluxe #204 (Griya Asri Harmoni) sebesar Rp 1.850.000 jatuh tempo pada tanggal 10 Maret 2025. Segera lakukan pembayaran untuk menghindari denda keterlambatan.',
                'referensi_tipe'  => 'tagihan_sewa',
                'referensi_nomor' => 'TAG-202611-2849',
                'pengirim_nama'   => 'Griya Asri Harmoni',
                'actions'         => [
                    [
                        'label'      => 'Bayar Sekarang',
                        'tipe'       => 'primary',
                        'action_key' => 'bayar_sekarang',
                        'url'        => '/api/penghuni/tagihan/aktif',
                    ],
                    [
                        'label'      => 'Lihat Rincian Tagihan >',
                        'tipe'       => 'link',
                        'action_key' => 'lihat_tagihan',
                        'url'        => '/api/penghuni/tagihan/aktif',
                    ],
                ],
                'data_tambahan'   => ['nominal' => 1850000, 'kamar' => 'Kamar Deluxe #204'],
                'dibaca_pada'     => null,
                'created_at'      => now()->subMinutes(10),
                'updated_at'      => now()->subMinutes(10),
            ],

            // Item 2: Laporan Kerusakan (Belum Dibaca, Hari Ini - 2 Jam Lalu)
            [
                'user_id'         => $penghuni->id,
                'kategori'        => KategoriNotifikasi::LAPORAN_KELUHAN->value,
                'tipe_badge'      => TipeBadgeNotifikasi::DALAM_PENGERJAAN->value,
                'label_badge'     => 'DALAM PENGERJAAN',
                'warna_badge'     => 'warning',
                'judul'           => 'Laporan Kerusakan AC Sedang Ditangani',
                'pesan'           => 'Teknisi Pak Joko telah ditugaskan oleh pengelola Griya Asri Harmoni untuk pengecekan dan servis filter AC kamar Anda pada pukul 14:00 WIB hari ini.',
                'referensi_tipe'  => 'laporan_kerusakan',
                'referensi_nomor' => '#TKT-402',
                'pengirim_nama'   => 'Pengelola Griya Asri Harmoni',
                'actions'         => [
                    [
                        'label'      => 'Detail Tiket #TKT-402',
                        'tipe'       => 'secondary',
                        'action_key' => 'detail_tiket',
                        'url'        => '/api/penghuni/laporan',
                    ],
                    [
                        'label'      => 'Hubungi Teknisi',
                        'tipe'       => 'primary',
                        'action_key' => 'hubungi_teknisi',
                        'url'        => 'https://wa.me/6281234567890',
                    ],
                ],
                'data_tambahan'   => ['teknisi' => 'Pak Joko', 'estimasi' => '14:00 WIB'],
                'dibaca_pada'     => null,
                'created_at'      => now()->subHours(2),
                'updated_at'      => now()->subHours(2),
            ],

            // Item 3: Pengumuman Air Bersih (Sudah Dibaca, Hari Ini - 4 Jam Lalu)
            [
                'user_id'         => $penghuni->id,
                'kategori'        => KategoriNotifikasi::INFO_KAMAR->value,
                'tipe_badge'      => TipeBadgeNotifikasi::PENGUMUMAN_KOS->value,
                'label_badge'     => 'PENGUMUMAN KOS',
                'warna_badge'     => 'info',
                'judul'           => 'Pengumuman Pengurasan Toren Air Bersih',
                'pesan'           => 'Pemberitahuan dari pengelola Griya Asri Harmoni: Akan dilakukan pembersihan toren air pada hari Sabtu, pukul 09.00 - 11.00 WIB. Pasokan air akan dimatikan sementara selama proses sterilisasi tangki.',
                'referensi_tipe'  => 'pengumuman',
                'referensi_nomor' => null,
                'pengirim_nama'   => 'Pengelola Utama',
                'actions'         => [
                    [
                        'label'      => 'Saya Mengerti',
                        'tipe'       => 'link',
                        'action_key' => 'saya_mengerti',
                        'url'        => null,
                    ],
                ],
                'data_tambahan'   => ['waktu_mati_air' => 'Sabtu, 09.00 - 11.00 WIB'],
                'dibaca_pada'     => now()->subHours(3),
                'created_at'      => now()->subHours(4),
                'updated_at'      => now()->subHours(3),
            ],

            // Item 4: Profil & Rekening Pengembalian Deposit (Kemarin)
            [
                'user_id'         => $penghuni->id,
                'kategori'        => KategoriNotifikasi::INFO_KAMAR->value,
                'tipe_badge'      => TipeBadgeNotifikasi::PENGAMANAN_AKUN->value,
                'label_badge'     => 'PENGAMANAN AKUN',
                'warna_badge'     => 'teal',
                'judul'           => 'Profil & Rekening Pengembalian Deposit Diperbarui',
                'pesan'           => 'Perubahan informasi rekening pengembalian deposit (BCA ****9812 a.n Sarah Annisa) telah tersimpan dengan aman menggunakan enkripsi platform.',
                'referensi_tipe'  => 'profil',
                'referensi_nomor' => null,
                'pengirim_nama'   => 'Keamanan Sistem HuniYuk',
                'actions'         => [
                    [
                        'label'      => 'Cek Pengaturan Akun ->',
                        'tipe'       => 'link',
                        'action_key' => 'cek_akun',
                        'url'        => '/profile',
                    ],
                ],
                'data_tambahan'   => ['rekening_samaran' => 'BCA ****9812'],
                'dibaca_pada'     => now()->subDay()->setTime(15, 0, 0),
                'created_at'      => now()->subDay()->setTime(14, 40, 0),
                'updated_at'      => now()->subDay()->setTime(15, 0, 0),
            ],

            // Item 5: Pembayaran Sewa Terverifikasi (Kemarin)
            [
                'user_id'         => $penghuni->id,
                'kategori'        => KategoriNotifikasi::TAGIHAN_PEMBAYARAN->value,
                'tipe_badge'      => TipeBadgeNotifikasi::PEMBAYARAN_LUNAS->value,
                'label_badge'     => 'PEMBAYARAN LUNAS',
                'warna_badge'     => 'success',
                'judul'           => 'Pembayaran Sewa Bulan Februari 2025 Terverifikasi',
                'pesan'           => 'Kwitansi digital resmi nomor #INV-202502-989 senilai Rp 1.850.000 telah lunas dan siap diunduh untuk arsip Anda.',
                'referensi_tipe'  => 'tagihan_sewa',
                'referensi_nomor' => '#INV-202502-989',
                'pengirim_nama'   => 'Sistem Pembayaran HuniYuk',
                'actions'         => [
                    [
                        'label'      => 'Unduh Kuitansi (PDF)',
                        'tipe'       => 'outline',
                        'action_key' => 'unduh_kuitansi',
                        'url'        => '/api/penghuni/tagihan/kuitansi',
                        'extra_info' => 'Ukuran: 164 KB',
                    ],
                ],
                'data_tambahan'   => ['nominal' => 1850000, 'file_size' => '164 KB'],
                'dibaca_pada'     => now()->subDay()->setTime(10, 0, 0),
                'created_at'      => now()->subDay()->setTime(9, 12, 0),
                'updated_at'      => now()->subDay()->setTime(10, 0, 0),
            ],

            // Item 6: Cashback Referral (Minggu Ini - 5 Hari Lalu)
            [
                'user_id'         => $penghuni->id,
                'kategori'        => KategoriNotifikasi::PROMO_KOMUNITAS->value,
                'tipe_badge'      => TipeBadgeNotifikasi::PROGRAM_EKSKLUSIF->value,
                'label_badge'     => 'PROGRAM EKSKLUSIF',
                'warna_badge'     => 'purple',
                'judul'           => 'Cashback Rp 50.000 untuk Rekomendasi Teman!',
                'pesan'           => 'Ajak rekan kuliah atau kantor Anda tinggal di jaringan KosPedia menggunakan kode referral SAMAKH9524 dan dapatkan potongan sewa langsung bulan depan.',
                'referensi_tipe'  => 'promo',
                'referensi_nomor' => 'SAMAKH9524',
                'pengirim_nama'   => 'Tim Promo HuniYuk',
                'actions'         => [
                    [
                        'label'      => 'Bagikan Kode',
                        'tipe'       => 'primary',
                        'action_key' => 'bagikan_kode',
                        'url'        => null,
                    ],
                    [
                        'label'      => 'Salin Kode',
                        'tipe'       => 'secondary',
                        'action_key' => 'salin_kode',
                        'url'        => null,
                    ],
                ],
                'data_tambahan'   => ['kode_referral' => 'SAMAKH9524', 'potongan' => 50000],
                'dibaca_pada'     => now()->subDays(4),
                'created_at'      => now()->subDays(5),
                'updated_at'      => now()->subDays(4),
            ],
        ];

        foreach ($items as $item) {
            Notifikasi::create($item);
        }

        echo "\n=======================================================\n";
        echo " DEMO PUSAT NOTIFIKASI BERHASIL DISIAPKAN!\n";
        echo "=======================================================\n";
        echo " Target User      : {$penghuni->name} ({$penghuni->email})\n";
        echo " Total Notifikasi : " . count($items) . " item (2 Belum Dibaca, 4 Sudah Dibaca)\n";
        echo " Kategori Terisi  : Tagihan (2), Info Kamar (2), Laporan (1), Promo (1)\n";
        echo "=======================================================\n\n";
    }
}
