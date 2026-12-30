<?php

namespace App\Http\Controllers;

use App\Models\Franchise;
use App\Models\Movie;
use App\Models\Quality;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class FranchiseController extends Controller
{
    /**
     * Display the paginated archive of movie collections and sagas.
     */
    public function index(Request $request): View
    {
        $q = trim($request->string('q', '')->limit(100, '')->toString());
        $requestedSort = $request->string('sort', 'movies')->toString();
        $sort = in_array($requestedSort, ['movies', 'recent', 'name'], true) ? $requestedSort : 'movies';

        $query = Franchise::query()
            ->whereHas('movies', fn (Builder $query): Builder => $query->published())
            ->withCount(['movies' => fn (Builder $query): Builder => $query->published()])
            ->withMin(['movies as first_movie_year' => fn (Builder $query): Builder => $query->published()], 'release_year')
            ->withMax(['movies as latest_movie_year' => fn (Builder $query): Builder => $query->published()], 'release_year')
            ->with([
                'movies' => fn (HasMany $query): HasMany => $query->published()
                    ->select([
                        'id',
                        'franchise_id',
                        'title',
                        'slug',
                        'poster_path',
                        'backdrop_path',
                        'release_year',
                        'imdb_rating',
                        'rating_tmdb',
                    ])
                    ->orderBy('release_year')
                    ->orderBy('id'),
            ]);

        if ($q !== '') {
            $escaped = addcslashes($q, '%_\\');
            $query->where(function (Builder $builder) use ($escaped): void {
                $builder->where('name', 'like', "%{$escaped}%")
                    ->orWhereHas('movies', function (Builder $movieQuery) use ($escaped): void {
                        $movieQuery->published()->where(function (Builder $titleQuery) use ($escaped): void {
                            $titleQuery->where('title', 'like', "%{$escaped}%")
                                ->orWhere('original_title', 'like', "%{$escaped}%");
                        });
                    });
            });
        }

        match ($sort) {
            'name' => $query->orderBy('name'),
            'recent' => $query->orderByDesc('latest_movie_year')->orderByDesc('movies_count')->orderBy('name'),
            default => $query->orderByDesc('movies_count')->orderBy('name'),
        };

        $collections = $query->paginate(24)->withQueryString();

        $featuredCollection = null;
        if ($q === '' && $collections->currentPage() === 1 && $collections->isNotEmpty()) {
            $items = $collections->getCollection();
            $featuredCollection = $items->first(function (Franchise $item): bool {
                if ((int) $item->movies_count <= 1) {
                    return false;
                }

                return filled($item->backdrop_path)
                    || $item->movies->contains(fn (Movie $movie): bool => filled($movie->backdrop_path));
            }) ?? $items->first();
        }

        return view('collections.index', compact('collections', 'q', 'sort', 'featuredCollection'));
    }

    /**
     * Display a single collection with its published movies in chronological order.
     */
    public function show(Franchise $franchise): View
    {
        $cardWith = ['torrents', 'genres'];
        $userId = auth()->id();
        if ($userId !== null) {
            $cardWith['ratings'] = fn (MorphMany $query): MorphMany => $query->where('user_id', $userId);
        }

        $movies = Movie::published()
            ->where('franchise_id', $franchise->id)
            ->with($cardWith)
            ->withAvg('ratings', 'score')
            ->withCount(['ratings', 'activeDownloadLinks'])
            ->orderBy('release_year')
            ->orderBy('id')
            ->get();

        abort_if($movies->isEmpty(), 404);
        $franchise->setRelation('movies', $movies);

        $ratings = $movies->map(function (Movie $movie): ?float {
            $imdb = (float) $movie->imdb_rating;
            if ($imdb > 0) {
                return $imdb;
            }

            $tmdb = (float) $movie->rating_tmdb;

            return $tmdb > 0 ? $tmdb : null;
        })->filter();

        $qualityPriorities = Cache::remember(
            'catalog.quality_priorities',
            300,
            fn (): array => Quality::orderBy('sort_order')
                ->orderBy('id')
                ->pluck('sort_order', 'name')
                ->map(fn (int $priority): int => $priority)
                ->all()
        );

        $qualities = $movies
            ->flatMap(fn (Movie $movie) => $movie->torrents->pluck('quality'))
            ->filter(fn (mixed $quality): bool => is_string($quality) && trim($quality) !== '')
            ->unique()
            ->sortBy(fn (string $quality): int => $qualityPriorities[$quality] ?? PHP_INT_MAX)
            ->values();

        /** @var array{count: int, first_year: int|null, last_year: int|null, total_duration: int, average_rating: float|null, qualities: Collection<int, string>} $sagaStats */
        $sagaStats = [
            'count' => $movies->count(),
            'first_year' => $movies->pluck('release_year')->filter()->min(),
            'last_year' => $movies->pluck('release_year')->filter()->max(),
            'total_duration' => (int) $movies->sum(fn (Movie $movie): int => (int) ($movie->duration_minutes ?? 0)),
            'average_rating' => $ratings->isNotEmpty() ? round((float) $ratings->avg(), 1) : null,
            'qualities' => $qualities,
        ];

        $relatedCollections = Franchise::query()
            ->whereKeyNot($franchise->id)
            ->whereHas('movies', fn (Builder $query): Builder => $query->published())
            ->withCount(['movies' => fn (Builder $query): Builder => $query->published()])
            ->withMin(['movies as first_movie_year' => fn (Builder $query): Builder => $query->published()], 'release_year')
            ->withMax(['movies as latest_movie_year' => fn (Builder $query): Builder => $query->published()], 'release_year')
            ->with([
                'movies' => fn (HasMany $query): HasMany => $query->published()
                    ->select(['id', 'franchise_id', 'poster_path', 'release_year'])
                    ->orderBy('release_year')
                    ->orderBy('id'),
            ])
            ->orderByDesc('movies_count')
            ->orderBy('name')
            ->limit(4)
            ->get();

        return view('collections.show', compact('franchise', 'movies', 'sagaStats', 'relatedCollections'));
    }
}
