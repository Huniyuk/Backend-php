<?php

namespace App\Enums;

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
