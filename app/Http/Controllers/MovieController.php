<?php

namespace App\Http\Controllers;

use App\Models\Genre;
use App\Models\Movie;
use App\Models\Quality;
use App\Services\RecommendationService;
use App\Services\SettingsService;
use App\Services\ViewCounter;
use Illuminate\Http\Request;

class MovieController extends Controller
{
    public function index(Request $request)
    {
        $userId = auth()->id();
        $with = ['genres', 'torrents'];
        if ($userId) {
            $with['ratings'] = fn ($q) => $q->where('user_id', $userId);
        }
        $query = Movie::published()->with($with)->withAvg('ratings', 'score')->withCount('ratings');

        if ($request->filled('q')) {
            $term = addcslashes(trim($request->string('q')->limit(100, '')->toString()), '%_\\');
            $query->where(function ($builder) use ($term) {
                $builder->where('title', 'like', '%'.$term.'%')
                    ->orWhere('original_title', 'like', '%'.$term.'%');
            });
        }

        if ($request->filled('genre')) {
            $query->whereHas('genres', fn ($q) => $q->where('slug', $request->genre));
        }
        if ($request->filled('year')) {
            $query->where('release_year', $request->year);
        }
        if ($request->filled('quality')) {
            $query->whereHas('torrents', fn ($q) => $q->where('quality', $request->quality));
        }
        if ($request->filled('language')) {
            $query->whereHas('torrents', fn ($q) => $q->whereJsonContains('audio_languages', $request->language));
        }

        $site = app(SettingsService::class)->site();
        $sort = $request->get('sort', $site['movies_sort']);
        match ($sort) {
            'modified' => $query->latest('updated_at'),
            'rating' => $query->orderByDesc('rating_tmdb'),
            'imdb' => $query->orderByDesc('imdb_rating'),
            'tmdb' => $query->orderByDesc('rating_tmdb'),
            'views_today', 'views_historic', 'downloads' => $query->orderByDesc('views_count'),
            'title' => $query->orderBy('title'),
            default => $query->latest('created_at'),
        };

        $movies = $query->orderByDesc('id')->paginate((int) $site['movies_per_page'])->withQueryString();
        $genres = Genre::orderBy('name')->get();
        $qualities = Quality::where('is_active', true)->orderBy('sort_order')->get();

        $dbYears = Movie::published()
            ->whereNotNull('release_year')
            ->distinct()
            ->orderByDesc('release_year')
            ->pluck('release_year')
            ->toArray();

        $defaultYears = [2026, 2025, 2024, 2023, 2022, 2021, 2020, 2019, 2018, 2017, 2016, 2015, 2010, 2000];
        $years = array_values(array_unique(array_merge($dbYears, $defaultYears)));
        rsort($years);

        return view('movies.index', compact('movies', 'genres', 'qualities', 'years', 'sort'));
    }

    public function show(Movie $movie, RecommendationService $recommendations, ViewCounter $views)
    {
        abort_unless($movie->status === 'published', 404);

        $views->increment($movie);
        if (auth()->check()) {
            $recommendations->recordVisit(auth()->user(), $movie);
        }
        $movie->load([
            'genres',
            'actors',
            'directors',
            'torrents.qualityModel',
            'activeVideos',
            'activeDownloadLinks',
            'franchise.movies' => fn ($q) => $q->where('status', 'published')->orderBy('release_year'),
        ])->loadCount('ratings')->loadAvg('ratings', 'score');
        $userRating = auth()->check()
            ? $movie->ratings()->where('user_id', auth()->id())->value('score')
            : null;

        $relatedLimit = (int) app(SettingsService::class)->site()['movies_related'];
        $cardWith = ['torrents'];
        if ($userId = auth()->id()) {
            $cardWith['ratings'] = fn ($q) => $q->where('user_id', $userId);
        }
        $relatedQuery = fn () => Movie::published()
            ->with($cardWith)
            ->withAvg('ratings', 'score')
            ->withCount('ratings');

        $related = $relatedQuery()
            ->whereHas('genres', fn ($q) => $q->whereIn('genres.id', $movie->genres->pluck('id')))
            ->where('id', '!=', $movie->id)
            ->take($relatedLimit)
            ->get();

        if ($related->count() < $relatedLimit) {
            $fallback = $relatedQuery()
                ->where('id', '!=', $movie->id)
                ->whereNotIn('id', $related->pluck('id'))
                ->take($relatedLimit - $related->count())
                ->get();
            $related = $related->concat($fallback);
        }

        return view('movies.show', compact('movie', 'related', 'userRating'));
    }
}
