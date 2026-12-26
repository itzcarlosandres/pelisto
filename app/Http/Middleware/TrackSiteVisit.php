<?php

namespace App\Http\Middleware;

use App\Models\SiteVisit;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class TrackSiteVisit
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $this->shouldTrack($request, $response)) {
            return $response;
        }

        try {
            $today = now()->toDateString();
            $ua = (string) $request->userAgent();
            $ip = (string) ($request->ip() ?? '0.0.0.0');

            SiteVisit::create([
                'visited_date' => $today,
                'country_code' => $this->resolveCountryCode($request),
                'device_type' => $this->resolveDevice($ua),
                'source' => $this->resolveSource($request),
                'path' => Str::limit('/'.ltrim($request->path(), '/'), 250, ''),
                'visitor_hash' => md5($ip.'|'.$ua.'|'.$today),
                'created_at' => now(),
            ]);
        } catch (\Throwable) {
            // No interrumpir la navegación si aún no existe la tabla o hay un error puntual de escritura.
        }

        return $response;
    }

    protected function shouldTrack(Request $request, Response $response): bool
    {
        if (! $request->isMethod('GET') || $request->expectsJson() || $response->getStatusCode() >= 400) {
            return false;
        }

        if ($request->is('admin', 'admin/*', 'livewire/*', 'api/*', 'up', 'sitemap*', 'robots.txt', 'storage/*')) {
            return false;
        }

        $ua = strtolower((string) $request->userAgent());
        if ($ua === '' || preg_match('/bot|crawl|spider|slurp|bingpreview|facebookexternalhit|telegrambot|whatsapp|curl|wget|python|headless/i', $ua)) {
            return false;
        }

        return true;
    }

    protected function resolveCountryCode(Request $request): ?string
    {
        $raw = strtoupper(trim((string) ($request->header('CF-IPCountry') ?? $request->header('X-Country-Code') ?? '')));

        if (strlen($raw) !== 2 || in_array($raw, ['XX', 'T1'], true)) {
            return null;
        }

        return $raw;
    }

    protected function resolveDevice(string $ua): string
    {
        if (preg_match('/ipad|tablet|playbook|silk|(android(?!.*mobi))/i', $ua)) {
            return 'tablet';
        }

        if (preg_match('/mobile|iphone|ipod|android.*mobi|blackberry|opera mini|iemobile/i', $ua)) {
            return 'mobile';
        }

        return 'desktop';
    }

    protected function resolveSource(Request $request): string
    {
        $utm = strtolower(trim((string) $request->query('utm_source', '')));
        if ($utm !== '') {
            return match (true) {
                str_contains($utm, 'telegram') => 'Telegram',
                str_contains($utm, 'google') => 'Google',
                str_contains($utm, 'facebook') || $utm === 'fb' => 'Facebook',
                str_contains($utm, 'instagram') || $utm === 'ig' => 'Instagram',
                str_contains($utm, 'tiktok') => 'TikTok',
                str_contains($utm, 'youtube') => 'YouTube',
                str_contains($utm, 'twitter') || $utm === 'x' => 'X / Twitter',
                default => Str::limit(ucfirst($utm), 36, ''),
            };
        }

        $referer = trim((string) $request->headers->get('referer', ''));
        if ($referer === '') {
            return 'Directo';
        }

        $host = strtolower((string) parse_url($referer, PHP_URL_HOST));
        $currentHost = strtolower($request->getHost());

        if ($host === '' || $host === $currentHost || str_ends_with($host, '.'.$currentHost)) {
            return 'Directo';
        }

        return match (true) {
            str_contains($host, 'google.') => 'Google',
            str_contains($host, 'bing.') || str_contains($host, 'yahoo.') || str_contains($host, 'duckduckgo.') || str_contains($host, 'yandex.') => 'Buscadores',
            str_contains($host, 't.me') || str_contains($host, 'telegram.') => 'Telegram',
            str_contains($host, 'facebook.') || str_contains($host, 'fb.') => 'Facebook',
            str_contains($host, 'instagram.') => 'Instagram',
            str_contains($host, 'tiktok.') => 'TikTok',
            str_contains($host, 'youtube.') || str_contains($host, 'youtu.be') => 'YouTube',
            str_contains($host, 'twitter.') || $host === 'x.com' || $host === 't.co' => 'X / Twitter',
            str_contains($host, 'reddit.') => 'Reddit',
            default => Str::limit(preg_replace('/^www\./', '', $host) ?: 'Referencias', 36, ''),
        };
    }
}
