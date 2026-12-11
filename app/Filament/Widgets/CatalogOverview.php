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

class CatalogOverview extends StatsOverviewWidget
{
    protected ?string $heading = 'Vista rápida';

    protected ?string $description = 'El estado del catálogo y de la comunidad, en un solo vistazo.';

    protected int|string|array $columnSpan = 'full';

    protected function getStats(): array
    {
        $publishedTitles = Movie::published()->count() + Series::published()->count();
        $draftTitles = Movie::where('status', 'draft')->count() + Series::where('status', 'draft')->count();
        $downloads = (int) Torrent::sum('downloads_count');
        $pendingCommunityItems = ContentRequest::whereIn('status', ['pending', 'reviewing'])->count()
            + Comment::where('status', 'pending')->count()
            + Report::pending()->count();

        return [
            Stat::make('Títulos publicados', number_format($publishedTitles))
                ->description($draftTitles > 0 ? $draftTitles.' borradores por revisar' : 'Catálogo al día')
                ->descriptionIcon('heroicon-m-check-badge')
                ->color('primary'),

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
