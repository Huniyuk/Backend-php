<?php

namespace App\Enums;

use OpenApi\Attributes as OA;

/**
 * @OA\Schema(
 *     schema="StatusLaporanKerusakan",
 *     type="string",
 *     description="Status laporan kerusakan.",
 *     enum={"draft", "menunggu", "dalam_proses", "selesai", "ditolak"}
 * )
 */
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
