<?php

namespace App\Enums;

use OpenApi\Attributes as OA;

/**
 * @OA\Schema(
 *     schema="KategoriNotifikasi",
 *     type="string",
 *     description="Kategori notifikasi.",
 *     enum={"semua", "tagihan_pembayaran", "info_kamar", "laporan_keluhan", "promo_komunitas", "booking", "properti", "penghuni", "keuangan", "verifikasi", "moderasi"}
 * )
 */
enum KategoriNotifikasi: string
{
    case SEMUA = 'semua';

    // 1. Kategori Penyewa / User
    case TAGIHAN_PEMBAYARAN = 'tagihan_pembayaran';
    case INFO_KAMAR = 'info_kamar';
    case LAPORAN_KELUHAN = 'laporan_keluhan';
    case PROMO_KOMUNITAS = 'promo_komunitas';
    case BOOKING = 'booking';

    // 2. Kategori Owner Kos
    case PROPERTI = 'properti';
    case PENGHUNI = 'penghuni';
    case KEUANGAN = 'keuangan';

    // 3. Kategori Admin / Super Admin
    case VERIFIKASI = 'verifikasi';
    case MODERASI = 'moderasi';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function filterValues(): array
    {
        return array_filter(self::values(), fn($val) => $val !== self::SEMUA->value);
    }

    public function label(): string
    {
        return match ($this) {
            self::SEMUA              => 'Semua',
            self::TAGIHAN_PEMBAYARAN => 'Tagihan & Pembayaran',
            self::INFO_KAMAR         => 'Info Kamar & Fasilitas',
            self::LAPORAN_KELUHAN    => 'Laporan & Keluhan',
            self::PROMO_KOMUNITAS    => 'Promo & Komunitas',
            self::BOOKING            => 'Booking & Sewa',
            self::PROPERTI           => 'Akun & Properti',
            self::PENGHUNI           => 'Aktivitas Penghuni',
            self::KEUANGAN           => 'Keuangan & Pembayaran',
            self::VERIFIKASI         => 'Verifikasi Sistem',
            self::MODERASI           => 'Moderasi & Laporan',
        };
    }
}
