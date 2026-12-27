<?php

namespace App\Services\Scraper;

use App\Services\SettingsService;
use App\Support\CertificateAuthority;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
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
        protected SettingsService $settings,
        protected ProxyPool $proxies,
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

        $html = $this->fetchDirect($url) ?? $this->fetchViaFlareSolverr($url);

        if ($html !== null && $useCache && strlen($html) < 600000) {
            try {
                Cache::put($cacheKey, $html, $ttlSeconds);
            } catch (\Throwable) {
            }
        }

        return $html;
    }

    /**
     * Prueba la conexión con el portal y resume el resultado para el panel.
     *
     * @return array{ok: bool, captcha: bool, ms: int, proxy: string, length: int}
     */
    public function probe(): array
    {
        $this->resetCaptchaFlag();
        $start = microtime(true);
        $html = $this->fetchHtml($this->getBaseUrl().'/', false);

        return [
            'ok' => $html !== null,
            'captcha' => $this->captchaRequired,
            'ms' => (int) round((microtime(true) - $start) * 1000),
            'proxy' => $this->proxies->enabled() ? $this->proxies->mode() : 'directo',
            'length' => $html !== null ? strlen($html) : 0,
        ];
    }

    /**
     * Descarga el HTML usando el navegador de FlareSolverr, si está configurado.
     */
    protected function fetchViaFlareSolverr(string $url): ?string
    {
        $flareUrl = trim((string) $this->settings->get('flaresolverr_url', ''));

        if ($flareUrl === '') {
            return null;
        }

        $flareUrl = rtrim($flareUrl, '/');

        try {
            $payload = ['cmd' => 'request.get', 'url' => $url, 'maxTimeout' => 60000];

            if ($session = $this->flareSession($flareUrl)) {
                $payload['session'] = $session;
            }

            if ($proxy = $this->proxies->forRequest()) {
                $payload['proxy'] = $this->flareProxy($proxy);
            }

            $response = Http::withOptions(CertificateAuthority::options())
                ->timeout(45)
                ->post($flareUrl.'/v1', $payload);

            if ($response->successful() && $response->json('status') === 'ok') {
                $this->captureFlareCookies(
                    (array) $response->json('solution.cookies', []),
                    (string) $response->json('solution.userAgent', '')
                );
                $html = $response->json('solution.response');

                return is_string($html) && $html !== '' ? $html : null;
            }

            Log::warning("MejortorrentClient: FlareSolverr no resolvió {$url}");
            Cache::forget($this->flareSessionKey($flareUrl));
        } catch (\Throwable $e) {
            Log::warning("MejortorrentClient: FlareSolverr falló para {$url}: {$e->getMessage()}");
        }

        return null;
    }

    /**
     * Petición directa con cabeceras de navegador, proxy y backoff.
     */
    protected function fetchDirect(string $url): ?string
    {
        $headers = $this->browserHeaders([
            'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,*/*;q=0.8',
            'Accept-Language' => 'es-ES,es;q=0.9,en;q=0.8',
            'Cache-Control' => 'no-cache',
            'Pragma' => 'no-cache',
        ]);

        $response = $this->sendWithRetries(
            fn (?string $proxy): Response => $this->http($proxy)->withHeaders($headers)->timeout(25)->get($url),
            $url
        );

        if ($response?->successful()) {
            return $response->body();
        }

        Log::warning("MejortorrentClient: Falló descarga de {$url} status ".($response?->status() ?? 'sin respuesta'));

        return null;
    }

    /**
     * Cabeceras comunes de navegador (incluye cf_clearance si está configurado).
     *
     * @param  array<string, string>  $extra
     * @return array<string, string>
     */
    protected function browserHeaders(array $extra = []): array
    {
        $cfCookie = trim((string) $this->settings->get('mejortorrent_cf_clearance', ''));
        $pairedUa = $cfCookie !== '' ? Cache::get('mejortorrent_cf_user_agent') : null;

        $headers = array_merge([
            'User-Agent' => is_string($pairedUa) && $pairedUa !== '' ? $pairedUa : $this->getRandomUserAgent(),
        ], $extra);

        if ($cfCookie !== '') {
            $headers['Cookie'] = 'cf_clearance='.$cfCookie;
        }

        return $headers;
    }

    /**
     * Cliente HTTP con la CA del proyecto y el proxy indicado.
     */
    protected function http(?string $proxy): PendingRequest
    {
        $options = CertificateAuthority::options();

        if ($proxy !== null) {
            $options['proxy'] = $proxy;
        }

        return Http::withOptions($options);
    }

    /**
     * Ejecuta una petición con pausa previa, reintentos y espera exponencial
     * ante bloqueos (403/429/503 o reto de Cloudflare).
     *
     * @param  callable(?string): Response  $callback
     */
    protected function sendWithRetries(callable $callback, string $url, bool $subRequest = false): ?Response
    {
        $maxAttempts = max(1, (int) $this->settings->get('scraper_max_retries', 3));
        $pauseMs = max(0, (int) $this->settings->get('scraper_request_delay_ms', 2500));
        $effectivePauseMs = $subRequest ? min($pauseMs, 450) : $pauseMs;

        if ($effectivePauseMs > 0) {
            usleep($effectivePauseMs * 1000 + random_int(0, $subRequest ? 150 : 400) * 1000);
        }

        $refreshedWithFlare = false;

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            $proxy = $this->proxies->forRequest();

            try {
                $response = $callback($proxy);
            } catch (\Throwable $e) {
                Log::warning("MejortorrentClient: error de red en {$url}: {$e->getMessage()}");
                $response = null;
            }

            if ($response !== null && $response->successful()) {
                $this->captchaRequired = false;
                if ($proxy !== null) {
                    $this->proxies->markWorking($proxy);
                }

                return $response;
            }

            if ($response !== null && ! $this->isBlocked($response)) {
                return $response;
            }

            if ($response !== null && $this->isCloudflareChallenge($response)) {
                $this->captchaRequired = true;
                $this->clearClearance();

                if (! $refreshedWithFlare && trim((string) $this->settings->get('flaresolverr_url', '')) !== '') {
                    $refreshedWithFlare = true;
                    $this->fetchViaFlareSolverr($this->getBaseUrl().'/');
                }
            }

            if ($proxy !== null) {
                $this->proxies->rotateAfter($proxy);
            }

            $wait = $this->retryDelay($response, $attempt);
            Log::warning("MejortorrentClient: bloqueo en {$url} (intento {$attempt}/{$maxAttempts}); esperando {$wait}s");

            if ($attempt < $maxAttempts) {
                sleep($wait);
            }
        }

        return null;
    }

    protected function isBlocked(Response $response): bool
    {
        return $this->isCloudflareChallenge($response) || in_array($response->status(), [403, 429, 503], true);
    }

    protected function isCloudflareChallenge(Response $response): bool
    {
        if (! in_array($response->status(), [403, 503], true)) {
            return false;
        }

        if (str_contains(strtolower((string) $response->header('cf-mitigated')), 'challenge')) {
            return true;
        }

        $body = strtolower($response->body());

        foreach (['just a moment', 'cf-chl', 'attention required', 'checking your browser', 'enable javascript and cookies'] as $marker) {
            if (str_contains($body, $marker)) {
                return true;
            }
        }

        return false;
    }

    protected function retryDelay(?Response $response, int $attempt): int
    {
        $retryAfter = (int) ($response?->header('Retry-After') ?? 0);

        if ($retryAfter > 0) {
            return min($retryAfter, 300);
        }

        return min(60, 2 ** $attempt) + random_int(0, 2);
    }

    /**
     * Una cookie cf_clearance deja de valer cuando Cloudflare vuelve a retar.
     */
    protected function clearClearance(): void
    {
        if ((string) $this->settings->get('mejortorrent_cf_clearance', '') !== '') {
            $this->settings->set('mejortorrent_cf_clearance', '');
        }

        Cache::forget('mejortorrent_cf_user_agent');
    }

    protected function flareSession(string $flareUrl): ?string
    {
        $key = $this->flareSessionKey($flareUrl);
        $session = Cache::get($key);

        if (is_string($session) && $session !== '') {
            return $session;
        }

        try {
            $response = Http::timeout(20)->post($flareUrl.'/v1', ['cmd' => 'sessions.create']);
            $session = $response->json('session');

            if (is_string($session) && $session !== '') {
                Cache::put($key, $session, now()->addHours(6));

                return $session;
            }
        } catch (\Throwable) {
        }

        return null;
    }

    protected function flareSessionKey(string $flareUrl): string
    {
        return 'flaresolverr_session:'.md5($flareUrl);
    }

    /**
     * @return array<string, string>
     */
    protected function flareProxy(string $proxy): array
    {
        $parts = parse_url($proxy);
        $payload = ['url' => ($parts['scheme'] ?? 'http').'://'.($parts['host'] ?? '').':'.($parts['port'] ?? '')];

        if (! empty($parts['user'])) {
            $payload['username'] = urldecode($parts['user']);
            $payload['password'] = urldecode($parts['pass'] ?? '');
        }

        return $payload;
    }

    /**
     * Reutiliza el cf_clearance obtenido por FlareSolverr en las peticiones directas.
     *
     * @param  array<int, array<string, mixed>>  $cookies
     */
    protected function captureFlareCookies(array $cookies, string $userAgent = ''): void
    {
        foreach ($cookies as $cookie) {
            if (($cookie['name'] ?? null) === 'cf_clearance' && ! empty($cookie['value'])) {
                $this->settings->set('mejortorrent_cf_clearance', (string) $cookie['value']);
                if ($userAgent !== '') {
                    Cache::put('mejortorrent_cf_user_agent', $userAgent, now()->addHours(12));
                }

                return;
            }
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

        return $this->fetchHtml($url, true, 900);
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

        return $this->fetchHtml($url, true, 900);
    }

    /**
     * Obtiene el HTML del catálogo de documentales (/documentales).
     */
    public function getDocumentalesCatalogHtml(int $page = 1): ?string
    {
        $base = $this->getBaseUrl();
        $url = $page > 1 ? "{$base}/documentales/page/{$page}" : "{$base}/documentales";

        return $this->fetchHtml($url);
    }

    /**
     * Busca títulos en el portal (/buscar/{query}).
     */
    public function search(string $query): ?string
    {
        $trimmed = trim($query);
        if ($trimmed === '') {
            return null;
        }

        $base = $this->getBaseUrl();

        return $this->fetchHtml("{$base}/buscar/".rawurlencode($trimmed));
    }

    /**
     * Solicita el desafío Proof of Work para autorizar la descarga de un torrent.
     */
    public function requestPowChallenge(int $contentId, string $tabla = 'peliculas', ?string $referer = null): ?string
    {
        $base = $this->getBaseUrl();
        $apiUrl = "{$base}/api_validate_pow.php";

        $response = $this->sendWithRetries(
            fn (?string $proxy): Response => $this->http($proxy)
                ->withHeaders($this->browserHeaders([
                    'Content-Type' => 'application/json',
                    'Referer' => $referer ?: "{$base}/pelicula/{$contentId}/",
                ]))
                ->timeout(15)
                ->post($apiUrl, [
                    'action' => 'generate',
                    'content_id' => $contentId,
                    'tabla' => $tabla,
                ]),
            $apiUrl,
            true
        );

        if ($response?->successful() && $response->json('success')) {
            return (string) $response->json('challenge');
        }

        Log::warning("MejortorrentClient: Generación de PoW falló para {$contentId}");

        return null;
    }

    /**
     * Resuelve el desafío Proof of Work buscando un nonce donde sha256(challenge + nonce) comience con '000'.
     */
    public function solvePoW(string $challenge, int $difficulty = 3): int
    {
        $target = str_repeat('0', $difficulty);
        $maxIterations = 10_000_000;

        for ($nonce = 0; $nonce < $maxIterations; $nonce++) {
            if (str_starts_with(hash('sha256', $challenge.$nonce), $target)) {
                return $nonce;
            }
        }

        throw new \RuntimeException('No se pudo resolver el desafío PoW.');
    }

    /**
     * Valida la solución del PoW ante el servidor y obtiene la URL directa de descarga del archivo .torrent.
     */
    public function validatePow(string $challenge, int $nonce, int $contentId = 0, ?string $referer = null): ?string
    {
        $base = $this->getBaseUrl();
        $apiUrl = "{$base}/api_validate_pow.php";

        $response = $this->sendWithRetries(
            fn (?string $proxy): Response => $this->http($proxy)
                ->withHeaders($this->browserHeaders([
                    'Content-Type' => 'application/json',
                    'Referer' => $referer ?: "{$base}/pelicula/{$contentId}/",
                ]))
                ->timeout(15)
                ->post($apiUrl, [
                    'action' => 'validate',
                    'challenge' => $challenge,
                    'nonce' => $nonce,
                ]),
            $apiUrl,
            true
        );

        if ($response?->successful() && $response->json('success')) {
            $this->captchaRequired = false;
            $downloadUrl = (string) $response->json('download_url');
            if (str_starts_with($downloadUrl, '//')) {
                $downloadUrl = 'https:'.$downloadUrl;
            } elseif (str_starts_with($downloadUrl, '/')) {
                $downloadUrl = $this->getBaseUrl().$downloadUrl;
            }

            return $downloadUrl;
        }

        if ($response?->json('status') === 'captcha_required') {
            $this->captchaRequired = true;
        }

        Log::warning('MejortorrentClient: Validación de PoW falló');

        return null;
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

        $response = $this->sendWithRetries(
            fn (?string $proxy): Response => $this->http($proxy)
                ->withHeaders($this->browserHeaders([
                    'Accept' => '*/*',
                    'Referer' => $referer ?: $this->getBaseUrl().'/',
                ]))
                ->timeout(30)
                ->get($url),
            $url,
            true
        );

        if ($response?->successful()) {
            return $response->body();
        }

        Log::warning("MejortorrentClient: Falló descarga binaria de {$url} status ".($response?->status() ?? 'sin respuesta'));

        return null;
    }
}
