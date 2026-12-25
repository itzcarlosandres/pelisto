<?php

namespace App\Services\Scraper;

use App\Services\MediaNormalizer;
use Illuminate\Support\Str;

class MejortorrentParser
{
    public function __construct(protected ?MediaNormalizer $normalizer = null) {}

    /**
     * Parsea las tarjetas de películas desde el HTML del catálogo.
     *
     * @return array<int, array{id: int, title: string, url: string, image_url: string, quality: string, slug: string}>
     */
    public function parseMovieCards(string $html, string $baseUrl = 'https://dontorrent.tips'): array
    {
        $cards = [];
        $seenIds = [];

        // Patrón para tarjetas: <a href="/pelicula/31202/Nightborn"><img ... src="//images.weserv.nl/?...url=...webp" ...></a>
        $pattern = '/<a\s+href="(\/pelicula\/(\d+)\/([^"]+))"[^>]*>\s*(<img[^>]*>)/i';

        if (preg_match_all($pattern, $html, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) {
                $contentId = (int) $m[2];
                if (isset($seenIds[$contentId])) {
                    continue;
                }
                $seenIds[$contentId] = true;

                $relUrl = $m[1];
                $urlSlug = $m[3];
                $imgSrc = $this->extractImageUrl($m[4], $baseUrl) ?? '';

                // Extraer calidad desde el nombre de la imagen o slug
                $quality = '1080p';
                if (preg_match('/\[(4K|BluRay-1080p|1080p|720p|MicroHD-1080p|DVDRip|HDRip|UHD)\]/i', $imgSrc, $qm)) {
                    $quality = $this->normalizeQuality($qm[1]);
                } elseif (preg_match('/(?:^|[-_\s])(4K|UHD|2160p|720p|DVDRip|HDRip|BDRip|WEB-DL)$/i', $urlSlug, $qmSlug)) {
                    $quality = $this->normalizeQuality($qmSlug[1]);
                }

                // Limpiar título desde el slug de la URL
                $rawTitle = str_replace('-', ' ', $urlSlug);
                $rawTitle = preg_replace('/39s/i', "'s", $rawTitle);
                $title = html_entity_decode(ucwords(trim($rawTitle)), ENT_QUOTES | ENT_HTML5, 'UTF-8');

                $cards[] = [
                    'id' => $contentId,
                    'title' => $title,
                    'url' => rtrim($baseUrl, '/').$relUrl,
                    'image_url' => $imgSrc,
                    'quality' => $quality,
                    'slug' => Str::slug($title),
                ];
            }
        }

        return $cards;
    }

    /**
     * Parsea la ficha completa de una película desde el HTML de su página individual.
     */
    public function parseMovieDetail(string $html, string $url): ?array
    {
        if (empty($html)) {
            return null;
        }

        // 1. Content ID y Tabla para PoW
        $contentId = null;
        $tabla = 'peliculas';
        if (preg_match('/data-content-id="(\d+)"[^>]*data-tabla="([^"]+)"/i', $html, $cm)) {
            $contentId = (int) $cm[1];
            $tabla = $cm[2];
        } elseif (preg_match('/\/pelicula\/(\d+)/i', $url, $um)) {
            $contentId = (int) $um[1];
        }

        if (! $contentId) {
            return null;
        }

        // 2. Título
        $title = null;
        if (preg_match('/<h1[^>]*class="[^"]*descargarTitulo[^"]*"[^>]*>(.*?)<\/h1>/is', $html, $tm)) {
            $title = html_entity_decode(trim(strip_tags($tm[1])), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        } elseif (preg_match('/<meta\s+property="og:title"\s+content="([^"]+)"/i', $html, $ogTm)) {
            $title = html_entity_decode(trim(preg_replace('/^Descargar\s+/i', '', preg_replace('/\s+Año\s+\d+.*$/i', '', $ogTm[1]))), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        if (empty($title)) {
            if (preg_match('/\/pelicula\/\d+\/([^\/\?]+)/', $url, $sm)) {
                $title = ucwords(str_replace('-', ' ', $sm[1]));
            } else {
                return null;
            }
        }

        // 4. Calidad (priorizar el campo Formato de la ficha antes de buscar en todo el HTML)
        $quality = '1080p';
        if (preg_match('/<b[^>]*class="[^"]*bold[^"]*"[^>]*>Formato:<\/b>\s*([^<\r\n]+)/i', $html, $fm)) {
            $quality = $this->normalizeQuality(trim(strip_tags($fm[1])));
        } elseif (preg_match('/-(?:4K|UHD|2160p)$/i', (string) parse_url($url, PHP_URL_PATH))) {
            $quality = '2160p 4K';
        } elseif (preg_match('/<h1[^>]*class="[^"]*descargarTitulo[^"]*"[^>]*>.*?\[(4K|BluRay-1080p|1080p|720p|MicroHD-1080p|DVDRip|HDRip|UHD)\]/is', $html, $hm)) {
            $quality = $this->normalizeQuality($hm[1]);
        } elseif (preg_match('/\[(4K|BluRay-1080p|1080p|720p|MicroHD-1080p|DVDRip|HDRip|UHD)\]/i', $html, $qm)) {
            $quality = $this->normalizeQuality($qm[1]);
        } elseif (preg_match('/(4K\s*UHD|BluRay\s*1080p|1080p|720p|DVDRip)/i', $html, $qm2)) {
            $quality = $this->normalizeQuality(trim($qm2[1]));
        }

        // Limpiar etiquetas de calidad del título (ej. "Tiempo de victoria   [4K]" -> "Tiempo de victoria")
        $cleanedTitle = trim((string) preg_replace(
            '/\s*(?:\[(?:4K|UHD|1080p|720p|DVDRip|HDRip|BluRay[^\]]*|MicroHD[^\]]*)\]|\((?:4K|UHD|1080p|720p)\)|[-–—]\s*(?:4K|UHD|1080p|720p))\s*/iu',
            ' ',
            $title
        ));
        $cleanedTitle = trim((string) preg_replace('/\s{2,}/', ' ', $cleanedTitle));
        if ($cleanedTitle !== '') {
            $title = $cleanedTitle;
        }

        // 3. Año
        $year = null;
        if (preg_match('/<b class="bold">Año:<\/b>\s*<a[^>]*>(\d{4})<\/a>/i', $html, $ym)) {
            $year = (int) $ym[1];
        } elseif (preg_match('/Año\s+(\d{4})/i', $html, $ym2)) {
            $year = (int) $ym2[1];
        }

        // 5. Póster / Carátula
        $posterUrl = $this->extractPosterFromDetail($html, $url);

        // 6. Sinopsis
        $synopsis = '';
        if (preg_match('/<b class="bold">(?:Descripci&oacute;n|Descripción):<\/b>\s*([^<]+)/iu', $html, $dm)) {
            $synopsis = trim(html_entity_decode($dm[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        } elseif (preg_match('/<meta\s+property="og:description"\s+content="([^"]+)"/i', $html, $ogDm)) {
            $synopsis = trim(html_entity_decode($ogDm[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }

        return [
            'content_id' => $contentId,
            'tabla' => $tabla,
            'title' => $title,
            'clean_title' => $title.($year ? " ({$year})" : ''),
            'year' => $year,
            'quality' => $quality,
            'synopsis' => $synopsis,
            'poster_url' => $posterUrl,
            'source_url' => $url,
            'slug' => Str::slug($title.($year ? "-{$year}" : '')),
        ];
    }

    /**
     * Parsea las tarjetas de series desde el HTML del catálogo (/series, /series/hd, /series/4k).
     */
    public function parseDocumentalesCards(string $html, string $baseUrl = 'https://dontorrent.tips'): array
    {
        return $this->parseSeriesCards($html, $baseUrl, 'documental');
    }

    public function parseSeriesCards(string $html, string $baseUrl = 'https://dontorrent.tips', string $pathPrefix = 'serie'): array
    {
        $series = [];
        $uniqueUrls = [];

        $quotedPrefix = preg_quote($pathPrefix, '/');
        preg_match_all('/<a[^>]+href="(\/'.$quotedPrefix.'\/[^"]+)"[^>]*>(.*?)<\/a>/si', $html, $matches, PREG_SET_ORDER);

        foreach ($matches as $m) {
            $path = $m[1];
            $inner = $m[2];
            $fullUrl = str_starts_with($path, 'http') ? $path : rtrim($baseUrl, '/').$path;

            if (isset($uniqueUrls[$fullUrl])) {
                continue;
            }
            $uniqueUrls[$fullUrl] = true;

            $imgUrl = $this->extractImageUrl($inner, $baseUrl);

            $popoverId = null;
            if (preg_match('/data-popover-id="(\d+)"/i', $inner, $pMatch)) {
                $popoverId = (int) $pMatch[1];
            }

            $parts = explode('/', trim($path, '/'));
            $slugPart = end($parts);
            $rawTitle = urldecode(str_replace('-', ' ', $slugPart));
            $title = html_entity_decode($rawTitle, ENT_QUOTES | ENT_HTML5, 'UTF-8');

            $quality = 'HDTV';
            if (preg_match('/\[(.*?)\]/i', $imgUrl ?? '', $qMatch)) {
                $quality = $this->normalizeQuality($qMatch[1]);
            } elseif (str_contains($path, '4k') || str_contains($path, '4K')) {
                $quality = '4K UHD';
            }

            $series[] = [
                'id' => $popoverId ?: ((int) ($parts[1] ?? 0)),
                'title' => $title,
                'url' => $fullUrl,
                'image_url' => $imgUrl,
                'quality' => $quality,
                'slug' => Str::slug($title),
            ];
        }

        return $series;
    }

    /**
     * Parsea la página de una serie y su tabla completa de episodios.
     */
    public function parseSeriesDetail(string $html, string $url): ?array
    {
        $title = '';
        if (preg_match('/<h2[^>]*class="[^"]*descargarTitulo[^"]*"[^>]*>(.*?)<\/h2>/si', $html, $m)) {
            $title = html_entity_decode(trim(strip_tags($m[1])), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        } elseif (preg_match('/<title[^>]*>(.*?)<\/title>/si', $html, $m)) {
            $rawTitle = preg_replace('/^Descargar\s+/i', '', trim($m[1]));
            $rawTitle = preg_replace('/\s*Torrent\s*Gratis.*$/i', '', $rawTitle);
            $title = html_entity_decode(trim($rawTitle), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        if (empty($title)) {
            return null;
        }

        // Limpiar sufijos de temporada/calidad (ej. "NCIS: Origins - 1ª Temporada" -> "NCIS: Origins")
        $cleanSeriesTitle = trim((string) preg_replace(
            '/\s*(?:[-–—|]\s*)?(?:\d+[ªa]?\s*Temporada|Temporada\s*\d+|4K|UHD|HDTV|1080p|720p)\s*$/iu',
            '',
            $title
        ));
        if ($cleanSeriesTitle !== '') {
            $title = $cleanSeriesTitle;
        }

        // Formato / Calidad
        $format = 'HDTV';
        if (preg_match('/<b class="bold">Formato:<\/b>\s*([^<]+)/i', $html, $m)) {
            $format = $this->normalizeQuality(trim($m[1]));
        }

        // Sinopsis
        $synopsis = '';
        if (preg_match('/<b class="bold">(?:Descripci&oacute;n|Descripción):<\/b>\s*(.*?)(?:<\/p>|<table)/siu', $html, $m)) {
            $synopsis = html_entity_decode(trim(strip_tags($m[1])), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        // Póster
        $posterUrl = $this->extractPosterFromDetail($html, $url);

        // Parsear filas de episodios
        $episodes = [];
        if (preg_match('/<table[^>]*>(.*?)<\/table>/si', $html, $tableMatch)) {
            preg_match_all('/<tr[^>]*>(.*?)<\/tr>/si', $tableMatch[1], $rows);
            foreach ($rows[1] as $row) {
                if (! str_contains($row, 'protected-download')) {
                    continue;
                }

                $code = '';
                if (preg_match('/<td[^>]*>(.*?)<\/td>/si', $row, $tdMatch)) {
                    $code = trim(strip_tags($tdMatch[1]));
                }

                $contentId = null;
                if (preg_match('/data-content-id="(\d+)"/i', $row, $cidMatch)) {
                    $contentId = (int) $cidMatch[1];
                }

                $date = null;
                if (preg_match_all('/<td[^>]*>(.*?)<\/td>/si', $row, $allTds)) {
                    foreach ($allTds[1] as $td) {
                        $cleanTd = trim(strip_tags($td));
                        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $cleanTd)) {
                            $date = $cleanTd;
                            break;
                        }
                    }
                }

                if ($contentId && $code) {
                    // Extraer número de temporada y episodio del código (ej: "1x05" -> temporada 1, episodio 5)
                    $seasonNum = 1;
                    $episodeNum = 1;
                    if (preg_match('/^(\d+)x(\d+)$/i', $code, $cm)) {
                        $seasonNum = (int) $cm[1];
                        $episodeNum = (int) $cm[2];
                    }

                    $episodes[] = [
                        'code' => $code,
                        'season_number' => $seasonNum,
                        'episode_number' => $episodeNum,
                        'name' => "Capítulo {$code}",
                        'content_id' => $contentId,
                        'date' => $date,
                        'tabla' => 'series',
                        'quality' => $format,
                    ];
                }
            }
        }

        return [
            'title' => $title,
            'clean_title' => $title,
            'format' => $format,
            'synopsis' => $synopsis,
            'poster_url' => $posterUrl,
            'source_url' => $url,
            'episodes' => $episodes,
            'slug' => Str::slug($title),
        ];
    }

    /**
     * Parsea la paginación del catálogo HTML.
     */
    public function parsePagination(string $html, int $currentPage = 1): array
    {
        $hasNext = str_contains($html, 'page/'.($currentPage + 1));

        $pages = [$currentPage];
        if (preg_match_all('/\/page\/(\d+)/i', $html, $matches)) {
            foreach ($matches[1] as $num) {
                $p = (int) $num;
                if ($p > 0) {
                    $pages[] = $p;
                }
            }
        }
        $pages = array_values(array_unique($pages));
        sort($pages);

        $maxPage = ! empty($pages) ? max($pages) : $currentPage;
        if ($hasNext && $maxPage <= $currentPage) {
            $maxPage = $currentPage + 1;
        }

        return [
            'current_page' => $currentPage,
            'has_next' => $hasNext,
            'has_prev' => $currentPage > 1,
            'pages' => $pages,
            'max_page' => $maxPage,
        ];
    }

    /**
     * Normaliza los nombres de calidad para que coincidan con las calidades del sistema.
     */
    public function normalizeQuality(string $raw): string
    {
        return ($this->normalizer ??= app(MediaNormalizer::class))->normalizeQuality($raw);
    }

    /**
     * Extrae la mejor URL de imagen disponible en un fragmento de HTML.
     *
     * Prioriza los atributos de carga diferida (data-src, data-lazy-src…) sobre
     * src, porque muchas tarjetas usan un placeholder en src, y descarta
     * imágenes embebidas (data:).
     */
    public function extractImageUrl(string $html, string $baseUrl): ?string
    {
        if (! preg_match_all('/<img\b[^>]*>/i', $html, $tags)) {
            return null;
        }

        foreach ($tags[0] as $tag) {
            foreach (['data-src', 'data-lazy-src', 'data-original', 'src'] as $attribute) {
                if (! preg_match('/\b'.$attribute.'\s*=\s*["\']([^"\']+)["\']/i', $tag, $match)) {
                    continue;
                }

                $candidate = $this->normalizeImageUrl($match[1], $baseUrl);
                if ($candidate !== null) {
                    return $candidate;
                }
            }

            if (preg_match('/\bsrcset\s*=\s*["\']([^"\']+)["\']/i', $tag, $match)) {
                $firstSource = trim(explode(',', $match[1])[0]);
                $candidate = $this->normalizeImageUrl(trim(explode(' ', $firstSource)[0]), $baseUrl);
                if ($candidate !== null) {
                    return $candidate;
                }
            }
        }

        return null;
    }

    /**
     * Extrae la URL del póster desde la página de detalle (og:image en cualquier orden o img-thumbnail).
     */
    protected function extractPosterFromDetail(string $html, string $baseUrl): ?string
    {
        $posterUrl = null;

        if (preg_match('/<meta\b[^>]*property=["\']og:image["\'][^>]*content=["\']([^"\']+)["\'][^>]*>/i', $html, $m)
            || preg_match('/<meta\b[^>]*content=["\']([^"\']+)["\'][^>]*property=["\']og:image["\'][^>]*>/i', $html, $m)) {
            $posterUrl = $this->normalizeImageUrl($m[1], $baseUrl);
        }

        if (! $posterUrl && preg_match('/<img\b[^>]*class=["\'][^"\']*img-thumbnail[^"\']*["\'][^>]*>/i', $html, $im)) {
            $posterUrl = $this->extractImageUrl($im[0], $baseUrl);
        }

        if (! $posterUrl && preg_match('/<img\b[^>]*(?:src|data-src)=["\']([^"\']*(?:pic|poster|caratula|uploads|thumbs)[^"\']*)["\'][^>]*>/i', $html, $im2)) {
            $posterUrl = $this->normalizeImageUrl($im2[1], $baseUrl);
        }

        if ($posterUrl && str_contains($posterUrl, 'w=120&h=165')) {
            $posterUrl = str_replace('w=120&h=165', 'w=600&h=900', $posterUrl);
        }

        return $posterUrl;
    }

    /**
     * Resuelve la URL de una carátula contra el dominio activo del portal.
     *
     * Los dominios del portal rotan con frecuencia (dontorrent.bargains,
     * dontorrent.tips, www48.mejortorrent.eu…), así que cualquier imagen
     * servida desde el propio portal se reescribe al dominio configurado en
     * Ajustes, conservando la ruta. Los servicios estables (proxy weserv, CDN)
     * se dejan intactos.
     */
    public function normalizeImageUrl(?string $url, string $baseUrl): ?string
    {
        if ($url === null) {
            return null;
        }

        $url = html_entity_decode(trim($url), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        if ($url === '' || str_starts_with(strtolower($url), 'data:')) {
            return null;
        }

        if (str_starts_with($url, '//')) {
            $url = 'https:'.$url;
        }

        $base = $this->parseOrigin($baseUrl);
        if ($base === null) {
            return $url;
        }

        [$origin, $baseHost] = $base;

        if (! preg_match('/^[a-z][a-z0-9+.\-]*:\/\//i', $url)) {
            return $origin.'/'.ltrim($url, '/');
        }

        if (! preg_match('#^https?://#i', $url)) {
            return null;
        }

        $parts = parse_url($url);
        if (! is_array($parts) || empty($parts['host'])) {
            return $url;
        }

        $host = strtolower($parts['host']);
        if ($this->isStableImageHost($host)) {
            return $url;
        }

        if ($host === $baseHost || $this->isRotatingPortalHost($host)) {
            $query = isset($parts['query']) ? '?'.$parts['query'] : '';

            return $origin.($parts['path'] ?? '/').$query;
        }

        return $url;
    }

    /**
     * Extrae el origen (esquema + host + puerto) de la URL base configurada.
     *
     * @return array{0: string, 1: string}|null
     */
    protected function parseOrigin(string $baseUrl): ?array
    {
        $baseUrl = trim($baseUrl);
        if ($baseUrl === '') {
            return null;
        }

        if (! preg_match('/^[a-z][a-z0-9+.\-]*:\/\//i', $baseUrl)) {
            $baseUrl = 'https://'.$baseUrl;
        }

        $parts = parse_url($baseUrl);
        if (! is_array($parts) || empty($parts['host'])) {
            return null;
        }

        $origin = ($parts['scheme'] ?? 'https').'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '');

        return [$origin, strtolower($parts['host'])];
    }

    /**
     * Indica si el host es un servicio de imágenes estable (proxy o CDN).
     */
    protected function isStableImageHost(string $host): bool
    {
        foreach (['images.weserv.nl', 'weserv.nl', 'doncdn.com', 'image.tmdb.org', 'media-imdb.com', 'images.metahub.space'] as $stable) {
            if ($host === $stable || str_ends_with($host, '.'.$stable)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Indica si el host pertenece a un dominio rotable del portal.
     */
    protected function isRotatingPortalHost(string $host): bool
    {
        foreach (['dontorrent', 'mejortorrent', 'doncdn'] as $brand) {
            if (str_contains($host, $brand)) {
                return true;
            }
        }

        return false;
    }
}
