<?php

namespace App\Services;

use BladeUI\Icons\Factory as IconFactory;
use BladeUI\Icons\IconsManifest;
use Illuminate\Support\Str;

class BrandIconCatalog
{
    public const MODES = [
        'image' => 'Imagen subida',
        'icon_text' => 'Icono y texto',
        'text' => 'Solo texto',
    ];

    /** @var array<string, array{label: string, style: string}>|null */
    private ?array $icons = null;

    public function __construct(
        private readonly IconFactory $iconsFactory,
        private readonly IconsManifest $manifest,
    ) {}

    /**
     * @return array<string, array{label: string, style: string}>
     */
    public function all(): array
    {
        if ($this->icons !== null) {
            return $this->icons;
        }

        $sets = $this->manifest->getManifest($this->iconsFactory->all());
        $names = collect($sets['heroicons'] ?? [])
            ->flatten()
            ->filter(fn (mixed $name): bool => is_string($name) && preg_match('/^[osc]-[a-z0-9-]+$/', $name) === 1)
            ->sort()
            ->values();

        return $this->icons = $names
            ->mapWithKeys(function (string $name): array {
                [$variant, $label] = explode('-', $name, 2);

                return ['heroicon-'.$name => [
                    'label' => Str::of($label)->replace('-', ' ')->title()->toString(),
                    'style' => match ($variant) {
                        's' => 'solid',
                        'c' => 'mini',
                        default => 'outline',
                    },
                ]];
            })
            ->all();
    }

    /** @return array<string, string> */
    public function options(): array
    {
        return collect($this->all())
            ->map(fn (array $icon, string $name): string => $icon['label'])
            ->all();
    }

    public function isValid(?string $name): bool
    {
        return is_string($name) && array_key_exists($name, $this->all());
    }

    /**
     * @return array<string, array{label: string, style: string}>
     */
    public function matching(string $style, string $query = '', int $limit = 60): array
    {
        $query = Str::lower(trim($query));

        return collect($this->all())
            ->filter(function (array $icon, string $name) use ($style, $query): bool {
                if ($icon['style'] !== $style) {
                    return false;
                }

                return $query === '' || str_contains(Str::lower($icon['label'].' '.$name), $query);
            })
            ->take($limit)
            ->all();
    }

    public function countMatching(string $style, string $query = ''): int
    {
        $query = Str::lower(trim($query));

        return collect($this->all())
            ->filter(fn (array $icon, string $name): bool => $icon['style'] === $style && ($query === '' || str_contains(Str::lower($icon['label'].' '.$name), $query)))
            ->count();
    }
}
