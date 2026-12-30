<?php

namespace App\Support;

use App\Models\Product;

class WhatsApp
{
    /**
     * Normalisasi nomor WhatsApp Indonesia/lokal ke format internasional tanpa tanda plus.
     * Contoh: 0812-3456-7890 -> 6281234567890, +62 812 3456 7890 -> 6281234567890.
     */
    public static function toInternational(?string $number): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $number) ?? '';

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        } elseif (str_starts_with($digits, '620')) {
            $digits = '62'.substr($digits, 3);
        }

        return $digits;
    }

    public static function link(?string $number, ?string $message = null): ?string
    {
        $international = self::toInternational($number);

        if (! $international) {
            return null;
        }

        $url = 'https://wa.me/'.$international;

        if (filled($message)) {
            $url .= '?text='.rawurlencode((string) $message);
        }

        return $url;
    }

    /**
     * Tautan WhatsApp untuk produk tertentu berisi nama produk, URL absolut halaman detail,
     * dan ajakan menanyakan harga terbaru, ketersediaan, atau pemesanan.
     */
    public static function productLink(Product $product, ?string $number = null): ?string
    {
        $number ??= BusinessSettings::get('whatsapp_number');

        $productUrl = route('public.products.show', ['slug' => $product->slug]);
        $message = "Halo, saya tertarik dengan produk {$product->name} ({$productUrl}). "
            .'Mohon informasi harga terbaru, ketersediaan, dan cara pemesanan. Terima kasih.';

        return self::link($number, $message);
    }

    /**
     * Tautan WhatsApp umum untuk halaman kontak/profil/beranda.
     */
    public static function generalLink(?string $message = null, ?string $number = null): ?string
    {
        $number ??= BusinessSettings::get('whatsapp_number');
        $businessName = BusinessSettings::get('business_name', 'dQueen Florist');

        $message ??= "Halo {$businessName}, saya ingin bertanya mengenai produk dan layanan.";

        return self::link($number, $message);
    }
}
