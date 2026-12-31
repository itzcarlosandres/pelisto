<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Genre;
use App\Models\Language;
use App\Models\Movie;
use App\Models\Quality;
use App\Models\Series;
use App\Models\Torrent;
use App\Services\CardTorrentMetadataService;
use App\Services\HotTitleService;
use App\Services\LauncherReleaseService;
use App\Services\SettingsService;
use App\Services\UpcomingReleasesService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

class CatalogController extends Controller
{
    /** @var array<string, string>|null */
    private ?array $qualityColorsCache = null;

    /** @var array{movies: list<int>, series: list<int>}|null */
    private ?array $hotIdsCache = null;

    public function __construct(
        protected CardTorrentMetadataService $cardMetadata,
        protected SettingsService $settings,
        protected HotTitleService $hotTitles,
    ) {}

    public function home(): JsonResponse
    {
        $site = $this->settings->site();
        $logoPath = $site['logo_dark'] ?: $site['logo_light'];
        $languages = Language::query()->get()->keyBy('code');
        $priorities = Quality::query()->pluck('sort_order', 'name')->all();

        $featuredMovies = Movie::published()
            ->with(['genres:id,name,slug', 'torrents'])
            ->where('is_featured', true)
            ->latest('id')
            ->limit(6)
            ->get();

        if ($featuredMovies->isEmpty()) {
            $featuredMovies = Movie::published()
                ->with(['genres:id,name,slug', 'torrents'])
                ->latest('id')
                ->limit(6)
                ->get();
        }

        $recentMovies = Movie::published()
            ->with(['genres:id,name,slug', 'torrents'])
            ->latest('updated_at')
            ->latest('id')
            ->limit(16)
            ->get();

        $recentSeries = Series::published()
            ->with(['genres:id,name,slug', 'torrents'])
            ->latest('updated_at')
            ->latest('id')
            ->limit(16)
            ->get();

        $topDownloads = Movie::published()
            ->with(['genres:id,name,slug', 'torrents'])
            ->orderByDesc('views_count')
            ->limit(12)
            ->get();

        return response()->json([
            'hero' => $featuredMovies->map(fn (Movie $movie): array => $this->serializeMovieCard($movie, $languages, $priorities))->values(),
            'recent_movies' => $recentMovies->map(fn (Movie $movie): array => $this->serializeMovieCard($movie, $languages, $priorities))->values(),
            'recent_series' => $recentSeries->map(fn (Series $series): array => $this->serializeSeriesCard($series, $languages, $priorities))->values(),
            'popular_movies' => $topDownloads->map(fn (Movie $movie): array => $this->serializeMovieCard($movie, $languages, $priorities))->values(),
            'qualities' => Quality::query()->where('is_active', true)->orderBy('sort_order')->pluck('name')->values(),
            'genres' => Genre::query()->orderBy('name')->get(['id', 'name', 'slug'])->values(),
            'languages' => $languages->values()->map(fn (Language $l): array => [
                'code' => $l->code,
                'name' => $l->name,
                'flag' => $l->flag,
            ])->values(),
            'years' => Cache::remember('catalog.nav_years_ints', 300, function (): array {
                $movieYears = Movie::published()->whereNotNull('release_year')->distinct()->pluck('release_year')->all();
                $seriesYears = Series::published()->whereNotNull('first_air_year')->distinct()->pluck('first_air_year')->all();
                $years = array_values(array_unique(array_map('intval', array_merge($movieYears, $seriesYears))));
                rsort($years);

                return array_slice($years, 0, 30);
            }),
            'counts' => [
                'movies' => Movie::published()->count(),
                'series' => Series::published()->count(),
            ],
            'brand' => [
                'name' => $site['name'] ?? 'PelisMaratón',
                'brand_mode' => $site['brand_mode'] ?? 'text',
                'brand_text' => $site['brand_text'] ?? 'PelisMaratón',
                'logo_url' => filled($logoPath) ? asset('storage/'.$logoPath) : null,
                'logo_alt' => $site['logo_alt'] ?? ($site['name'] ?? 'PelisMaratón'),
                'favicon_url' => ! empty($site['favicon']) ? asset('storage/'.$site['favicon']) : null,
            ],
            'maintenance' => [
                'enabled' => (bool) ($site['maintenance_enabled'] ?? false),
                'title' => (string) ($site['maintenance_title'] ?? 'Estamos mejorando la plataforma'),
                'message' => (string) ($site['maintenance_message'] ?? 'Realizamos tareas de mantenimiento para ofrecerte un catálogo más rápido y estable.'),
                'eta' => trim((string) ($site['maintenance_eta'] ?? '')),
            ],
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $type = $request->string('type', 'all')->toString();
        $q = trim($request->string('q', '')->toString());
        $genre = trim($request->string('genre', '')->toString());
        $quality = trim($request->string('quality', '')->toString());
        $language = trim($request->string('language', '')->toString());
        $year = $request->integer('year');
        $limit = max(1, min(48, $request->integer('limit', 36)));
        $page = max(1, $request->integer('page', 1));
        $sort = $request->string('sort', 'latest')->toString();

        $languages = Language::query()->get()->keyBy('code');
        $priorities = Quality::query()->pluck('sort_order', 'name')->all();

        $items = collect();
        $isDocumentary = $type === 'documentales';
        $includeMovies = in_array($type, ['all', 'movies', 'movie', 'documentales'], true);
        $includeSeries = in_array($type, ['all', 'series', 'documentales'], true);

        $movieQuery = null;
        $movieTotal = 0;
        if ($includeMovies) {
            $movieQuery = Movie::published()->with(['genres:id,name,slug', 'torrents']);
            if ($isDocumentary) {
                $movieQuery->whereHas('genres', fn ($sub) => $sub->whereIn('slug', ['documental', 'documentales']));
            }
            if ($q !== '') {
                $movieQuery->where(function ($sub) use ($q): void {
                    $sub->where('title', 'like', "%{$q}%")->orWhere('original_title', 'like', "%{$q}%");
                });
            }
            if ($genre !== '') {
                $movieQuery->whereHas('genres', fn ($sub) => $sub->where('slug', $genre));
            }
            if ($quality !== '') {
                $movieQuery->whereHas('torrents', fn ($sub) => $sub->where('quality', $quality));
            }
            if ($language !== '') {
                $movieQuery->whereHas('torrents', fn ($sub) => $sub->whereJsonContains('audio_languages', $language));
            }
            if ($year > 1900) {
                $movieQuery->where('release_year', $year);
            }
            $movieTotal = (clone $movieQuery)->count();
            $movieQuery = $sort === 'popular' ? $movieQuery->orderByDesc('views_count') : $movieQuery->latest('updated_at')->latest('id');
        }

        $seriesQuery = null;
        $seriesTotal = 0;
        if ($includeSeries) {
            $seriesQuery = Series::published()->with(['genres:id,name,slug', 'torrents']);
            if ($isDocumentary) {
                $seriesQuery->whereHas('genres', fn ($sub) => $sub->whereIn('slug', ['documental', 'documentales']));
            }
            if ($q !== '') {
                $seriesQuery->where(function ($sub) use ($q): void {
                    $sub->where('title', 'like', "%{$q}%")->orWhere('original_title', 'like', "%{$q}%");
                });
            }
            if ($genre !== '') {
                $seriesQuery->whereHas('genres', fn ($sub) => $sub->where('slug', $genre));
            }
            if ($quality !== '') {
                $seriesQuery->whereHas('torrents', fn ($sub) => $sub->where('quality', $quality));
            }
            if ($language !== '') {
                $seriesQuery->whereHas('torrents', fn ($sub) => $sub->whereJsonContains('audio_languages', $language));
            }
            if ($year > 1900) {
                $seriesQuery->where('first_air_year', $year);
            }
            $seriesTotal = (clone $seriesQuery)->count();
            $seriesQuery = $sort === 'popular' ? $seriesQuery->orderByDesc('views_count') : $seriesQuery->latest('updated_at')->latest('id');
        }

        $total = $movieTotal + $seriesTotal;
        $lastPage = max(1, (int) ceil($total / $limit));
        $offset = ($page - 1) * $limit;

        if ($movieQuery !== null && $offset < $movieTotal) {
            $takeMovies = min($limit, $movieTotal - $offset);
            $items = $items->concat(
                $movieQuery->skip($offset)->take($takeMovies)->get()->map(fn (Movie $m): array => $this->serializeMovieCard($m, $languages, $priorities))
            );
        }

        $remaining = $limit - $items->count();
        if ($seriesQuery !== null && $remaining > 0) {
            $seriesOffset = max(0, $offset - $movieTotal);
            $items = $items->concat(
                $seriesQuery->skip($seriesOffset)->take($remaining)->get()->map(fn (Series $s): array => $this->serializeSeriesCard($s, $languages, $priorities))
            );
        }

        return response()->json([
            'items' => $items->values(),
            'meta' => [
                'current_page' => $page,
                'per_page' => $limit,
                'total' => $total,
                'last_page' => $lastPage,
                'has_more' => $page < $lastPage,
            ],
        ]);
    }

    public function latestReleases(Request $request): JsonResponse
    {
        $limit = max(1, min(30, $request->integer('limit', 20)));
        $sinceRaw = trim($request->string('since', '')->toString());
        $since = null;

        if ($sinceRaw !== '') {
            try {
                $since = Carbon::parse($sinceRaw);
            } catch (\Throwable) {
                $since = null;
            }
        }

        $priorities = Quality::query()->pluck('sort_order', 'name')->all();
        $languages = Language::query()->get()->keyBy('code');

        $cacheKey = 'api.v1.releases.latest:'.($since?->timestamp ?? 'all').':'.$limit;

        $items = Cache::remember($cacheKey, 60, function () use ($since, $limit, $languages, $priorities): array {
            $movieQuery = Movie::published()
                ->with(['genres:id,name,slug', 'torrents'])
                ->latest('updated_at')
                ->latest('id');

            $seriesQuery = Series::published()
                ->with(['genres:id,name,slug', 'torrents'])
                ->latest('updated_at')
                ->latest('id');

            if ($since) {
                $movieQuery->where('updated_at', '>', $since);
                $seriesQuery->where('updated_at', '>', $since);
            }

            $movies = $movieQuery->take($limit)->get()->map(function (Movie $movie) use ($languages, $priorities): array {
                return array_merge($this->serializeMovieCard($movie, $languages, $priorities), [
                    'updated_at' => $movie->updated_at?->toIso8601String(),
                    'timestamp' => $movie->updated_at?->timestamp ?? 0,
                ]);
            });

            $series = $seriesQuery->take($limit)->get()->map(function (Series $item) use ($languages, $priorities): array {
                return array_merge($this->serializeSeriesCard($item, $languages, $priorities), [
                    'updated_at' => $item->updated_at?->toIso8601String(),
                    'timestamp' => $item->updated_at?->timestamp ?? 0,
                ]);
            });

            return $movies->concat($series)
                ->sortByDesc('timestamp')
                ->take($limit)
                ->map(function (array $row): array {
                    unset($row['timestamp']);

                    return $row;
                })
                ->values()
                ->all();
        });

        return response()->json([
            'items' => $items,
            'server_time' => now()->toIso8601String(),
        ]);
    }

    public function upcoming(Request $request, UpcomingReleasesService $upcoming): JsonResponse
    {
        $limit = max(1, min(48, $request->integer('limit', 24)));

        return response()->json([
            'items' => $upcoming->list($limit)->values()->all(),
        ]);
    }

    public function launcherVersion(LauncherReleaseService $releases): JsonResponse
    {
        $release = $releases->latest();

        return response()->json([
            'version' => $release['version'],
            'download_url' => $release['download_url'],
            'notes' => $release['notes'],
        ]);
    }

    public function movie(string $slug): JsonResponse
    {
        $movie = Movie::published()
            ->with(['genres:id,name,slug', 'actors', 'directors', 'torrents', 'activeVideos'])
            ->where('slug', $slug)
            ->firstOrFail();

        $languages = Language::query()->get()->keyBy('code');
        $priorities = Quality::query()->pluck('sort_order', 'name')->all();

        return response()->json([
            'media' => [
                ...$this->serializeMovieCard($movie, $languages, $priorities),
                'synopsis' => $movie->synopsis,
                'editorial_content' => $movie->editorial_content,
                'trailer_youtube_id' => $movie->trailer_youtube_id,
                'imdb_rating' => $movie->imdb_rating,
                'rating_tmdb' => $movie->rating_tmdb,
                'cast' => $movie->actors->take(10)->map(fn ($p): array => [
                    'name' => $p->name,
                    'character' => $p->pivot?->character_name,
                    'photo_url' => $p->photo_url,
                ])->values(),
                'torrents' => $movie->torrents->map(fn (Torrent $t): array => $this->serializeTorrent($t))->values(),
                'videos' => $movie->activeVideos->map(fn ($v): array => [
                    'id' => $v->id,
                    'server_name' => $v->server_name,
                    'title' => $v->title,
                    'language' => $v->language,
                    'quality' => $v->quality,
                    'embed_url' => $v->embed_url,
                ])->values(),
            ],
        ]);
    }

    public function series(string $slug): JsonResponse
    {
        $series = Series::published()
            ->with(['genres:id,name,slug', 'actors', 'torrents', 'seasons.episodes.torrents', 'seasons.torrents'])
            ->where('slug', $slug)
            ->firstOrFail();

        $languages = Language::query()->get()->keyBy('code');
        $priorities = Quality::query()->pluck('sort_order', 'name')->all();

        return response()->json([
            'media' => [
                ...$this->serializeSeriesCard($series, $languages, $priorities),
                'synopsis' => $series->synopsis,
                'editorial_content' => $series->editorial_content,
                'trailer_youtube_id' => $series->trailer_youtube_id,
                'imdb_rating' => $series->imdb_rating,
                'rating_tmdb' => $series->rating_tmdb,
                'number_of_seasons' => $series->number_of_seasons,
                'number_of_episodes' => $series->number_of_episodes,
                'seasons' => $series->seasons->map(fn ($season): array => [
                    'id' => $season->id,
                    'season_number' => $season->season_number,
                    'name' => $season->name ?: 'Temporada '.$season->season_number,
                    'poster_url' => $season->poster_url,
                    'torrents' => $season->torrents->whereNull('episode_id')->map(fn (Torrent $t): array => $this->serializeTorrent($t))->values(),
                    'episodes' => $season->episodes->map(fn ($ep): array => [
                        'id' => $ep->id,
                        'episode_number' => $ep->episode_number,
                        'title' => $ep->title ?: 'Capítulo '.$ep->episode_number,
                        'overview' => $ep->overview,
                        'still_url' => $ep->still_url,
                        'torrents' => $ep->torrents->map(fn (Torrent $t): array => $this->serializeTorrent($t))->values(),
                    ])->values(),
                ])->values(),
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeMovieCard(Movie $movie, $languages, array $priorities): array
    {
        $meta = $this->cardMetadata->for($movie, $languages, $priorities);

        return [
            'id' => $movie->id,
            'type' => 'movie',
            'slug' => $movie->slug,
            'title' => $movie->title,
            'original_title' => $movie->original_title,
            'year' => $movie->release_year,
            'duration_minutes' => $movie->duration_minutes,
            'synopsis_short' => str($movie->synopsis ?? '')->limit(160)->toString(),
            'poster_url' => $movie->poster_url,
            'backdrop_url' => $movie->backdrop_url,
            'rating' => $movie->imdb_rating ?: $movie->rating_tmdb,
            'genres' => $movie->genres->map(fn ($g): array => ['name' => $g->name, 'slug' => $g->slug])->values(),
            'quality' => $meta['quality'] ?? null,
            'quality_color' => $this->qualityColor($meta['quality'] ?? null),
            'size' => $meta['size'] ?? null,
            'is_hot' => in_array($movie->id, $this->hotIds()['movies'], true),
            'languages' => isset($meta['languages'])
                ? $meta['languages']->map(fn ($l): array => ['code' => $l->code, 'name' => $l->name, 'flag' => $l->flag])->values()
                : [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeSeriesCard(Series $series, $languages, array $priorities): array
    {
        $meta = $this->cardMetadata->for($series, $languages, $priorities);

        return [
            'id' => $series->id,
            'type' => 'series',
            'slug' => $series->slug,
            'title' => $series->title,
            'original_title' => $series->original_title,
            'year' => $series->first_air_year,
            'duration_minutes' => null,
            'synopsis_short' => str($series->synopsis ?? '')->limit(160)->toString(),
            'poster_url' => $series->poster_url,
            'backdrop_url' => $series->backdrop_url,
            'rating' => $series->imdb_rating ?: $series->rating_tmdb,
            'genres' => $series->genres->map(fn ($g): array => ['name' => $g->name, 'slug' => $g->slug])->values(),
            'quality' => $meta['quality'] ?? null,
            'quality_color' => $this->qualityColor($meta['quality'] ?? null),
            'size' => $meta['size'] ?? null,
            'is_hot' => in_array($series->id, $this->hotIds()['series'], true),
            'languages' => isset($meta['languages'])
                ? $meta['languages']->map(fn ($l): array => ['code' => $l->code, 'name' => $l->name, 'flag' => $l->flag])->values()
                : [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeTorrent(Torrent $torrent): array
    {
        return [
            'id' => $torrent->id,
            'quality' => $torrent->quality,
            'quality_color' => $this->qualityColor($torrent->quality),
            'codec' => $torrent->codec,
            'file_size' => $torrent->file_size,
            'audio_languages' => $torrent->audio_languages ?? [],
            'subtitles' => $torrent->subtitles ?? [],
            'seeders_count' => $torrent->seeders_count,
            'is_verified' => (bool) $torrent->is_verified,
            'has_magnet' => filled($torrent->safe_magnet_link),
            'has_file' => filled($torrent->torrent_file_path),
        ];
    }

    private function qualityColor(?string $quality): ?string
    {
        if (! $quality) {
            return null;
        }

        $this->qualityColorsCache ??= Cache::remember(
            'catalog.quality_colors',
            300,
            fn (): array => Quality::pluck('badge_color', 'name')->filter()->all()
        );

        return $this->qualityColorsCache[$quality] ?? null;
    }

    /**
     * @return array{movies: list<int>, series: list<int>}
     */
    private function hotIds(): array
    {
        return $this->hotIdsCache ??= $this->hotTitles->activeIds();
    }
}
