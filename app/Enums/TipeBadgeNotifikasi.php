<?php

namespace App\Enums;

use OpenApi\Attributes as OA;

/**
 * @OA\Schema(
 *     schema="TipeBadgeNotifikasi",
 *     type="string",
 *     description="Tipe badge notifikasi.",
 *     enum={
 *         "jatuh_tempo", "dalam_pengerjaan", "pengumuman_kos", "pengamanan_akun",
 *         "pembayaran_lunas", "pembayaran_expired", "program_eksklusif", "info_umum",
 *         "booking_terkirim", "booking_disetujui", "booking_ditolak", "pengingat_sewa",
 *         "pengingat_review", "laporan_baru", "booking_baru", "dana_masuk",
 *         "penyewa_menunggak", "withdraw_status", "listing_status", "revisi_pengajuan",
 *         "pengajuan_ditolak", "owner_baru", "verifikasi_listing", "permintaan_withdraw",
 *         "error_webhook", "laporan_pelanggaran"
 *     }
 * )
 */
enum TipeBadgeNotifikasi: string
{
    // Umum & Penyewa
    case JATUH_TEMPO = 'jatuh_tempo';
    case DALAM_PENGERJAAN = 'dalam_pengerjaan';
    case PENGUMUMAN_KOS = 'pengumuman_kos';
    case PENGAMANAN_AKUN = 'pengamanan_akun';
    case PEMBAYARAN_LUNAS = 'pembayaran_lunas';
    case PEMBAYARAN_EXPIRED = 'pembayaran_expired';
    case PROGRAM_EKSKLUSIF = 'program_eksklusif';
    case INFO_UMUM = 'info_umum';
    case BOOKING_TERKIRIM = 'booking_terkirim';
    case BOOKING_DISETUJUI = 'booking_disetujui';
    case BOOKING_DITOLAK = 'booking_ditolak';
    case PENGINGAT_SEWA = 'pengingat_sewa';
    case PENGINGAT_REVIEW = 'pengingat_review';

    // Owner Kos
    case LAPORAN_BARU = 'laporan_baru';
    case BOOKING_BARU = 'booking_baru';
    case DANA_MASUK = 'dana_masuk';
    case PENYEWA_MENUNGGAK = 'penyewa_menunggak';
    case WITHDRAW_STATUS = 'withdraw_status';
    case LISTING_STATUS = 'listing_status';
    case REVISI_PENGAJUAN = 'revisi_pengajuan';
    case PENGAJUAN_DITOLAK = 'pengajuan_ditolak';

    // Admin / Super Admin
    case OWNER_BARU = 'owner_baru';
    case VERIFIKASI_LISTING = 'verifikasi_listing';
    case PERMINTAAN_WITHDRAW = 'permintaan_withdraw';
    case ERROR_WEBHOOK = 'error_webhook';
    case LAPORAN_PELANGGARAN = 'laporan_pelanggaran';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return match ($this) {
            self::JATUH_TEMPO       => 'JATUH TEMPO',
            self::DALAM_PENGERJAAN  => 'DALAM PENGERJAAN',
            self::PENGUMUMAN_KOS    => 'PENGUMUMAN KOS',
            self::PENGAMANAN_AKUN   => 'PENGAMANAN AKUN',
            self::PEMBAYARAN_LUNAS  => 'PEMBAYARAN LUNAS',
            self::PEMBAYARAN_EXPIRED => 'KADALUARSA',
            self::PROGRAM_EKSKLUSIF => 'PROGRAM EKSKLUSIF',
            self::INFO_UMUM         => 'INFO PENTING',
            self::BOOKING_TERKIRIM  => 'PENGAJUAN SEWA',
            self::BOOKING_DISETUJUI => 'DISETUJUI',
            self::BOOKING_DITOLAK   => 'DITOLAK',
            self::PENGINGAT_SEWA    => 'SEWA BERAKHIR',
            self::PENGINGAT_REVIEW  => 'ULASAN KOST',
            self::LAPORAN_BARU      => 'LAPORAN BARU',
            self::BOOKING_BARU      => 'BOOKING MASUK',
            self::DANA_MASUK        => 'DANA MASUK',
            self::PENYEWA_MENUNGGAK => 'MENUNGGAK',
            self::WITHDRAW_STATUS   => 'PENARIKAN DANA',
            self::LISTING_STATUS    => 'STATUS LISTING',
            self::REVISI_PENGAJUAN, self::PENGAJUAN_DITOLAK => 'PERLU REVISI',
            self::OWNER_BARU        => 'OWNER BARU',
            self::VERIFIKASI_LISTING => 'VERIFIKASI KOST',
            self::PERMINTAAN_WITHDRAW => 'WITHDRAW REQUEST',
            self::ERROR_WEBHOOK     => 'ALERT SISTEM',
            self::LAPORAN_PELANGGARAN => 'MODERASI',
        };
    }

    public function defaultWarna(): string
    {
        return match ($this) {
            self::JATUH_TEMPO, self::PEMBAYARAN_EXPIRED, self::BOOKING_DITOLAK, self::PENYEWA_MENUNGGAK, self::ERROR_WEBHOOK => 'danger',
            self::DALAM_PENGERJAAN, self::LAPORAN_BARU, self::PENGINGAT_SEWA, self::PERMINTAAN_WITHDRAW, self::REVISI_PENGAJUAN, self::PENGAJUAN_DITOLAK => 'warning',
            self::PENGUMUMAN_KOS, self::BOOKING_TERKIRIM, self::OWNER_BARU => 'info',
            self::PENGAMANAN_AKUN, self::WITHDRAW_STATUS => 'teal',
            self::PEMBAYARAN_LUNAS, self::BOOKING_DISETUJUI, self::DANA_MASUK, self::LISTING_STATUS, self::VERIFIKASI_LISTING => 'success',
            self::PROGRAM_EKSKLUSIF, self::PENGINGAT_REVIEW, self::BOOKING_BARU => 'purple',
            self::LAPORAN_PELANGGARAN => 'danger',
            self::INFO_UMUM => 'secondary',
        };
    }
}
