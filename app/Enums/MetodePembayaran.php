<?php

namespace App\Enums;

use OpenApi\Attributes as OA;

/**
 * @OA\Schema(
 *     schema="MetodePembayaran",
 *     type="string",
 *     description="Metode pembayaran yang didukung gateway.",
 *     enum={"bca_va", "mandiri_va", "bri_va", "bni_va", "qris", "gopay", "shopeepay"}
 * )
 */
enum MetodePembayaran: string
{
    case BCA_VA = 'bca_va';
    case MANDIRI_VA = 'mandiri_va';
    case BRI_VA = 'bri_va';
    case BNI_VA = 'bni_va';
    case QRIS = 'qris';
    case GOPAY = 'gopay';
    case SHOPEEPAY = 'shopeepay';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return match ($this) {
            self::BCA_VA     => 'BCA Virtual Account',
            self::MANDIRI_VA => 'Mandiri Virtual Account',
            self::BRI_VA     => 'BRI Virtual Account',
            self::BNI_VA     => 'BNI Virtual Account',
            self::QRIS       => 'QRIS Instant Pay',
            self::GOPAY      => 'GoPay',
            self::SHOPEEPAY  => 'ShopeePay',
        };
    }
}
