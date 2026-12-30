<?php

namespace App\Support;

class PriceFormatter
{
    public const TYPES = [
        'fixed' => 'Harga Tetap',
        'starting_from' => 'Mulai Dari',
        'contact' => 'Hubungi Kami',
    ];

    /**
     * Format harga produk secara konsisten dalam Rupiah.
     */
    public static function format(float|int|string|null $price, string $priceType = 'fixed'): string
    {
        if ($priceType === 'contact' || $price === null || $price === '') {
            return 'Hubungi Kami';
        }

        $amount = round((float) $price, 2);
        $decimals = abs($amount - floor($amount)) > 0.00001 ? 2 : 0;

        if ($priceType === 'starting_from') {
            return 'Mulai Rp '.number_format($amount, $decimals, ',', '.');
        }

        return 'Rp '.number_format($amount, $decimals, ',', '.');
    }

    public static function label(string $priceType): string
    {
        return self::TYPES[$priceType] ?? self::TYPES['fixed'];
    }
}
