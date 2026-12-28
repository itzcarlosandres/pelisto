<?php

namespace App\Services;

use App\Models\Movie;
use App\Models\Series;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class HomeLayoutService
{
    public const SORTS = ['date' => 'Más recientes', 'modified' => 'Actualizados', 'imdb' => 'Calificación IMDb', 'tmdb' => 'Calificación TMDB', 'views_historic' => 'Más vistos', 'title' => 'Título A–Z'];

    public const CACHE_SECTIONS_KEY = 'home.layout.sections.v1';

    public const CACHE_SLIDES_KEY = 'home.layout.slides.v1';

    public function __construct(
        private SettingsService $settings,
        private UpcomingReleasesService $upcomingReleases,
    ) {}

    public function flushCache(): void
    {
        Cache::forget(self::CACHE_SECTIONS_KEY);
        Cache::forget(self::CACHE_SLIDES_KEY);
    }

    public function sorted(Builder $query, string $sort): Builder
    {
        match ($sort) {
            'title' => $query->orderBy('title'),
            'imdb' => $query->orderByDesc('imdb_rating'),
            'tmdb' => $query->orderByDesc('rating_tmdb'),
            'modified' => $query->latest('updated_at'),
            'views_historic' => $query->orderByDesc('views_count'),
            default => $query->latest('updated_at'),
        };

        return $query->orderByDesc('id');
    }

    public function applyCardRelations(Builder $query): Builder
    {
        $userId = auth()->id();
        $with = ['torrents'];
        if ($userId) {
            $with['ratings'] = fn ($q) => $q->where('user_id', $userId);
        }

        return $query->with($with)
            ->withAvg('ratings', 'score')
            ->withCount('ratings');
    }

    /** @return Collection<int, array<string, mixed>> */
    public function sections(): Collection
    {
        if (auth()->guest()) {
            return Cache::remember(self::CACHE_SECTIONS_KEY, 120, fn (): Collection => $this->buildSections());
        }

        return $this->buildSections();
    }

    /** @return Collection<int, array<string, mixed>> */
    private function buildSections(): Collection
    {
        return collect($this->settings->site()['home_sections'])->filter(fn (array $section): bool => (bool) $section['enabled'])->map(function (array $section): array {
            if ($section['type'] === 'discovery') {
                return [...$section, 'media_type' => null, 'content' => collect()];
            }

            if ($section['type'] === 'upcoming_releases') {
                $count = max(1, min(48, (int) ($section['count'] ?? 14)));

                return [...$section, 'media_type' => 'upcoming', 'content' => $this->upcomingReleases->list($count)];
            }

            $isSeries = in_array($section['type'], ['latest_series', 'latest_documentales', 'manual_series'], true);
            $type = $isSeries ? 'series' : 'movie';
            $count = max(1, min(48, (int) $section['count']));
            if (str_starts_with($section['type'], 'manual_')) {
                $items = $this->selected($section['items'] ?? [], $type)->take($count);
            } else {
                $query = $isSeries ? Series::published() : Movie::published();
                if ($section['type'] === 'quality_movies') {
                    $query->whereHas('torrents', fn (Builder $query): Builder => $query->where('quality', $section['quality']));
                } elseif ($section['type'] === 'latest_documentales') {
                    $query->whereHas('genres', fn (Builder $query): Builder => $query->where('slug', 'documental'));
                } elseif ($section['type'] === 'latest_series') {
                    $query->whereDoesntHave('genres', fn (Builder $query): Builder => $query->where('slug', 'documental'));
                }
                $items = $this->sorted($this->applyCardRelations($query), $section['sort'])->take($count)->get();
            }

            return [...$section, 'media_type' => $type, 'content' => $items];
        })->filter(fn (array $section): bool => $section['type'] === 'discovery' || $section['content']->isNotEmpty())->values();
    }

    public function slides(): Collection
    {
        if (auth()->guest()) {
            return Cache::remember(self::CACHE_SLIDES_KEY, 120, fn (): Collection => $this->buildSlides());
        }

        return $this->buildSlides();
    }

    private function buildSlides(): Collection
    {
        $site = $this->settings->site();
        if (! $site['slider_enabled']) {
            return collect();
        }
        $limit = max(1, min(12, (int) $site['slider_count']));
        if ($site['slider_mode'] === 'manual') {
            return $this->selected($site['slider_items'])->take($limit)->values();
        }
        $movies = $this->applyCardRelations(Movie::published())->whereNotNull('backdrop_path')->where('backdrop_path', '!=', '')->orderByDesc('is_featured')->latest('updated_at')->take($limit)->get();
        $series = $this->applyCardRelations(Series::published())->whereNotNull('backdrop_path')->where('backdrop_path', '!=', '')->orderByDesc('is_featured')->latest('updated_at')->take($limit)->get();

        return $movies->toBase()->concat($series)->sortByDesc('updated_at')->sortByDesc('is_featured')->take($limit)->values();
    }

    /** @param array<int, array{reference: string}> $entries */
    public function selected(array $entries, ?string $onlyType = null): Collection
    {
        $references = collect($entries)->pluck('reference')->filter(fn ($reference): bool => is_string($reference) && preg_match('/^(movie|series):[1-9][0-9]*$/D', $reference))->unique()->take(48);
        $items = collect();
        foreach (['movie' => Movie::class, 'series' => Series::class] as $type => $model) {
            if ($onlyType && $onlyType !== $type) {
                continue;
            }
            $ids = $references->filter(fn (string $reference): bool => str_starts_with($reference, $type.':'))->map(fn (string $reference): string => explode(':', $reference)[1]);
            $items = $items->merge($this->applyCardRelations($model::published())->whereIn('id', $ids)->get()->mapWithKeys(fn ($item): array => [$type.':'.$item->id => $item]));
        }

        return $references->map(fn (string $reference) => $items->get($reference))->filter()->values();
    }
}
