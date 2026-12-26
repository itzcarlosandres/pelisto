<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Almacén de ajustes de la aplicación, persistidos en base de datos y cacheados.
 *
 * Permite cambiar la configuración (como la API key de TMDB) desde el panel de
 * administración sin tocar el archivo .env ni reiniciar los procesos.
 */
class SettingsService
{
    protected const CACHE_KEY = 'app.settings';

    protected const CACHE_TTL = 300;

    /** @var array<string, string|null>|null */
    protected ?array $memoryCache = null;

    /** @var array<string, mixed>|null */
    protected ?array $siteCache = null;

    /**
     * @return array<string, string|null>
     */
    public function all(): array
    {
        $load = function (): array {
            if (! Schema::hasTable('settings')) {
                return [];
            }

            return Setting::query()
                ->get()
                ->mapWithKeys(fn (Setting $setting): array => [$setting->key => $setting->value])
                ->all();
        };

        if (DB::transactionLevel() > 0) {
            return $load();
        }

        if ($this->memoryCache !== null) {
            return $this->memoryCache;
        }

        return $this->memoryCache = Cache::remember(self::CACHE_KEY, self::CACHE_TTL, $load);
    }

    public function get(string $key, ?string $default = null): ?string
    {
        $value = $this->all()[$key] ?? null;

        return ($value === null || $value === '') ? $default : $value;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->all());
    }

    public function set(string $key, ?string $value): void
    {
        if (! Schema::hasTable('settings')) {
            return;
        }

        Setting::updateOrCreate(['key' => $key], ['value' => $value]);

        $this->flush();
    }

    public function setMany(array $values): void
    {
        DB::transaction(function () use ($values): void {
            foreach ($values as $key => $value) {
                Setting::updateOrCreate(['key' => $key], ['value' => $value]);
            }
            DB::afterCommit(fn () => $this->flush());
        });
    }

    /** @return array<string, mixed> */
    public function site(): array
    {
        if (DB::transactionLevel() === 0 && $this->siteCache !== null) {
            return $this->siteCache;
        }

        $stored = json_decode($this->get('site', '{}'), true);
        $site = array_replace(config('site'), is_array($stored) ? array_intersect_key($stored, config('site')) : []);
        $sections = $site['home_sections'] ?? [];
        $defaultSections = config('site.home_sections', []);
        $discovery = collect($defaultSections)->first(fn (array $section): bool => ($section['type'] ?? null) === 'discovery');

        if ($discovery && ! collect($sections)->contains(fn (array $section): bool => ($section['type'] ?? null) === 'discovery')) {
            $sections[] = $discovery;
        }

        $site['home_sections'] = $sections;
        $site['telegram_channel_url'] = trim((string) $this->get('telegram_channel_url', ''));
        $site['telegram_button_text'] = trim((string) $this->get('telegram_button_text', ''))
            ?: TelegramPublisherService::defaultButtonText();
        $site['deepseek_enabled'] = (bool) ((int) $this->get('deepseek_enabled', '0'));
        $site['deepseek_auto_seo'] = (bool) ((int) $this->get('deepseek_auto_seo', '1'));
        $site['deepseek_model'] = trim((string) $this->get('deepseek_model', ''))
            ?: (string) config('services.deepseek.model', 'deepseek-flash');

        if (DB::transactionLevel() === 0) {
            $this->siteCache = $site;
        }

        return $site;
    }

    public function indexable(): bool
    {
        return app()->isProduction() && (bool) $this->site()['indexable'];
    }

    public function imageUrl(?string $path): ?string
    {
        return $path ? asset('storage/'.$path) : null;
    }

    public function forget(string $key): void
    {
        if (! Schema::hasTable('settings')) {
            return;
        }

        Setting::where('key', $key)->delete();

        $this->flush();
    }

    public function clearMemoryCache(): void
    {
        $this->memoryCache = null;
        $this->siteCache = null;
    }

    public function flush(): void
    {
        $this->clearMemoryCache();
        Cache::forget(self::CACHE_KEY);
    }
}
