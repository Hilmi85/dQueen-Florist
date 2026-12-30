<?php

namespace App\Support;

use App\Models\BusinessSetting;

class BusinessSettings
{
    /**
     * @var array<string, string|null>|null
     */
    protected static ?array $cache = null;

    /**
     * Nilai default aman apabila key belum tersedia di database.
     *
     * @var array<string, string|null>
     */
    public const DEFAULTS = [
        'business_name' => 'dQueen Florist',
        'business_tagline' => 'Rangkaian Bunga & Hadiah Spesial',
        'business_description' => 'dQueen Florist menyediakan rangkaian bunga segar, buket, dekorasi, dan hadiah spesial untuk setiap momen berharga Anda.',
        'address' => null,
        'maps_url' => null,
        'operating_hours' => null,
        'phone' => null,
        'email' => null,
        'whatsapp_number' => null,
        'instagram_url' => null,
        'facebook_url' => null,
        'tiktok_url' => null,
    ];

    /**
     * @return array<string, string|null>
     */
    public static function defaults(): array
    {
        return self::DEFAULTS;
    }

    /**
     * @return array<string, string|null>
     */
    public static function all(): array
    {
        if (static::$cache === null) {
            static::$cache = BusinessSetting::query()->pluck('value', 'key')->all();
        }

        return static::$cache;
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        $value = static::all()[$key] ?? null;

        if ($value !== null && $value !== '') {
            return $value;
        }

        return $default ?? self::DEFAULTS[$key] ?? null;
    }

    public static function flush(): void
    {
        static::$cache = null;
    }
}
