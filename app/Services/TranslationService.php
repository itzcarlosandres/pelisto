<?php

namespace App\Services;

use App\Support\CertificateAuthority;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class TranslationService
{
    /**
     * Diccionario rápido de términos recurrentes de series y películas.
     */
    protected const COMMON_TERMS = [
        'pilot' => 'Piloto',
        'season finale' => 'Final de temporada',
        'series finale' => 'Final de la serie',
        'mid-season finale' => 'Final de mitad de temporada',
        'special' => 'Especial',
        'reunion' => 'Reunión',
        'part 1' => 'Parte 1',
        'part 2' => 'Parte 2',
        'part 3' => 'Parte 3',
        'part 4' => 'Parte 4',
        'part 5' => 'Parte 5',
        'chapter 1' => 'Capítulo 1',
        'chapter 2' => 'Capítulo 2',
        'chapter 3' => 'Capítulo 3',
        'chapter 4' => 'Capítulo 4',
        'chapter 5' => 'Capítulo 5',
    ];

    /**
     * Traduce texto al español si está en inglés.
     * Utiliza caché persistente para no repetir consultas.
     */
    public function toSpanish(?string $text): ?string
    {
        if ($text === null) {
            return null;
        }

        $trimmed = trim($text);
        if ($trimmed === '') {
            return $text;
        }

        $lower = strtolower($trimmed);

        // 1. Coincidencia directa en términos frecuentes
        if (isset(self::COMMON_TERMS[$lower])) {
            return self::COMMON_TERMS[$lower];
        }

        // Si ya parece estar en español y no tiene indicadores fuertes de inglés, no traducir
        if ($this->isLikelySpanish($trimmed)) {
            return $text;
        }

        // Si es muy corto (menos de 3 letras numérico/código), no traducir
        if (strlen($trimmed) < 4 && ! preg_match('/[a-zA-Z]/', $trimmed)) {
            return $text;
        }

        $cacheKey = 'translation.es.'.md5($trimmed);

        return Cache::rememberForever($cacheKey, function () use ($trimmed, $text) {
            try {
                $response = Http::withOptions(CertificateAuthority::options())
                    ->timeout(8)
                    ->get('https://api.mymemory.translated.net/get', [
                        'q' => $trimmed,
                        'langpair' => 'en|es',
                        'de' => 'admin@peliculastorrent.org',
                    ]);

                if ($response->successful()) {
                    $status = $response->json('responseStatus');
                    $translated = $response->json('responseData.translatedText');

                    if ($status == 200 && ! empty($translated) && ! str_contains($translated, 'MYMEMORY WARNING')) {
                        return trim(html_entity_decode($translated, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                    }
                }
            } catch (\Throwable) {
                // Si falla o no hay conexión, se conserva el texto original
            }

            return $text;
        });
    }

    /**
     * Traduce por lotes un array de textos (ej: lista de descripciones de episodios).
     *
     * @param  array<string|null>  $texts
     * @return array<string|null>
     */
    public function batchToSpanish(array $texts): array
    {
        $translated = [];
        foreach ($texts as $key => $text) {
            $translated[$key] = $this->toSpanish($text);
        }

        return $translated;
    }

    /**
     * Heurística para determinar si un texto ya está en español.
     */
    public function isLikelySpanish(string $text): bool
    {
        $lower = ' '.strtolower($text).' ';

        // Caracteres inequívocamente españoles
        if (preg_match('/[áéíóúÁÉÍÓÚñÑ¿¡]/u', $text)) {
            return true;
        }

        // Palabras funcionales exclusivas del español
        $spanishTokens = [' de ', ' la ', ' el ', ' en ', ' los ', ' las ', ' por ', ' para ', ' con ', ' una ', ' un ', ' del ', ' al ', ' que ', ' su ', ' sus '];
        $spanishScore = 0;
        foreach ($spanishTokens as $token) {
            if (str_contains($lower, $token)) {
                $spanishScore++;
            }
        }

        // Palabras funcionales del inglés
        $englishTokens = [' the ', ' and ', ' of ', ' with ', ' from ', ' when ', ' after ', ' their ', ' about ', ' who ', ' this ', ' which '];
        $englishScore = 0;
        foreach ($englishTokens as $token) {
            if (str_contains($lower, $token)) {
                $englishScore++;
            }
        }

        if ($spanishScore >= 2 && $spanishScore > $englishScore) {
            return true;
        }

        return false;
    }
}
