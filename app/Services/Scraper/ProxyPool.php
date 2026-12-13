<?php

namespace App\Services\Scraper;

use App\Services\SettingsService;
use Illuminate\Support\Facades\Cache;

/**
 * Gestiona la lista de proxies del scraper: selección, rotación y descarte
 * temporal de los que fallan.
 */
class ProxyPool
{
    public function __construct(
        protected SettingsService $settings,
    ) {}

    public function mode(): string
    {
        return (string) $this->settings->get('scraper_proxy_mode', 'off');
    }

    public function enabled(): bool
    {
        return $this->mode() !== 'off' && $this->all() !== [];
    }

    /**
     * Proxies válidos configurados.
     *
     * @return array<int, string>
     */
    public function all(): array
    {
        $raw = (string) $this->settings->get('scraper_proxy_list', '');

        return collect(preg_split('/\R/', $raw) ?: [])
            ->map(fn (string $line): string => trim($line))
            ->filter(fn (string $line): bool => $this->isValid($line))
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Proxy para la siguiente petición, según el modo configurado.
     */
    public function forRequest(): ?string
    {
        if (! $this->enabled()) {
            return null;
        }

        $proxies = $this->healthy();
        if ($proxies === []) {
            return null;
        }

        return match ($this->mode()) {
            'single' => $proxies[0],
            'sticky' => $this->stickyProxy($proxies),
            default => $proxies[array_rand($proxies)],
        };
    }

    /**
     * Registra un fallo: tras varios, el proxy entra en cuarentena 30 minutos.
     */
    public function rotateAfter(string $proxy): void
    {
        $failures = (int) Cache::get($this->failureKey($proxy), 0) + 1;
        Cache::put($this->failureKey($proxy), $failures, now()->addMinutes(30));
        Cache::forget($this->stickyKey());

        if ($failures >= max(1, (int) $this->settings->get('scraper_proxies_fail_threshold', 2))) {
            Cache::put($this->cooldownKey($proxy), true, now()->addMinutes(30));
        }
    }

    public function markWorking(string $proxy): void
    {
        Cache::forget($this->failureKey($proxy));
        Cache::forget($this->cooldownKey($proxy));
    }

    public function isValid(string $proxy): bool
    {
        $parts = parse_url($proxy);

        return is_array($parts)
            && ! empty($parts['host'])
            && ! empty($parts['port'])
            && in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https', 'socks5', 'socks5h'], true);
    }

    /**
     * Versión sin credenciales, para mostrar en la interfaz o en logs.
     */
    public function mask(string $proxy): string
    {
        $parts = parse_url($proxy);

        return ($parts['scheme'] ?? 'http').'://'.($parts['host'] ?? '?').':'.($parts['port'] ?? '?');
    }

    /**
     * @param  array<int, string>  $proxies
     */
    protected function stickyProxy(array $proxies): string
    {
        return Cache::remember($this->stickyKey(), now()->addMinutes(35), fn (): string => $proxies[array_rand($proxies)]);
    }

    /**
     * @return array<int, string>
     */
    protected function healthy(): array
    {
        return array_values(array_filter(
            $this->all(),
            fn (string $proxy): bool => ! Cache::get($this->cooldownKey($proxy), false)
        ));
    }

    protected function stickyKey(): string
    {
        // Una IP por ventana de 30 minutos: suficiente para conservar cf_clearance.
        return 'scraper_proxy_sticky:'.intdiv(time(), 1800);
    }

    protected function failureKey(string $proxy): string
    {
        return 'scraper_proxy_failures:'.md5($proxy);
    }

    protected function cooldownKey(string $proxy): string
    {
        return 'scraper_proxy_cooldown:'.md5($proxy);
    }
}
