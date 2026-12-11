<?php

namespace App\Filament\Widgets;

use App\Models\ContentRequest;
use App\Models\Movie;
use App\Models\Series;
use App\Models\Torrent;
use Filament\Widgets\Widget;
use Illuminate\Support\Collection;

class DashboardHighlights extends Widget
{
    protected string $view = 'filament.widgets.dashboard-highlights';

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = 2;

    /**
     * @return array{mostDownloaded: Collection<int, array{title: string, type: string, downloads: int, route: string, posterUrl: string}>, popularTitles: Collection<int, array{title: string, type: string, views: int, route: string, posterUrl: string}>, requestedTitles: Collection<int, array{title: string, type: string, requests: int, route: string, posterUrl: string}>}
     */
    protected function getViewData(): array
    {
        return [
            'mostDownloaded' => $this->mostDownloadedTitles(),
            'popularTitles' => $this->popularTitles(),
            'requestedTitles' => $this->mostRequestedTitles(),
        ];
    }

    /**
     * @return Collection<int, array{title: string, type: string, downloads: int, route: string, posterUrl: string}>
     */
    private function mostDownloadedTitles(): Collection
    {
        return Torrent::query()
            ->publiclyAvailable()
            ->where('downloads_count', '>', 0)
            ->with([
                'movie:id,title,poster_path',
                'series:id,title,poster_path',
            ])
            ->orderByDesc('downloads_count')
            ->limit(48)
            ->get()
            ->map(function (Torrent $torrent): ?array {
                $title = $torrent->movie ?? $torrent->series;

                if (! $title) {
                    return null;
                }

                $type = $torrent->movie ? 'Película' : 'Serie';
                $resource = $torrent->movie ? 'movies' : 'series';

                return [
                    'key' => $resource.'-'.$title->getKey(),
                    'title' => $title->title,
                    'type' => $type,
                    'downloads' => (int) $torrent->downloads_count,
                    'route' => route("filament.admin.resources.{$resource}.edit", ['record' => $title->getKey()]),
                    'posterUrl' => $title->poster_url,
                ];
            })
            ->filter()
            ->groupBy('key')
            ->map(function (Collection $torrents): array {
                $title = $torrents->first();

                return [
                    'title' => $title['title'],
                    'type' => $title['type'],
                    'downloads' => $torrents->sum('downloads'),
                    'route' => $title['route'],
                    'posterUrl' => $title['posterUrl'],
                ];
            })
            ->sortByDesc('downloads')
            ->take(5)
            ->values();
    }

    /**
     * @return Collection<int, array{title: string, type: string, views: int, route: string, posterUrl: string}>
     */
    private function popularTitles(): Collection
    {
        $movies = Movie::query()
            ->published()
            ->select(['id', 'title', 'poster_path', 'views_count'])
            ->orderByDesc('views_count')
            ->limit(6)
            ->get()
            ->map(fn (Movie $movie): array => [
                'title' => $movie->title,
                'type' => 'Película',
                'views' => (int) $movie->views_count,
                'route' => route('filament.admin.resources.movies.edit', ['record' => $movie->getKey()]),
                'posterUrl' => $movie->poster_url,
            ]);

        $series = Series::query()
            ->published()
            ->select(['id', 'title', 'poster_path', 'views_count'])
            ->orderByDesc('views_count')
            ->limit(6)
            ->get()
            ->map(fn (Series $series): array => [
                'title' => $series->title,
                'type' => 'Serie',
                'views' => (int) $series->views_count,
                'route' => route('filament.admin.resources.series.edit', ['record' => $series->getKey()]),
                'posterUrl' => $series->poster_url,
            ]);

        return $movies
            ->merge($series)
            ->sortByDesc('views')
            ->take(5)
            ->values();
    }

    /**
     * @return Collection<int, array{title: string, type: string, requests: int, route: string, posterUrl: string}>
     */
    private function mostRequestedTitles(): Collection
    {
        return ContentRequest::query()
            ->whereIn('status', ['pending', 'reviewing'])
            ->select(['type', 'tmdb_id', 'title', 'year', 'poster_path'])
            ->selectRaw('COUNT(*) as requests_count')
            ->selectRaw('MIN(id) as request_id')
            ->groupBy(['type', 'tmdb_id', 'title', 'year', 'poster_path'])
            ->orderByDesc('requests_count')
            ->limit(5)
            ->get()
            ->map(fn (ContentRequest $request): array => [
                'title' => $request->title,
                'type' => $request->type === 'series' ? 'Serie' : 'Película',
                'requests' => (int) $request->requests_count,
                'route' => route('filament.admin.resources.content-requests.edit', ['record' => $request->request_id]),
                'posterUrl' => $request->poster_path ? asset('storage/'.$request->poster_path) : asset('images/no-poster.svg'),
            ]);
    }
}
