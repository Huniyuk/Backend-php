<?php

namespace App\Enums;

use OpenApi\Attributes as OA;

/**
 * @OA\Schema(
 *     schema="PrioritasLaporanKerusakan",
 *     type="string",
 *     description="Prioritas laporan kerusakan.",
 *     enum={"rendah", "sedang", "tinggi", "darurat"}
 * )
 */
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
