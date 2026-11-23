<?php

namespace App\Enums;

enum KategoriKerusakan: string
{
    case AC_PENDINGIN = 'ac_pendingin';
    case KELISTRIKAN_LAMPU = 'kelistrikan_lampu';
    case PIPA_KAMAR_MANDI = 'pipa_kamar_mandi';
    case MEBEL_FURNITUR = 'mebel_furnitur';
    case PINTU_KUNCI = 'pintu_kunci';
    case DINDING_PLAFON = 'dinding_plafon';
    case KEBERSIHAN_AREA = 'kebersihan_area';
    case LAINNYA = 'lainnya';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
