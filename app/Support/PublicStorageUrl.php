<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

class PublicStorageUrl
{
    /**
     * Resolve a stored media/avatar path or external URL into a safe public URL.
     *
     * Returns null when the input is empty, points to an Unsplash HTML webpage
     * instead of a direct image URL, or references a missing local public disk file.
     */
    public static function resolve(?string $path): ?string
    {
        $trimmed = trim((string) $path);
        if ($trimmed === '') {
            return null;
        }

        if (str_starts_with($trimmed, 'http://') || str_starts_with($trimmed, 'https://')) {
            return self::isUnsplashPageUrl($trimmed) ? null : $trimmed;
        }

        $normalized = ltrim($trimmed, '/');
        if (str_starts_with($normalized, 'storage/')) {
            $normalized = substr($normalized, strlen('storage/'));
        }

        if ($normalized === '' || !Storage::disk('public')->exists($normalized)) {
            return null;
        }

        return Storage::disk('public')->url($normalized);
    }

    /**
     * Check whether a URL points to an Unsplash HTML webpage rather than a direct image asset.
     */
    public static function isUnsplashPageUrl(?string $url): bool
    {
        $trimmed = trim((string) $url);
        if ($trimmed === '' || (!str_starts_with($trimmed, 'http://') && !str_starts_with($trimmed, 'https://'))) {
            return false;
        }

        $host = strtolower((string) parse_url($trimmed, PHP_URL_HOST));
        $urlPath = strtolower((string) parse_url($trimmed, PHP_URL_PATH));

        if (!in_array($host, ['unsplash.com', 'www.unsplash.com'], true)) {
            return false;
        }

        return str_contains($urlPath, '/foto/') || str_contains($urlPath, '/photos/');
    }
}
