<?php

namespace App\Services\Scraper;

use App\Services\SettingsService;
use App\Support\CertificateAuthority;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CinecalidadClient
{
    public const DEFAULT_BASE_URL = 'https://www.cinecalidad.my';

    public function __construct(protected SettingsService $settings) {}

    public function getBaseUrl(): string
    {
        $configured = trim((string) $this->settings->get('cinecalidad_base_url', self::DEFAULT_BASE_URL));

        return rtrim($configured !== '' ? $configured : self::DEFAULT_BASE_URL, '/');
    }

    public function fetchHtml(string $url, bool $useCache = true, int $ttlSeconds = 300): ?string
    {
        $cacheKey = 'cinecalidad_html_'.md5($url);

        if ($useCache) {
            $cached = Cache::get($cacheKey);
            if (is_string($cached) && $cached !== '') {
                return $cached;
            }
        }

        try {
            $response = Http::withOptions(CertificateAuthority::options())
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
                    'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                    'Accept-Language' => 'es-MX,es-419;q=0.9,es;q=0.8,en;q=0.7',
                ])
                ->timeout(20)
                ->retry(2, 400)
                ->get($url);

            if ($response->successful()) {
                $html = $response->body();
                if ($useCache && strlen($html) < 600000) {
                    Cache::put($cacheKey, $html, $ttlSeconds);
                }

                return $html;
            }

            Log::warning("CinecalidadClient: HTTP {$response->status()} en {$url}");
        } catch (\Throwable $e) {
            Log::warning("CinecalidadClient: error de red en {$url}: {$e->getMessage()}");
        }

        return null;
    }

    public function getMoviesCatalogHtml(int $page = 1, string $search = ''): ?string
    {
        $base = $this->getBaseUrl();
        $trimmedSearch = trim($search);

        if ($trimmedSearch !== '') {
            $prefix = $page > 1 ? "{$base}/page/{$page}/" : "{$base}/";

            return $this->fetchHtml($prefix.'?s='.urlencode($trimmedSearch), false);
        }

        $url = $page > 1 ? "{$base}/page/{$page}/" : "{$base}/";

        return $this->fetchHtml($url, true, 300);
    }

    /**
     * Limpia acortadores (ej. ouo.io/qs/...?s=...) y descarga el HTML de protect/ver.php.
     */
    public function fetchProtectHtml(string $url): ?string
    {
        $cleanUrl = $this->unwrapShortenerUrl($url);

        if (str_starts_with($cleanUrl, '/')) {
            $cleanUrl = $this->getBaseUrl().$cleanUrl;
        } elseif (! str_starts_with($cleanUrl, 'http')) {
            $cleanUrl = $this->getBaseUrl().'/'.ltrim($cleanUrl, '/');
        }

        return $this->fetchHtml($cleanUrl, false);
    }

    public function unwrapShortenerUrl(string $url): string
    {
        $trimmed = trim($url);
        if ($trimmed === '') {
            return '';
        }

        $query = (string) parse_url($trimmed, PHP_URL_QUERY);
        if ($query !== '' && preg_match('/(?:^|&)s=(https?:\/\/.+|protect\/ver\.php.+)/i', $query, $match)) {
            $candidate = $match[1];

            return str_contains($candidate, '://') ? $candidate : urldecode($candidate);
        }

        return $trimmed;
    }
}
