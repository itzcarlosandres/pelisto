<?php

namespace App\Filament\Widgets;

use App\Models\Movie;
use Filament\Widgets\Widget;
use Illuminate\Support\Carbon;

class MovieCatalogPulse extends Widget
{
    protected static bool $isDiscovered = false;

    protected string $view = 'filament.widgets.movie-catalog-pulse';

    protected int|string|array $columnSpan = 'full';

    /**
     * @return array{total: int, published: int, drafts: int, ready: int, readyPercent: int, lastUpdated: string}
     */
    protected function getViewData(): array
    {
        $total = Movie::query()->count();
        $published = Movie::query()->where('status', 'published')->count();
        $drafts = Movie::query()->where('status', 'draft')->count();
        $ready = Movie::query()->has('torrents')->count();
        $readyPercent = $total > 0 ? (int) round(($ready / $total) * 100) : 0;
        $lastUpdatedAt = Movie::query()->max('updated_at');

        return [
            'total' => $total,
            'published' => $published,
            'drafts' => $drafts,
            'ready' => $ready,
            'readyPercent' => $readyPercent,
            'lastUpdated' => $lastUpdatedAt
                ? Carbon::parse($lastUpdatedAt)->locale('es')->diffForHumans()
                : 'sin actividad reciente',
        ];
    }
}
