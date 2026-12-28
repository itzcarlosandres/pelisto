<?php

namespace App\Http\Controllers;

use App\Models\Language;
use App\Models\Movie;
use App\Models\Quality;
use App\Models\Series;
use App\Services\HomeLayoutService;
use App\Services\RecommendationService;
use App\Services\SettingsService;
use App\Services\UpcomingReleasesService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function entry(HomeLayoutService $layout, RecommendationService $recommendations, SettingsService $settings, Request $request): View
    {
        if ((bool) ($settings->site()['welcome_enabled'] ?? false)) {
            return $this->welcome($settings);
        }

        return $this->index($layout, $recommendations, $request);
    }

    public function welcome(SettingsService $settings): View
    {
        $site = $settings->site();
        $limit = max(6, min(24, (int) ($site['welcome_latest_count'] ?? 12)));

        $movies = Movie::published()
            ->latest('updated_at')
            ->latest('id')
            ->take($limit)
            ->get(['id', 'title', 'slug', 'poster_path', 'release_year', 'updated_at'])
            ->map(fn (Movie $movie): array => [
                'id' => 'movie-'.$movie->id,
                'title' => $movie->title,
                'year' => $movie->release_year,
                'type' => 'Película',
                'poster' => $movie->poster_path ? $movie->poster_url : null,
                'url' => route('movie.show', $movie->slug),
                'created_at' => $movie->updated_at?->timestamp ?? 0,
            ]);

        $series = Series::published()
            ->latest('updated_at')
            ->latest('id')
            ->take($limit)
            ->get(['id', 'title', 'slug', 'poster_path', 'first_air_year', 'updated_at'])
            ->map(fn (Series $item): array => [
                'id' => 'series-'.$item->id,
                'title' => $item->title,
                'year' => $item->first_air_year,
                'type' => 'Serie',
                'poster' => $item->poster_path ? $item->poster_url : null,
                'url' => route('series.show', $item->slug),
                'created_at' => $item->updated_at?->timestamp ?? 0,
            ]);

        $latestItems = $movies->concat($series)
            ->sortByDesc('created_at')
            ->take($limit)
            ->values();

        $welcomeLanguages = Language::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();
        $welcomeQualities = Quality::where('is_active', true)->orderBy('sort_order')->take(4)->get();

        return view('welcome', compact('latestItems', 'welcomeLanguages', 'welcomeQualities'));
    }

    public function launcher(): View
    {
        $version = (string) env('LAUNCHER_LATEST_VERSION', '0.1.0');
        $defaultDownloadUrl = "https://github.com/itzcarlosandres/pelismaratonlauncher/releases/latest/download/PelisMaraton_{$version}_x64-setup.exe";

        return view('launcher.index', [
            'version' => $version,
            'downloadUrl' => (string) env('LAUNCHER_DOWNLOAD_URL', $defaultDownloadUrl),
            'repoUrl' => 'https://github.com/itzcarlosandres/pelismaratonlauncher/releases',
            'moviesCount' => Movie::published()->count(),
            'seriesCount' => Series::published()->count(),
        ]);
    }

    public function index(HomeLayoutService $layout, RecommendationService $recommendations, Request $request): View
    {
        $qualities = Quality::where('is_active', true)->orderBy('sort_order')->get();
        $heroSlides = $layout->slides();
        $homeSections = $layout->sections();
        $recommendationSection = $recommendations->for($request->user());
        $discoveryTitles = $heroSlides
            ->concat($recommendationSection['items'])
            ->concat($homeSections->whereIn('media_type', ['movie', 'series'])->pluck('content')->flatten(1))
            ->filter(fn (mixed $item): bool => ($item instanceof Movie || $item instanceof Series) && filled($item->poster_path))
            ->unique(fn (Movie|Series $item): string => ($item instanceof Series ? 'series' : 'movie').':'.$item->id)
            ->take(18)
            ->map(fn (Movie|Series $item): array => [
                'title' => $item->title,
                'type' => $item instanceof Series ? 'Serie' : 'Película',
                'url' => route($item instanceof Series ? 'series.show' : 'movie.show', $item->slug),
                'poster' => $item->poster_url,
            ])
            ->values();

        return view('home', compact('heroSlides', 'homeSections', 'qualities', 'recommendationSection', 'discoveryTitles'));
    }

    public function upcoming(UpcomingReleasesService $upcoming): View
    {
        $items = $upcoming->list(42);

        return view('upcoming.index', compact('items'));
    }

    public function search(Request $request)
    {
        $q = trim($request->string('q')->limit(100, '')->toString());
        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }
        $escaped = addcslashes($q, '%_\\');

        $movies = Movie::published()
            ->where(function ($query) use ($escaped) {
                $query->where('title', 'like', '%'.$escaped.'%')
                    ->orWhere('original_title', 'like', '%'.$escaped.'%');
            })
            ->with(['torrents', 'genres'])
            ->take(6)
            ->get()
            ->map(function ($m) {
                return [
                    'title' => $m->title,
                    'year' => $m->release_year,
                    'poster' => $m->poster_url,
                    'url' => route('movie.show', $m->slug),
                    'type' => 'movie',
                    'type_label' => 'Película',
                    'qualities' => $m->torrents->pluck('quality')->unique()->values(),
                    'genres' => $m->genres->pluck('name')->take(2)->values(),
                    'rating' => $m->imdb_rating ?: ($m->rating_tmdb ? number_format((float) $m->rating_tmdb, 1) : null),
                ];
            });

        $series = Series::published()
            ->where(function ($query) use ($escaped) {
                $query->where('title', 'like', '%'.$escaped.'%')
                    ->orWhere('original_title', 'like', '%'.$escaped.'%');
            })
            ->with(['genres', 'seasons'])
            ->take(6)
            ->get()
            ->map(function ($s) {
                return [
                    'title' => $s->title,
                    'year' => $s->first_air_year,
                    'poster' => $s->poster_url,
                    'url' => route('series.show', $s->slug),
                    'type' => 'series',
                    'type_label' => 'Serie',
                    'qualities' => collect([$s->number_of_seasons ? "{$s->number_of_seasons} Temp." : 'Serie']),
                    'genres' => $s->genres->pluck('name')->take(2)->values(),
                    'rating' => $s->imdb_rating ?: ($s->rating_tmdb ? number_format((float) $s->rating_tmdb, 1) : null),
                ];
            });

        return response()->json($movies->concat($series)->values());
    }
}
