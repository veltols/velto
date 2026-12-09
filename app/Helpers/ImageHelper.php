<?php

namespace App\Helpers;

use Illuminate\Support\Str;

class ImageHelper
{
    /** Widths that thumbnails may be made in. */
    public const WIDTHS = [320, 480, 640, 960];

    /** Address of the original, full size image. */
    public static function full(?string $path): string
    {
        if (!$path) {
            return asset('images/hero-shoes.png');
        }

        return Str::startsWith($path, ['http://', 'https://']) ? $path : asset('storage/' . ltrim($path, '/'));
    }

    /**
     * Address of a smaller copy of a stored image (made once, on the first request).
     * Full URLs and paths outside products, categories and banners are returned unchanged.
     */
    public static function thumb(?string $path, int $width): string
    {
        if (!$path) {
            return asset('images/hero-shoes.png');
        }

        if (Str::startsWith($path, ['http://', 'https://'])) {
            return $path;
        }

        $path = ltrim($path, '/');
        if (!in_array($width, self::WIDTHS, true) || !preg_match('#^(products|categories|banners)/[A-Za-z0-9_\-]+\.(webp|jpe?g|png)$#i', $path)) {
            return asset('storage/' . $path);
        }

        $base = preg_replace('#\.(webp|jpe?g|png)$#i', '', $path);

        return asset("storage/thumbs/{$width}/{$base}.webp");
    }
}
