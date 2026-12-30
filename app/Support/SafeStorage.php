<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

class SafeStorage
{
    /**
     * Hapus file hanya jika path berada di dalam direktori yang diizinkan pada disk tersebut.
     *
     * Path berasal dari database, tetapi tetap divalidasi agar tidak dapat keluar dari
     * direktori penyimpanan aplikasi (path traversal, path absolut, atau backslash).
     *
     * @param  string|array<int, string>  $allowedDirectories
     */
    public static function delete(string $disk, ?string $path, string|array $allowedDirectories): bool
    {
        $normalized = self::normalize($path, $allowedDirectories);

        if ($normalized === null) {
            return false;
        }

        return Storage::disk($disk)->delete($normalized);
    }

    /**
     * @param  string|array<int, string>  $allowedDirectories
     */
    public static function normalize(?string $path, string|array $allowedDirectories): ?string
    {
        $path = (string) $path;

        if ($path === '' || str_contains($path, "\0") || str_contains($path, '\\') || str_starts_with($path, '/')) {
            return null;
        }

        $segments = explode('/', $path);

        foreach ($segments as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                return null;
            }
        }

        foreach ((array) $allowedDirectories as $directory) {
            $prefix = trim((string) $directory, '/').'/';

            if (str_starts_with($path, $prefix) && strlen($path) > strlen($prefix)) {
                return $path;
            }
        }

        return null;
    }
}
