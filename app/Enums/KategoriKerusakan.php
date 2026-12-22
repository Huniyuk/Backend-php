<?php

namespace App\Enums;

use OpenApi\Attributes as OA;

/**
 * @OA\Schema(
 *     schema="KategoriKerusakan",
 *     type="string",
 *     description="Kategori kerusakan fasilitas.",
 *     enum={"ac_pendingin", "kelistrikan_lampu", "pipa_kamar_mandi", "mebel_furnitur", "pintu_kunci", "dinding_plafon", "kebersihan_area", "lainnya"}
 * )
 */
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
