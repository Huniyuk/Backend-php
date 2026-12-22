<?php

namespace App\Enums;

use OpenApi\Attributes as OA;

/**
 * @OA\Schema(
 *     schema="StatusTagihan",
 *     type="string",
 *     description="Status tagihan sewa.",
 *     enum={"menunggu_pembayaran", "sedang_diproses", "lunas", "kadaluarsa", "batal"}
 * )
 */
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
