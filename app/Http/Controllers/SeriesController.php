<?php

namespace App\Http\Controllers;

use App\Models\Episode;
use App\Models\Genre;
use App\Models\Quality;
use App\Models\Season;
use App\Models\Series;
use App\Models\Torrent;
use App\Services\DownloadQuotaService;
use App\Services\HotTitleService;
use App\Services\RecommendationService;
use App\Services\SettingsService;
use App\Services\ViewCounter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SeriesController extends Controller
{
    public function index(Request $request)
    {
        return $this->renderCatalog($request, false);
    }

    public function documentales(Request $request)
    {
        return $this->renderCatalog($request, true);
    }

    protected function renderCatalog(Request $request, bool $onlyDocumentales)
    {
        $userId = auth()->id();
        $with = ['genres', 'seasons', 'torrents'];
        if ($userId) {
            $with['ratings'] = fn ($q) => $q->where('user_id', $userId);
        }
        $query = Series::published()->with($with)->withAvg('ratings', 'score')->withCount('ratings');

        if ($request->filled('q')) {
            $term = addcslashes(trim($request->string('q')->limit(100, '')->toString()), '%_\\');
            $query->where(function ($builder) use ($term) {
                $builder->where('title', 'like', '%'.$term.'%')
                    ->orWhere('original_title', 'like', '%'.$term.'%');
            });
        }

        if ($onlyDocumentales) {
            $query->whereHas('genres', fn ($q) => $q->where('slug', 'documental'));
        } elseif ($request->filled('genre')) {
            $query->whereHas('genres', fn ($q) => $q->where('slug', $request->genre));
        } else {
            $query->whereDoesntHave('genres', fn ($q) => $q->where('slug', 'documental'));
        }
        if ($request->filled('year')) {
            $query->where('first_air_year', $request->year);
        }
        if ($request->filled('quality')) {
            $query->whereHas('torrents', fn ($q) => $q->where('quality', $request->quality));
        }
        if ($request->filled('language')) {
            $query->whereHas('torrents', fn ($q) => $q->whereJsonContains('audio_languages', $request->language));
        }

        $site = app(SettingsService::class)->site();
        $sort = $request->get('sort', $site['series_sort']);
        match ($sort) {
            'modified' => $query->latest('updated_at'),
            'rating' => $query->orderByDesc('rating_tmdb'),
            'imdb' => $query->orderByDesc('imdb_rating'),
            'tmdb' => $query->orderByDesc('rating_tmdb'),
            'views_today', 'views_historic', 'downloads' => $query->orderByDesc('views_count'),
            'title' => $query->orderBy('title'),
            default => $query->latest('updated_at'),
        };

        $seriesList = $query->orderByDesc('id')->paginate((int) $site['series_per_page'])->withQueryString();
        $genres = Genre::orderBy('name')->get();
        $qualities = Quality::where('is_active', true)->orderBy('sort_order')->get();

        $dbYears = Series::published()
            ->whereNotNull('first_air_year')
            ->distinct()
            ->orderByDesc('first_air_year')
            ->pluck('first_air_year')
            ->toArray();

        $defaultYears = [2026, 2025, 2024, 2023, 2022, 2021, 2020, 2019, 2018, 2017, 2016, 2015, 2010, 2000];
        $years = array_values(array_unique(array_merge($dbYears, $defaultYears)));
        rsort($years);

        return view('series.index', compact('seriesList', 'genres', 'qualities', 'years', 'sort'));
    }

    public function show(Series $series, RecommendationService $recommendations, ViewCounter $views)
    {
        abort_unless($series->status === 'published' || $series->status === 'returning' || $series->status === 'ended', 404);

        $views->increment($series);
        if (auth()->check()) {
            $recommendations->recordVisit(auth()->user(), $series);
        }
        $series->load([
            'genres',
            'actors',
            'creators',
            'torrents.qualityModel',
            'seasons' => fn ($q) => $q->orderBy('season_number'),
            'seasons.torrents.qualityModel',
            'seasons.episodes' => fn ($q) => $q->orderBy('episode_number'),
            'seasons.episodes.torrents.qualityModel',
        ])->loadCount('ratings')->loadAvg('ratings', 'score');
        $userRating = auth()->check()
            ? $series->ratings()->where('user_id', auth()->id())->value('score')
            : null;

        $cardWith = ['torrents'];
        if ($userId = auth()->id()) {
            $cardWith['ratings'] = fn ($q) => $q->where('user_id', $userId);
        }

        $related = Series::published()
            ->whereHas('genres', fn ($q) => $q->whereIn('genres.id', $series->genres->pluck('id')))
            ->where('id', '!=', $series->id)
            ->with($cardWith)
            ->withAvg('ratings', 'score')
            ->withCount('ratings')
            ->take((int) app(SettingsService::class)->site()['series_related'])
            ->get();

        return view('series.show', compact('series', 'related', 'userRating'));
    }

    public function season(Series $series, Season $season): View
    {
        $this->ensurePublicSeries($series);
        abort_unless($season->series_id === $series->id, 404);

        $series->load('genres');
        $season->load([
            'torrents.qualityModel',
            'episodes' => fn ($query) => $query->orderBy('episode_number'),
            'episodes.torrents.qualityModel',
        ]);
        $season->setRelation('series', $series);

        return view('series.season', compact('series', 'season'));
    }

    public function episode(Series $series, Season $season, Episode $episode): View
    {
        $this->ensurePublicSeries($series);
        abort_unless($season->series_id === $series->id && $episode->series_id === $series->id && $episode->season_id === $season->id, 404);

        $series->load('genres');
        $season->load('torrents.qualityModel');
        $episode->load('torrents.qualityModel');
        $season->setRelation('series', $series);
        $episode->setRelation('series', $series);
        $episode->setRelation('season', $season);

        return view('series.episode', compact('series', 'season', 'episode'));
    }

    private function ensurePublicSeries(Series $series): void
    {
        abort_unless(in_array($series->status, ['published', 'returning', 'ended'], true), 404);
    }

    public function downloadTorrent(Request $request, Torrent $torrent, DownloadQuotaService $quotaService)
    {
        abort_unless($torrent->isPubliclyAvailable(), 404);

        if (! empty($torrent->torrent_file_path) && (Storage::disk('public')->exists($torrent->torrent_file_path) || Storage::disk('local')->exists($torrent->torrent_file_path))) {
            return app(DownloadController::class)->file($request, $torrent, $quotaService);
        }

        if ($torrent->safe_magnet_link) {
            $quota = $quotaService->status($request, $request->user());
            if (! $quota['allowed']) {
                $target = $quota['requires_login']
                    ? route('login', ['return' => url()->previous()])
                    : route('membership.index');

                return redirect()->to($target)->with('error', $quotaService->blockedMessage($quota));
            }

            $torrent->increment('downloads_count');
            app(HotTitleService::class)->evaluateTorrent($torrent);
            $quotaService->consume($request, $request->user());

            return redirect()->away($torrent->safe_magnet_link);
        }

        abort(404, 'Archivo torrent no disponible.');
    }
}
