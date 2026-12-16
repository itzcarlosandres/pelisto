<?php

namespace App\Services\Scraper;

use App\Services\MediaNormalizer;
use Illuminate\Support\Str;

class CinecalidadParser
{
    public function __construct(protected ?MediaNormalizer $normalizer = null) {}

    /**
     * Parsea las tarjetas de películas desde el HTML de Cinecalidad.
     *
     * @return array<int, array{id: string, title: string, raw_title: string, year: ?int, url: string, image_url: string, quality: string, slug: string}>
     */
    public function parseMovieCards(string $html, string $baseUrl = CinecalidadClient::DEFAULT_BASE_URL): array
    {
        if (trim($html) === '') {
            return [];
        }

        $cards = [];
        $seenUrls = [];
        $dom = new \DOMDocument;
        @$dom->loadHTML('<?xml encoding="UTF-8">'.$html);

        foreach ($dom->getElementsByTagName('a') as $anchor) {
            $href = trim((string) $anchor->getAttribute('href'));
            if ($href === '' || ! str_contains($href, '/pelicula/')) {
                continue;
            }

            $fullUrl = str_starts_with($href, 'http') ? $href : rtrim($baseUrl, '/').'/'.ltrim($href, '/');
            if (isset($seenUrls[$fullUrl])) {
                continue;
            }

            $imgs = $anchor->getElementsByTagName('img');
            if ($imgs->length === 0) {
                continue;
            }

            /** @var \DOMElement $img */
            $img = $imgs->item(0);
            $rawTitle = trim((string) ($img->getAttribute('title') ?: $img->getAttribute('alt')));
            if ($rawTitle === '') {
                continue;
            }

            $seenUrls[$fullUrl] = true;
            $imgSrc = trim((string) ($img->getAttribute('data-src') ?: $img->getAttribute('src')));
            [$cleanTitle, $year] = $this->splitTitleAndYear($rawTitle);

            $quality = str_contains(strtolower($imgSrc), '-4k') ? '2160p 4K' : '1080p';

            $cards[] = [
                'id' => md5($fullUrl),
                'title' => $cleanTitle,
                'raw_title' => $rawTitle,
                'year' => $year,
                'url' => $fullUrl,
                'image_url' => $imgSrc,
                'quality' => $quality,
                'slug' => Str::slug($cleanTitle.($year ? "-{$year}" : '')),
            ];
        }

        return $cards;
    }

    /**
     * Parsea paginación básica de WordPress en Cinecalidad.
     *
     * @return array{current_page: int, has_next: bool, has_prev: bool, pages: array<int, int>}
     */
    public function parsePagination(string $html, int $currentPage = 1): array
    {
        $hasNext = str_contains($html, '/page/'.($currentPage + 1)) || str_contains($html, 'nextpostslink');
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

        return [
            'current_page' => $currentPage,
            'has_next' => $hasNext,
            'has_prev' => $currentPage > 1,
            'pages' => $pages,
        ];
    }

    /**
     * Parsea la ficha de una película en Cinecalidad y extrae sus enlaces protect/ver.php.
     *
     * @return array{title: string, clean_title: string, year: ?int, synopsis: string, poster_url: ?string, source_url: string, slug: string, protect_links: array<int, array{url: string, quality: string}>}|null
     */
    public function parseMovieDetail(string $html, string $url): ?array
    {
        if (trim($html) === '') {
            return null;
        }

        $rawTitle = '';
        if (preg_match('/<h1[^>]*>(.*?)<\/h1>/is', $html, $hm)) {
            $rawTitle = html_entity_decode(trim(strip_tags($hm[1])), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        } elseif (preg_match('/<meta\s+property="og:title"\s+content="([^"]+)"/i', $html, $ogm)) {
            $rawTitle = html_entity_decode(trim($ogm[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        $rawTitle = trim((string) preg_replace('/\s*[-|–]\s*Cinecalidad.*$/iu', '', $rawTitle));
        if ($rawTitle === '') {
            return null;
        }

        [$title, $year] = $this->splitTitleAndYear($rawTitle);

        $synopsis = '';
        if (preg_match('/<meta\s+(?:name="description"|property="og:description")\s+content="([^"]+)"/i', $html, $dm)) {
            $synopsis = html_entity_decode(trim($dm[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        $posterUrl = null;
        if (preg_match('/<meta\s+property="og:image"\s+content="([^"]+)"/i', $html, $pm)) {
            $posterUrl = trim($pm[1]);
        }

        $protectLinks = [];
        $seenProtect = [];

        if (preg_match_all('/(?:https?:\/\/ouo\.io\/[^\s"\'<>]+\?s=)?(https?:\/\/[^\s"\'<>]*protect\/ver\.php\?[^\s"\'<>]+|protect\/ver\.php\?[^\s"\'<>]+)/i', $html, $matches)) {
            foreach ($matches[1] as $rawProtectUrl) {
                $decoded = html_entity_decode(trim($rawProtectUrl), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                if (isset($seenProtect[$decoded])) {
                    continue;
                }
                $seenProtect[$decoded] = true;

                $is4k = (bool) preg_match('/4K|2160p|UHD/i', $decoded);
                $protectLinks[] = [
                    'url' => $decoded,
                    'quality' => $is4k ? '2160p 4K' : '1080p',
                ];
            }
        }

        return [
            'title' => $title,
            'clean_title' => $title.($year ? " ({$year})" : ''),
            'year' => $year,
            'synopsis' => $synopsis,
            'poster_url' => $posterUrl,
            'source_url' => $url,
            'slug' => Str::slug($title.($year ? "-{$year}" : '')),
            'protect_links' => $protectLinks,
        ];
    }

    /**
     * Extrae el enlace magnet, info_hash e idiomas de la respuesta de protect/ver.php.
     *
     * @return array{magnet_link: string, info_hash: ?string, audio_languages: array<int, string>}|null
     */
    public function extractMagnetFromProtectHtml(string $html): ?array
    {
        if (! preg_match('/magnet:\?xt=urn:btih:([a-zA-Z0-9]{32,40})[^\s"\'<>]*/i', $html, $match)) {
            return null;
        }

        $magnet = html_entity_decode($match[0], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $rawHash = strtolower($match[1]);
        $infoHash = strlen($rawHash) === 40 ? $rawHash : null;

        $languages = ['lat'];
        if (preg_match('/dual[-_. ]lat|dual/i', $magnet)) {
            $languages = ['lat', 'eng'];
        }

        return [
            'magnet_link' => $magnet,
            'info_hash' => $infoHash,
            'audio_languages' => $languages,
        ];
    }

    /**
     * @return array{0: string, 1: ?int}
     */
    protected function splitTitleAndYear(string $rawTitle): array
    {
        $year = null;
        $clean = trim($rawTitle);

        if (preg_match('/\((\d{4})\)\s*$/', $clean, $ym)) {
            $year = (int) $ym[1];
            $clean = trim((string) preg_replace('/\(\d{4}\)\s*$/', '', $clean));
        }

        return [$clean, $year];
    }
}
