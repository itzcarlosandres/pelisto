<?php

namespace App\Services\Scraper;

use App\Services\SettingsService;
use App\Support\CertificateAuthority;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MejortorrentClient
{
    protected string $defaultBaseUrl = 'https://dontorrent.tips';

    protected bool $captchaRequired = false;

    public function wasCaptchaRequired(): bool
    {
        return $this->captchaRequired;
    }

    public function resetCaptchaFlag(): void
    {
        $this->captchaRequired = false;
    }

    protected array $userAgents = [
        'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/129.0.0.0 Safari/537.36',
        'Mozilla/5.0 (Macintosh; Intel Mac OS X 14_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/128.0.0.0 Safari/537.36',
        'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:130.0) Gecko/20100101 Firefox/130.0',
        'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/129.0.0.0 Safari/537.36',
    ];

    public function __construct(
        protected SettingsService $settings
    ) {}

    /**
     * Obtiene la URL base activa (configurable desde Ajustes).
     */
    public function getBaseUrl(): string
    {
        $url = $this->settings->get('mejortorrent_base_url', $this->defaultBaseUrl);

        return rtrim(empty($url) ? $this->defaultBaseUrl : $url, '/');
    }

    /**
     * Retorna un User-Agent de navegador realista.
     */
    protected function getRandomUserAgent(): string
    {
        return $this->userAgents[array_rand($this->userAgents)];
    }

    /**
     * Descarga el HTML de una URL con caché, headers de navegador y soporte opcional para FlareSolverr / Cloudflare.
     */
    public function fetchHtml(string $url, bool $useCache = true, int $ttlSeconds = 300): ?string
    {
        $cacheKey = 'mejortorrent_html_'.md5($url);

        if ($useCache) {
            $cached = Cache::get($cacheKey);
            if ($cached !== null) {
                return $cached;
            }
        }

        // Opción 1: Si FlareSolverr está configurado en Ajustes
        $flareUrl = (string) $this->settings->get('flaresolverr_url', '');
        if (! empty($flareUrl)) {
            try {
                $flareRes = Http::withOptions(CertificateAuthority::options())
                    ->timeout(45)
                    ->post(rtrim($flareUrl, '/').'/v1', [
                        'cmd' => 'request.get',
                        'url' => $url,
                        'maxTimeout' => 60000,
                    ]);

                if ($flareRes->successful() && ($flareRes->json('status') === 'ok')) {
                    $html = $flareRes->json('solution.response');
                    if ($html) {
                        if ($useCache && strlen($html) < 600000) {
                            Cache::put($cacheKey, $html, $ttlSeconds);
                        }

                        return $html;
                    }
                }
            } catch (\Throwable $e) {
                Log::warning("MejortorrentClient: FlareSolverr falló para {$url}: {$e->getMessage()}");
            }
        }

        // Opción 2: Petición HTTP directa con cabeceras y cookie cf_clearance opcional
        try {
            $headers = [
                'User-Agent' => $this->getRandomUserAgent(),
                'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,*/*;q=0.8',
                'Accept-Language' => 'es-ES,es;q=0.9,en;q=0.8',
                'Cache-Control' => 'no-cache',
                'Pragma' => 'no-cache',
            ];

            $cfCookie = (string) $this->settings->get('mejortorrent_cf_clearance', '');
            if (! empty($cfCookie)) {
                $headers['Cookie'] = 'cf_clearance='.$cfCookie;
            }

            $response = Http::withOptions(CertificateAuthority::options())
                ->withHeaders($headers)
                ->timeout(25)
                ->retry(2, 500)
                ->get($url);

            if ($response->successful()) {
                $html = $response->body();
                if ($useCache && ! empty($html) && strlen($html) < 600000) {
                    try {
                        Cache::put($cacheKey, $html, $ttlSeconds);
                    } catch (\Throwable) {
                    }
                }

                return $html;
            }

            Log::warning("MejortorrentClient: Falló descarga de {$url} status {$response->status()}");

            return null;
        } catch (\Throwable $e) {
            Log::error("MejortorrentClient excepción en {$url}: {$e->getMessage()}");

            return null;
        }
    }

    /**
     * Obtiene el HTML del catálogo de películas.
     *
     * @param  string  $quality  'all', 'hd', '4k'
     */
    public function getMoviesCatalogHtml(int $page = 1, string $quality = 'all'): ?string
    {
        $base = $this->getBaseUrl();

        $path = match ($quality) {
            'hd' => '/peliculas/hd',
            '4k' => '/peliculas/4K',
            default => '/peliculas',
        };

        $url = $page > 1 ? "{$base}{$path}/page/{$page}" : "{$base}{$path}";

        return $this->fetchHtml($url);
    }

    /**
     * Obtiene el HTML del catálogo de series.
     *
     * @param  string  $quality  'all', 'hd', '4k'
     */
    public function getSeriesCatalogHtml(int $page = 1, string $quality = 'all'): ?string
    {
        $base = $this->getBaseUrl();

        $path = match ($quality) {
            'hd' => '/series/hd',
            '4k' => '/series/4k',
            default => '/series',
        };

        $url = $page > 1 ? "{$base}{$path}/page/{$page}" : "{$base}{$path}";

        return $this->fetchHtml($url);
    }

    /**
     * Solicita el desafío Proof of Work para autorizar la descarga de un torrent.
     */
    public function requestPowChallenge(int $contentId, string $tabla = 'peliculas'): ?string
    {
        $base = $this->getBaseUrl();
        $apiUrl = "{$base}/api_validate_pow.php";

        try {
            $response = Http::withOptions(CertificateAuthority::options())
                ->withHeaders([
                    'User-Agent' => $this->getRandomUserAgent(),
                    'Content-Type' => 'application/json',
                    'Referer' => "{$base}/pelicula/{$contentId}/",
                ])
                ->timeout(15)
                ->post($apiUrl, [
                    'action' => 'generate',
                    'content_id' => $contentId,
                    'tabla' => $tabla,
                ]);

            if ($response->successful() && $response->json('success')) {
                return (string) $response->json('challenge');
            }

            Log::warning("MejortorrentClient: Generación de PoW falló para {$contentId}: {$response->body()}");

            return null;
        } catch (\Throwable $e) {
            Log::error("MejortorrentClient excepción en PoW challenge para {$contentId}: {$e->getMessage()}");

            return null;
        }
    }

    /**
     * Resuelve el desafío Proof of Work buscando un nonce donde sha256(challenge + nonce) comience con '000'.
     */
    public function solvePoW(string $challenge, int $difficulty = 3): int
    {
        $target = str_repeat('0', $difficulty);
        $nonce = 0;

        while (true) {
            if (str_starts_with(hash('sha256', $challenge.$nonce), $target)) {
                return $nonce;
            }
            $nonce++;
        }
    }

    /**
     * Valida la solución del PoW ante el servidor y obtiene la URL directa de descarga del archivo .torrent.
     */
    public function validatePow(string $challenge, int $nonce, int $contentId = 0): ?string
    {
        $base = $this->getBaseUrl();
        $apiUrl = "{$base}/api_validate_pow.php";

        try {
            $response = Http::withOptions(CertificateAuthority::options())
                ->withHeaders([
                    'User-Agent' => $this->getRandomUserAgent(),
                    'Content-Type' => 'application/json',
                    'Referer' => "{$base}/pelicula/{$contentId}/",
                ])
                ->timeout(15)
                ->post($apiUrl, [
                    'action' => 'validate',
                    'challenge' => $challenge,
                    'nonce' => $nonce,
                ]);

            if ($response->successful() && $response->json('success')) {
                $this->captchaRequired = false;
                $downloadUrl = (string) $response->json('download_url');
                if (str_starts_with($downloadUrl, '//')) {
                    $downloadUrl = 'https:'.$downloadUrl;
                } elseif (str_starts_with($downloadUrl, '/')) {
                    $downloadUrl = $this->getBaseUrl().$downloadUrl;
                }

                return $downloadUrl;
            }

            if ($response->json('status') === 'captcha_required') {
                $this->captchaRequired = true;
            }

            Log::warning("MejortorrentClient: Validación de PoW falló: {$response->body()}");

            return null;
        } catch (\Throwable $e) {
            Log::error("MejortorrentClient excepción en validación de PoW: {$e->getMessage()}");

            return null;
        }
    }

    /**
     * Descarga contenido binario (archivo .torrent o imagen).
     */
    public function downloadBinary(string $url, ?string $referer = null): ?string
    {
        if (str_starts_with($url, '//')) {
            $url = 'https:'.$url;
        } elseif (str_starts_with($url, '/')) {
            $url = $this->getBaseUrl().$url;
        }

        try {
            $response = Http::withOptions(CertificateAuthority::options())
                ->withHeaders([
                    'User-Agent' => $this->getRandomUserAgent(),
                    'Accept' => '*/*',
                    'Referer' => $referer ?: $this->getBaseUrl().'/',
                ])
                ->timeout(30)
                ->get($url);

            if ($response->successful()) {
                return $response->body();
            }

            Log::warning("MejortorrentClient: Falló descarga binaria de {$url} status {$response->status()}");

            return null;
        } catch (\Throwable $e) {
            Log::error("MejortorrentClient excepción en descarga binaria para {$url}: {$e->getMessage()}");

            return null;
        }
    }
}
