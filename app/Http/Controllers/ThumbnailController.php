<?php

namespace App\Http\Controllers;

use App\Helpers\ImageHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Makes a smaller WebP copy of a stored image the first time it is asked for.
 * After that the web server serves the saved file directly.
 */
class ThumbnailController extends Controller
{
    public function show(int $width, string $path): BinaryFileResponse|RedirectResponse
    {
        $path = preg_replace('/\.webp$/', '', $path);

        abort_unless(in_array($width, ImageHelper::WIDTHS, true) && preg_match('#^(products|categories|banners)/[A-Za-z0-9_\-]+$#', $path), 404);

        // The public disk is configured as public_path('storage') (see config/filesystems.php)
        $root = rtrim(str_replace('\\', '/', Storage::disk('public')->path('')), '/');
        $dest = "{$root}/thumbs/{$width}/{$path}.webp";

        if (!is_file($dest)) {
            $source = null;
            foreach (['webp', 'jpg', 'jpeg', 'png', 'JPG', 'JPEG', 'PNG'] as $ext) {
                if (is_file("{$root}/{$path}.{$ext}")) {
                    $source = "{$root}/{$path}.{$ext}";
                    break;
                }
            }
            abort_if($source === null, 404);

            try {
                $this->resize($source, $dest, $width);
            } catch (\Throwable $e) {
                Log::warning('Thumbnail failed: ' . $e->getMessage());

                // Fall back to the original image so the page never shows a broken picture
                return redirect(asset('storage/' . substr($source, strlen($root) + 1)), 302);
            }
        }

        return response()->file($dest, [
            'Content-Type' => 'image/webp',
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }

    private function resize(string $source, string $dest, int $width): void
    {
        if (!function_exists('imagewebp')) {
            throw new \RuntimeException('GD has no WebP support');
        }

        $info = getimagesize($source);
        if (!$info) {
            throw new \RuntimeException('Not an image');
        }

        [$w, $h] = $info;
        $image = match ($info[2]) {
            IMAGETYPE_WEBP => imagecreatefromwebp($source),
            IMAGETYPE_JPEG => imagecreatefromjpeg($source),
            IMAGETYPE_PNG => imagecreatefrompng($source),
            default => throw new \RuntimeException('Unsupported type'),
        };

        $newW = min($width, $w);
        $newH = (int) round($h * $newW / $w);
        $out = imagecreatetruecolor($newW, $newH);
        imagealphablending($out, false);
        imagesavealpha($out, true);
        imagefill($out, 0, 0, imagecolorallocatealpha($out, 255, 255, 255, 127));
        imagecopyresampled($out, $image, 0, 0, 0, 0, $newW, $newH, $w, $h);

        if (!is_dir(dirname($dest))) {
            mkdir(dirname($dest), 0775, true);
        }
        imagewebp($out, $dest, 78);
    }
}
