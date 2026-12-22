<?php

namespace App\Enums;

use OpenApi\Attributes as OA;

/**
 * @OA\Schema(
 *     schema="StatusTransaksi",
 *     type="string",
 *     description="Status transaksi pembayaran gateway.",
 *     enum={"pending", "settlement", "expire", "cancel", "deny"}
 * )
 */
enum StatusTransaksi: string
{
    case PENDING = 'pending';
    case SETTLEMENT = 'settlement';
    case EXPIRE = 'expire';
    case CANCEL = 'cancel';
    case DENY = 'deny';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
