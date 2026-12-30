<?php

namespace App\Support;

class SafeUrl
{
    /**
     * URL eksternal yang hanya mengizinkan skema http/https dan memiliki host.
     */
    public static function isHttpUrl(?string $value): bool
    {
        $value = trim((string) $value);

        if ($value === '' || preg_match('/[\x00-\x20\x7F]/', $value)) {
            return false;
        }

        $parts = parse_url($value);

        if (! is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return false;
        }

        return in_array(strtolower($parts['scheme']), ['http', 'https'], true);
    }

    /**
     * Tautan aman untuk tombol: URL http/https atau path internal yang diawali satu slash.
     */
    public static function isSafeLink(?string $value): bool
    {
        $value = trim((string) $value);

        if ($value === '' || preg_match('/[\x00-\x1F\x7F]/', $value) || preg_match('/\s/', $value)) {
            return false;
        }

        if (str_starts_with($value, '/')) {
            return ! str_starts_with($value, '//') && ! str_contains($value, '\\');
        }

        return self::isHttpUrl($value);
    }
}
