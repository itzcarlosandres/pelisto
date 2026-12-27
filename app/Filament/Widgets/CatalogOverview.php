<?php

namespace App\Filament\Widgets;

use App\Models\Comment;
use App\Models\ContentRequest;
use App\Models\Movie;
use App\Models\Report;
use App\Models\Series;
use App\Models\Torrent;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Carbon;

class CatalogOverview extends StatsOverviewWidget
{
    protected ?string $heading = 'Catálogo cinematográfico';

    protected ?string $description = 'Vista rápida del catálogo, descargas y comunidad en un solo bloque.';

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $moviesTotal = Movie::query()->count();
        $seriesTotal = Series::query()->count();
        $publishedTitles = Movie::published()->count() + Series::published()->count();
        $draftTitles = Movie::where('status', 'draft')->count() + Series::where('status', 'draft')->count();
        $readyMovies = Movie::query()->has('torrents')->count();
        $readyPercent = $moviesTotal > 0 ? (int) round(($readyMovies / $moviesTotal) * 100) : 0;
        $lastUpdatedAt = Movie::query()->max('updated_at');
        $lastUpdated = $lastUpdatedAt ? Carbon::parse($lastUpdatedAt)->locale('es')->diffForHumans() : 'sin actividad';

        $downloads = (int) Torrent::sum('downloads_count');
        $pendingCommunityItems = ContentRequest::whereIn('status', ['pending', 'reviewing'])->count()
            + Comment::where('status', 'pending')->count()
            + Report::pending()->count();

        return [
            Stat::make('Títulos publicados', number_format($publishedTitles))
                ->description("{$moviesTotal} películas · {$seriesTotal} series".($draftTitles > 0 ? " · {$draftTitles} borradores" : ''))
                ->descriptionIcon('heroicon-m-film')
                ->color('primary'),

            Stat::make('Listos para descargar', "{$readyPercent}%")
                ->description("{$readyMovies} películas con torrent · act. {$lastUpdated}")
                ->descriptionIcon('heroicon-m-check-badge')
                ->color('success'),

            Stat::make('Descargas totales', number_format($downloads))
                ->description('Actividad acumulada de torrents')
                ->descriptionIcon('heroicon-m-arrow-down-circle')
                ->color('info'),

            Stat::make('Pendiente de atención', number_format($pendingCommunityItems))
                ->description($pendingCommunityItems > 0 ? 'Pedidos, comentarios o reportes' : 'No hay tareas pendientes')
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color($pendingCommunityItems > 0 ? 'warning' : 'success'),
        ];
    }
}
