<?php

namespace App\Services;

use App\Support\CertificateAuthority;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImageService
{
    /**
     * Descarga una imagen remota, la convierte a WebP y la guarda en el disco public.
     *
     * @return string|null Ruta relativa dentro del disco public (por ejemplo "movies/poster_x.webp")
     */
    public function downloadAsWebp(string $url, string $directory = 'movies', int $quality = 82): ?string
    {
        $cacheKey = 'img.webp.'.md5($url.'|'.$directory.'|'.$quality);
        $cached = Cache::get($cacheKey);
        if ($cached && Storage::disk('public')->exists($cached)) {
            return $cached;
        }

        try {
            $response = Http::withOptions(CertificateAuthority::options())
                ->timeout(10)
                ->connectTimeout(4)
                ->withHeaders(['User-Agent' => 'PeliculasTorrent/1.0'])
                ->get($url);

            if (! $response->successful()) {
                return null;
            }

            $stored = $this->storeAsWebp($response->body(), $directory, $quality);
            if ($stored) {
                Cache::put($cacheKey, $stored, now()->addMonth());
            }

            return $stored;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Convierte contenido binario de imagen a WebP y lo persiste en el disco public.
     */
    public function storeAsWebp(string $binary, string $directory = 'movies', int $quality = 82): ?string
    {
        if ($binary === '') {
            return null;
        }

        $image = @imagecreatefromstring($binary);
        if ($image === false) {
            return null;
        }

        $filename = Str::random(24).'.webp';
        $relativePath = $directory.'/'.$filename;
        $absolutePath = Storage::disk('public')->path($relativePath);

        if (! Storage::disk('public')->exists($directory)) {
            Storage::disk('public')->makeDirectory($directory);
        }

        $ok = @imagewebp($image, $absolutePath, $quality);
        imagedestroy($image);

        if (! $ok || ! file_exists($absolutePath)) {
            return null;
        }

        return $relativePath;
    }

    /**
     * Recorta y reescala una imagen remota (para miniaturas de personas).
     */
    public function downloadSquareThumbnail(string $url, int $size = 300, string $directory = 'people'): ?string
    {
        try {
            $response = Http::withOptions(CertificateAuthority::options())
                ->timeout(20)
                ->withHeaders(['User-Agent' => 'PeliculasTorrent/1.0'])
                ->get($url);

            if (! $response->successful()) {
                return null;
            }

            $image = @imagecreatefromstring($response->body());
            if ($image === false) {
                return null;
            }

            $width = imagesx($image);
            $height = imagesy($image);
            $crop = min($width, $height);
            $srcX = (int) (($width - $crop) / 2);
            $srcY = (int) (($height - $crop) / 2);

            $square = imagecreatetruecolor($size, $size);
            imagealphablending($square, false);
            imagesavealpha($square, true);
            imagecopyresampled($square, $image, 0, 0, $srcX, $srcY, $size, $size, $crop, $crop);

            $filename = Str::random(24).'.webp';
            $relativePath = $directory.'/'.$filename;
            $absolutePath = Storage::disk('public')->path($relativePath);

            if (! Storage::disk('public')->exists($directory)) {
                Storage::disk('public')->makeDirectory($directory);
            }

            $ok = @imagewebp($square, $absolutePath, 82);
            imagedestroy($square);
            imagedestroy($image);

            if (! $ok || ! file_exists($absolutePath)) {
                return null;
            }

            return $relativePath;
        } catch (\Throwable) {
            return null;
        }
    }
}
