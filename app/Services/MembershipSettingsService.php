<?php

namespace App\Services;

/**
 * Lee y guarda la configuración de membresías, combinando los valores por
 * defecto de config/membership.php con los cambios hechos desde el panel.
 */
class MembershipSettingsService
{
    public const SETTINGS_KEY = 'membership';

    public function __construct(
        protected SettingsService $settings,
    ) {}

    /**
     * Configuración por defecto declarada en el archivo de configuración.
     *
     * @return array<string, mixed>
     */
    public function defaults(): array
    {
        return require config_path('membership.php');
    }

    /**
     * Configuración efectiva (por defecto + cambios guardados).
     *
     * @return array<string, mixed>
     */
    public function all(): array
    {
        $defaults = $this->defaults();
        $stored = [];

        try {
            $stored = json_decode((string) $this->settings->get(self::SETTINGS_KEY, ''), true);
        } catch (\Throwable) {
            // Sin base de datos (instalación limpia) se usan los valores por defecto.
        }

        if (! is_array($stored)) {
            return $defaults;
        }

        foreach (['plans', 'payment_methods', 'tiers', 'benefits'] as $collectionKey) {
            if (array_key_exists($collectionKey, $stored) && is_array($stored[$collectionKey])) {
                $defaults[$collectionKey] = $stored[$collectionKey];
                unset($stored[$collectionKey]);
            }
        }

        return array_replace_recursive($defaults, $stored);
    }

    /**
     * Guarda la configuración completa y la aplica en caliente.
     *
     * @param  array<string, mixed>  $settings
     */
    public function save(array $settings): void
    {
        $this->settings->set(self::SETTINGS_KEY, json_encode($settings, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $this->applyToConfig();
    }

    /**
     * Vuelca la configuración efectiva en config('membership.*').
     */
    public function applyToConfig(): void
    {
        try {
            config(['membership' => $this->all()]);
        } catch (\Throwable) {
            config(['membership' => $this->defaults()]);
        }
    }

    /**
     * Convierte la configuración a la estructura que espera el formulario.
     *
     * @return array<string, mixed>
     */
    public function toForm(): array
    {
        $all = $this->all();

        return [
            'currency' => $all['currency'] ?? 'USD',
            'currency_symbol' => $all['currency_symbol'] ?? '$',
            'plans' => collect($all['plans'] ?? [])->map(fn (array $plan, string $key): array => ['key' => $key] + $plan)->values()->all(),
            'payment_methods' => collect($all['payment_methods'] ?? [])->map(fn (array $method, string $key): array => ['key' => $key] + $method)->values()->all(),
            'tiers' => collect($all['tiers'] ?? [])->map(fn (array $tier, string $key): array => ['key' => $key] + $tier)->values()->all(),
            'benefits' => collect($all['benefits'] ?? [])->map(fn (string $description, string $key): array => ['key' => $key, 'description' => $description])->values()->all(),
        ];
    }

    /**
     * Reconstruye la configuración desde el estado del formulario.
     *
     * @param  array<string, mixed>  $form
     * @return array<string, mixed>
     */
    public function fromForm(array $form): array
    {
        $settings = $this->all();

        $settings['currency'] = strtoupper(trim((string) ($form['currency'] ?? 'USD')) ?: 'USD');
        $settings['currency_symbol'] = trim((string) ($form['currency_symbol'] ?? '$')) ?: '$';

        $settings['plans'] = collect($form['plans'] ?? [])
            ->filter(fn (array $plan): bool => filled($plan['key'] ?? null))
            ->mapWithKeys(fn (array $plan): array => [trim($plan['key']) => [
                'tier' => $plan['tier'] ?? 'supporter',
                'label' => trim((string) ($plan['label'] ?? $plan['key'])),
                'days' => max(1, (int) ($plan['days'] ?? 30)),
                'price' => round((float) ($plan['price'] ?? 0), 2),
            ]])
            ->all();

        $settings['payment_methods'] = collect($form['payment_methods'] ?? [])
            ->filter(fn (array $method): bool => filled($method['key'] ?? null))
            ->mapWithKeys(fn (array $method): array => [trim($method['key']) => [
                'label' => trim((string) ($method['label'] ?? $method['key'])),
                'instructions' => (string) ($method['instructions'] ?? ''),
            ]])
            ->all();

        $settings['tiers'] = collect($form['tiers'] ?? [])
            ->filter(fn (array $tier): bool => filled($tier['key'] ?? null))
            ->mapWithKeys(fn (array $tier): array => [trim($tier['key']) => [
                'label' => trim((string) ($tier['label'] ?? $tier['key'])),
                'badge_color' => $tier['badge_color'] ?? 'gray',
                'benefits' => array_values($tier['benefits'] ?? []),
            ]])
            ->all();

        $settings['benefits'] = collect($form['benefits'] ?? [])
            ->filter(fn (array $benefit): bool => filled($benefit['key'] ?? null))
            ->mapWithKeys(fn (array $benefit): array => [trim($benefit['key']) => (string) ($benefit['description'] ?? '')])
            ->all();

        return $settings;
    }
}
