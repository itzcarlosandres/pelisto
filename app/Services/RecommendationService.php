<?php

namespace App\Services;

use App\Models\Movie;
use App\Models\Series;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class RecommendationService
{
    private const CACHE_TTL = 300;

    public function __construct(
        private HomeLayoutService $homeLayout,
        private SettingsService $settings,
    ) {}

    /**
     * @return array{items: Collection<int, Movie|Series>, personalized: bool}
     */
    public function for(?User $user, ?int $limit = null): array
    {
        $site = $this->settings->site();
        $limit ??= (int) $site['recommendations_count'];
        $limit = max(4, min(48, $limit));

        if (! $site['recommendations_enabled']) {
            return ['items' => collect(), 'personalized' => false];
        }

        if (! $user || ! $user->personalized_recommendations) {
            return ['items' => $this->fallback($limit), 'personalized' => false];
        }

        /** @var array{items: array<int, string>, personalized: bool} $snapshot */
        $snapshot = Cache::remember(
            $this->cacheKey($user),
            self::CACHE_TTL,
            fn (): array => $this->snapshot($this->personalized($user, $limit)),
        );

        return $this->hydrate($snapshot);
    }

    public function recordVisit(User $user, Movie|Series $media): void
    {
        if (! $user->personalized_recommendations) {
            return;
        }

        $user->titleVisits()->updateOrCreate(
            ['media_type' => $this->type($media), 'media_id' => $media->id],
            ['visited_at' => now()],
        );

        $this->forget($user);
    }

    public function clearHistory(User $user): void
    {
        $user->titleVisits()->delete();
        $this->forget($user);
    }

    public function forget(User $user): void
    {
        Cache::forget($this->cacheKey($user));
    }

    /**
     * @return array{items: Collection<int, Movie|Series>, personalized: bool}
     */
    private function personalized(User $user, int $limit): array
    {
        $saved = $user->savedTitles()->get(['media_type', 'media_id']);
        $visits = $user->titleVisits()
            ->where('visited_at', '>=', now()->subDays(30))
            ->get(['media_type', 'media_id']);

        /** @var array<int, int> $genreWeights */
        $genreWeights = [];
        $excluded = collect();

        foreach ([['entries' => $saved, 'weight' => 4], ['entries' => $visits, 'weight' => 1]] as $signal) {
            $references = [];
            foreach ($signal['entries'] as $entry) {
                $reference = $entry->media_type.':'.$entry->media_id;
                $excluded->push($reference);
                $references[] = $reference;
            }

            foreach ($this->genresFor($references) as $genre) {
                $genreWeights[$genre->id] = ($genreWeights[$genre->id] ?? 0) + $signal['weight'];
            }
        }

        if ($genreWeights === []) {
            return ['items' => $this->fallback($limit), 'personalized' => false];
        }

        $items = $this->candidates($excluded->unique()->all())
            ->map(function (Movie|Series $item) use ($genreWeights): Movie|Series {
                $item->recommendation_score = $item->genres->sum(
                    fn ($genre): int => $genreWeights[$genre->id] ?? 0,
                );

                return $item;
            })
            ->filter(fn (Movie|Series $item): bool => $item->recommendation_score > 0)
            ->sort(function (Movie|Series $left, Movie|Series $right): int {
                return [
                    $right->recommendation_score,
                    $right->views_count,
                    (float) ($right->imdb_rating ?: $right->rating_tmdb),
                    $right->created_at?->getTimestamp() ?? 0,
                ] <=> [
                    $left->recommendation_score,
                    $left->views_count,
                    (float) ($left->imdb_rating ?: $left->rating_tmdb),
                    $left->created_at?->getTimestamp() ?? 0,
                ];
            })
            ->values();

        $personalized = $items->take($limit);

        return [
            'items' => $personalized
                ->concat($this->fallback($limit, $excluded->merge($personalized->map($this->key(...)))->all()))
                ->unique($this->key(...))
                ->take($limit)
                ->values(),
            'personalized' => $personalized->isNotEmpty(),
        ];
    }

    /**
     * @param  array<int, string>  $excluded
     * @return Collection<int, Movie|Series>
     */
    private function fallback(int $limit, array $excluded = []): Collection
    {
        $editorial = $this->homeLayout->selected($this->settings->site()['recommendation_items'] ?? [])
            ->filter(fn (Movie|Series $item): bool => filled($item->poster_path));

        return $editorial
            ->concat($this->candidates($excluded))
            ->filter(fn (Movie|Series $item): bool => ! in_array($this->key($item), $excluded, true))
            ->unique($this->key(...))
            ->take($limit)
            ->values();
    }

    /**
     * @param  array<int, string>  $excluded
     * @return Collection<int, Movie|Series>
     */
    private function candidates(array $excluded = []): Collection
    {
        $movieIds = $this->idsFor($excluded, 'movie');
        $seriesIds = $this->idsFor($excluded, 'series');
        $movies = $this->homeLayout->applyCardRelations(Movie::published())
            ->whereNotIn('id', $movieIds)
            ->whereNotNull('poster_path')
            ->where('poster_path', '!=', '')
            ->with(['genres'])
            ->orderByDesc('views_count')
            ->orderByDesc('rating_tmdb')
            ->latest()
            ->take(48)
            ->get();
        $series = $this->homeLayout->applyCardRelations(Series::published())
            ->whereNotIn('id', $seriesIds)
            ->whereNotNull('poster_path')
            ->where('poster_path', '!=', '')
            ->with(['genres'])
            ->orderByDesc('views_count')
            ->orderByDesc('rating_tmdb')
            ->latest()
            ->take(48)
            ->get();

        return $movies->concat($series)
            ->sort(function (Movie|Series $left, Movie|Series $right): int {
                return [
                    $right->views_count,
                    (float) ($right->imdb_rating ?: $right->rating_tmdb),
                    $right->created_at?->getTimestamp() ?? 0,
                ] <=> [
                    $left->views_count,
                    (float) ($left->imdb_rating ?: $left->rating_tmdb),
                    $left->created_at?->getTimestamp() ?? 0,
                ];
            })
            ->values();
    }

    /** @param array<int, string> $references */
    private function idsFor(array $references, string $type): array
    {
        return collect($references)
            ->filter(fn (string $reference): bool => str_starts_with($reference, $type.':'))
            ->map(fn (string $reference): int => (int) str($reference)->after(':')->toString())
            ->filter()
            ->all();
    }

    /** @param array<int, string> $references */
    private function genresFor(array $references): Collection
    {
        return Movie::query()
            ->whereIn('id', $this->idsFor($references, 'movie'))
            ->with('genres')
            ->get()
            ->pluck('genres')
            ->flatten()
            ->concat(
                Series::query()
                    ->whereIn('id', $this->idsFor($references, 'series'))
                    ->with('genres')
                    ->get()
                    ->pluck('genres')
                    ->flatten(),
            );
    }

    private function cacheKey(User $user): string
    {
        $site = $this->settings->site();

        return 'recommendations.v2.'.$user->id.'.'.sha1(json_encode([
            $site['recommendations_enabled'],
            $site['recommendations_count'],
            $site['recommendation_items'],
        ], JSON_THROW_ON_ERROR));
    }

    /**
     * @param  array{items: Collection<int, Movie|Series>, personalized: bool}  $recommendations
     * @return array{items: array<int, string>, personalized: bool}
     */
    private function snapshot(array $recommendations): array
    {
        return [
            'items' => $recommendations['items']->map($this->key(...))->all(),
            'personalized' => $recommendations['personalized'],
        ];
    }

    /**
     * @param  array{items: array<int, string>, personalized: bool}  $snapshot
     * @return array{items: Collection<int, Movie|Series>, personalized: bool}
     */
    private function hydrate(array $snapshot): array
    {
        $references = collect($snapshot['items']);
        $items = collect();

        foreach (['movie' => Movie::class, 'series' => Series::class] as $type => $model) {
            $models = $this->homeLayout->applyCardRelations($model::published())
                ->whereIn('id', $this->idsFor($references->all(), $type))
                ->with(['genres'])
                ->get()
                ->mapWithKeys(fn (Movie|Series $item): array => [$this->key($item) => $item]);

            $items = $items->merge($models);
        }

        $available = $references
            ->map(fn (string $reference): Movie|Series|null => $items->get($reference))
            ->filter()
            ->values();

        return [
            'items' => $available,
            'personalized' => $snapshot['personalized'] && $available->isNotEmpty(),
        ];
    }

    private function key(Movie|Series $item): string
    {
        return $this->type($item).':'.$item->id;
    }

    private function type(Model $item): string
    {
        return $item instanceof Movie ? 'movie' : 'series';
    }
}
