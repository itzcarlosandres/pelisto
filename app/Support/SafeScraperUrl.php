<?php

namespace App\Support;

class SafeScraperUrl
{
    /**
     * Valida que la URL use http/https, coincida con el host del scraper configurado
     * (si se indica) y no apunte a direcciones privadas o reservadas (SSRF).
     */
    public static function isAllowed(string $url, ?string $expectedBaseUrl = null): bool
    {
        $trimmed = trim($url);
        if ($trimmed === '' || ! filter_var($trimmed, FILTER_VALIDATE_URL)) {
            return false;
        }

        $parts = parse_url($trimmed);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));

        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            return false;
        }

        if ($expectedBaseUrl !== null && $expectedBaseUrl !== '') {
            $expectedHost = strtolower((string) (parse_url($expectedBaseUrl, PHP_URL_HOST) ?? ''));
            if ($expectedHost !== '' && $host !== $expectedHost && ! str_ends_with($host, '.'.$expectedHost)) {
                return false;
            }
        }

        if (in_array($host, ['localhost', '127.0.0.1', '::1', '0.0.0.0'], true)) {
            return false;
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
        }

        return true;
    }
}
