<?php

namespace App\Enums;

enum StatusTagihan: string
{
    case MENUNGGU_PEMBAYARAN = 'menunggu_pembayaran';
    case SEDANG_DIPROSES = 'sedang_diproses';
    case LUNAS = 'lunas';
    case KADALUARSA = 'kadaluarsa';
    case BATAL = 'batal';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
