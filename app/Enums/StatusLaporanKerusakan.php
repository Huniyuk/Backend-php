<?php

namespace App\Enums;

enum StatusLaporanKerusakan: string
{
    case DRAFT = 'draft';
    case MENUNGGU = 'menunggu';
    case DALAM_PROSES = 'dalam_proses';
    case SELESAI = 'selesai';
    case DITOLAK = 'ditolak';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
