<?php

namespace App\Services;

use Illuminate\Support\Str;

/**
 * Vocabulario único de calidades e idiomas de audio del catálogo.
 *
 * El scraper, los importadores y las migraciones de datos pasan por aquí para
 * que un torrent siempre guarde los mismos valores que el resto del sistema.
 */
class MediaNormalizer
{
    /**
     * Calidades canónicas del catálogo y su prioridad de ordenación.
     *
     * @var array<string, int>
     */
    public const QUALITY_SORT_ORDER = [
        '2160p 4K' => 10,
        '1080p' => 20,
        '720p' => 30,
        'WEB-DL' => 40,
        'BDRip' => 50,
        'HDRip' => 60,
        'DVDRip' => 70,
        'HDTV' => 80,
        'CAM-Rip' => 90,
    ];

    /**
     * Códigos canónicos de idioma, indexados por alias normalizado.
     *
     * @var array<string, string>
     */
    protected const LANGUAGE_ALIASES = [
        'lat' => 'lat',
        'latino' => 'lat',
        'espanol latino' => 'lat',
        'espanol latinoamericano' => 'lat',
        'latin spanish' => 'lat',
        'audio latino' => 'lat',
        'cas' => 'cas',
        'castellano' => 'cas',
        'espanol' => 'cas',
        'espanol castellano' => 'cas',
        'spanish' => 'cas',
        'spa' => 'cas',
        'eng' => 'eng',
        'ingles' => 'eng',
        'english' => 'eng',
        'en' => 'eng',
        'original' => 'eng',
    ];

    /**
     * Atributos por defecto para dar de alta una calidad que aún no existe.
     *
     * @return array<string, mixed>
     */
    public static function qualityAttributes(string $name): array
    {
        $defaultColor = match ($name) {
            '2160p 4K', 'HDRip' => 'warning',
            '1080p' => 'primary',
            '720p' => 'info',
            'WEB-DL' => 'success',
            'BDRip' => 'purple',
            'DVDRip' => 'rose',
            'HDTV' => 'teal',
            default => 'info',
        };

        return [
            'slug' => Str::slug($name),
            'badge_color' => $defaultColor,
            'resolution' => 'Variable',
            'description' => null,
            'sort_order' => self::QUALITY_SORT_ORDER[$name] ?? 100,
            'is_active' => true,
        ];
    }

    /**
     * Devuelve una de las calidades canónicas del catálogo.
     */
    public function normalizeQuality(string $raw): string
    {
        $value = trim($raw);

        if ($value === '') {
            return '1080p';
        }

        $upper = strtoupper($value);

        if (str_contains($upper, '4K') || str_contains($upper, 'UHD') || str_contains($upper, '2160')) {
            return '2160p 4K';
        }
        if (str_contains($upper, '1080') || str_contains($upper, 'MICROHD') || str_contains($upper, 'FULLHD')) {
            return '1080p';
        }
        if (str_contains($upper, '720')) {
            return '720p';
        }
        if (str_contains($upper, 'WEB')) {
            return 'WEB-DL';
        }
        if (str_contains($upper, 'DVDRIP') || str_contains($upper, 'DVD')) {
            return 'DVDRip';
        }
        if (str_contains($upper, 'HDTV')) {
            return 'HDTV';
        }
        if (str_contains($upper, 'BDRIP') || str_contains($upper, 'BLURAY')) {
            return 'BDRip';
        }
        if (str_contains($upper, 'HDRIP')) {
            return 'HDRip';
        }
        if (str_contains($upper, 'CAM') || str_contains($upper, 'TS')) {
            return 'CAM-Rip';
        }

        return array_key_exists($value, self::QUALITY_SORT_ORDER) ? $value : '1080p';
    }

    /**
     * Convierte una lista de idiomas (nombres o códigos) en códigos canónicos.
     *
     * @param  array<int|string, mixed>  $languages
     * @return array<int, string>
     */
    public function normalizeAudioLanguages(array $languages): array
    {
        $normalized = [];

        foreach ($languages as $language) {
            if (! is_string($language)) {
                continue;
            }

            $code = $this->normalizeAudioLanguage($language);

            if ($code !== null && ! in_array($code, $normalized, true)) {
                $normalized[] = $code;
            }
        }

        return $normalized;
    }

    /**
     * Convierte un idioma (nombre o código) en su código canónico.
     */
    public function normalizeAudioLanguage(string $raw): ?string
    {
        $alias = strtolower(trim(Str::ascii($raw)));
        $alias = (string) preg_replace('/\s+/', ' ', $alias);

        return self::LANGUAGE_ALIASES[$alias] ?? null;
    }
}
