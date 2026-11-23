<?php

namespace App\Enums;

enum PrioritasLaporanKerusakan: string
{
    case RENDAH = 'rendah';
    case SEDANG = 'sedang';
    case TINGGI = 'tinggi';
    case DARURAT = 'darurat';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
