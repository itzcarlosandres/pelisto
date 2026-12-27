<?php

namespace App\Services;

use App\Models\Movie;
use App\Models\Series;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class UpcomingReleasesService
{
    public function __construct(protected TmdbService $tmdb) {}

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function list(int $limit = 14): Collection
    {
        if (! $this->tmdb->hasApiKey()) {
            return collect();
        }

        $cutoff = now()->subDays(3)->toDateString();

        $movies = collect($this->tmdb->getUpcomingMovies(1))
            ->map(fn (array $item): ?array => $this->normalizeItem($item, 'movie', $cutoff))
            ->filter();

        $series = collect($this->tmdb->getUpcomingSeries(1))
            ->map(fn (array $item): ?array => $this->normalizeItem($item, 'series', $cutoff))
            ->filter();

        $combined = $movies->concat($series)
            ->sortByDesc('popularity')
            ->unique(fn (array $item): string => $item['type'].':'.$item['tmdb_id'])
            ->take(max(1, min(48, $limit)))
            ->values();

        if ($combined->isEmpty()) {
            return collect();
        }

        $movieIds = $combined->where('type', 'movie')->pluck('tmdb_id')->all();
        $seriesIds = $combined->where('type', 'series')->pluck('tmdb_id')->all();

        $existingMovies = ! empty($movieIds)
            ? Movie::published()->whereIn('tmdb_id', $movieIds)->get(['id', 'tmdb_id', 'slug'])->keyBy('tmdb_id')
            : collect();

        $existingSeries = ! empty($seriesIds)
            ? Series::published()->whereIn('tmdb_id', $seriesIds)->get(['id', 'tmdb_id', 'slug'])->keyBy('tmdb_id')
            : collect();

        return $combined->map(function (array $item) use ($existingMovies, $existingSeries): array {
            $match = $item['type'] === 'movie'
                ? $existingMovies->get($item['tmdb_id'])
                : $existingSeries->get($item['tmdb_id']);

            if ($match) {
                $item['available'] = true;
                $item['url'] = route($item['type'] === 'movie' ? 'movie.show' : 'series.show', $match->slug);
            } else {
                $item['available'] = false;
                $item['url'] = auth()->check()
                    ? route('account.requests.create', ['title' => $item['title']])
                    : route('login', ['return' => route('account.requests.create', ['title' => $item['title']], false)]);
            }

            return $item;
        });
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>|null
     */
    protected function normalizeItem(array $item, string $type, string $cutoff): ?array
    {
        $tmdbId = (int) ($item['id'] ?? 0);
        $posterPath = trim((string) ($item['poster_path'] ?? ''));
        $title = trim((string) ($type === 'movie' ? ($item['title'] ?? '') : ($item['name'] ?? '')));
        $rawDate = trim((string) ($type === 'movie' ? ($item['release_date'] ?? '') : ($item['first_air_date'] ?? '')));

        if ($tmdbId <= 0 || $posterPath === '' || $title === '' || $rawDate === '' || $rawDate < $cutoff) {
            return null;
        }

        try {
            $date = Carbon::parse($rawDate)->locale('es');
            $releaseLabel = ucfirst($date->translatedFormat('d M'));
            $year = $date->year;
        } catch (\Throwable) {
            return null;
        }

        $rating = isset($item['vote_average']) && (float) $item['vote_average'] > 0
            ? number_format((float) $item['vote_average'], 1)
            : null;

        return [
            'tmdb_id' => $tmdbId,
            'type' => $type,
            'title' => $title,
            'year' => $year,
            'release_date' => $rawDate,
            'release_label' => $releaseLabel,
            'poster_url' => 'https://image.tmdb.org/t/p/w342'.$posterPath,
            'rating' => $rating,
            'popularity' => (float) ($item['popularity'] ?? 0),
        ];
    }
}
