<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Movie;
use App\Models\NetworkSite;
use App\Models\Series;
use App\Models\Torrent;
use App\Services\SettingsService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class NetworkSyncController extends Controller
{
    public function ping(Request $request, SettingsService $settings): JsonResponse
    {
        $site = $this->authenticateSite($request);
        $siteConfig = $settings->site();

        return response()->json([
            'ok' => true,
            'hub_name' => (string) ($siteConfig['name'] ?? config('app.name', 'PelisMaratón')),
            'hub_url' => url('/'),
            'satellite' => [
                'id' => $site->id,
                'name' => $site->name,
                'filter_type' => $site->filter_type,
                'filter_language' => $site->filter_language,
                'is_active' => $site->is_active,
            ],
            'counts' => [
                'movies' => Movie::published()->count(),
                'series' => Series::published()->count(),
            ],
            'server_time' => now()->toIso8601String(),
        ]);
    }

    public function feed(Request $request): JsonResponse
    {
        $site = $this->authenticateSite($request);

        $page = max(1, $request->integer('page', 1));
        $limit = max(1, min(50, $request->integer('limit', 20)));
        $sinceRaw = trim($request->string('since', '')->toString());
        $since = null;

        if ($sinceRaw !== '') {
            try {
                $since = Carbon::parse($sinceRaw);
            } catch (\Throwable) {
                $since = null;
            }
        }

        $includeMovies = in_array($site->filter_type, ['all', 'movies'], true);
        $includeSeries = in_array($site->filter_type, ['all', 'series'], true);
        $langFilter = trim((string) ($site->filter_language ?? ''));

        $moviesPayload = [];
        $hasMoreMovies = false;
        if ($includeMovies) {
            $movieQuery = Movie::published()
                ->with(['genres:id,name,slug', 'torrents', 'activeDownloadLinks', 'activeVideos'])
                ->orderBy('updated_at')
                ->orderBy('id');

            if ($since !== null) {
                $movieQuery->where('updated_at', '>=', $since);
            }

            if ($langFilter !== '') {
                $movieQuery->whereHas('torrents', fn ($q) => $q->whereJsonContains('audio_languages', $langFilter));
            }

            $movies = $movieQuery->forPage($page, $limit + 1)->get();
            $hasMoreMovies = $movies->count() > $limit;
            $moviesPayload = $movies->take($limit)
                ->map(fn (Movie $movie): array => $this->serializeMovie($movie, $langFilter))
                ->values()
                ->all();
        }

        $seriesPayload = [];
        $hasMoreSeries = false;
        if ($includeSeries) {
            $seriesQuery = Series::published()
                ->with([
                    'genres:id,name,slug',
                    'seasons.torrents',
                    'seasons.episodes.torrents',
                    'seasons.episodes.activeDownloadLinks',
                    'seasons.episodes.activeVideos',
                    'activeDownloadLinks',
                    'activeVideos',
                ])
                ->orderBy('updated_at')
                ->orderBy('id');

            if ($since !== null) {
                $seriesQuery->where('updated_at', '>=', $since);
            }

            if ($langFilter !== '') {
                $seriesQuery->whereHas('torrents', fn ($q) => $q->whereJsonContains('audio_languages', $langFilter));
            }

            $seriesList = $seriesQuery->forPage($page, $limit + 1)->get();
            $hasMoreSeries = $seriesList->count() > $limit;
            $seriesPayload = $seriesList->take($limit)
                ->map(fn (Series $series): array => $this->serializeSeries($series, $langFilter))
                ->values()
                ->all();
        }

        $count = count($moviesPayload) + count($seriesPayload);
        $site->markSynced($count);

        return response()->json([
            'ok' => true,
            'page' => $page,
            'has_more' => $hasMoreMovies || $hasMoreSeries,
            'server_time' => now()->toIso8601String(),
            'movies' => $moviesPayload,
            'series' => $seriesPayload,
        ]);
    }

    public function torrentFile(Request $request, Torrent $torrent): StreamedResponse
    {
        $this->authenticateSite($request);

        $path = $torrent->torrent_file_path;
        abort_unless(
            is_string($path) && str_starts_with($path, 'torrents/') && ! str_contains($path, '..') && ! str_contains($path, '\\'),
            404
        );

        $disk = Storage::disk('public')->exists($path)
            ? 'public'
            : (Storage::disk('local')->exists($path) ? 'local' : null);

        abort_unless($disk !== null, 404);

        return Storage::disk($disk)->download($path, basename($path), [
            'Content-Type' => 'application/x-bittorrent',
        ]);
    }

    public function webhook(Request $request, SettingsService $settings): JsonResponse
    {
        $enabled = filter_var($settings->get('satellite_enabled', '0'), FILTER_VALIDATE_BOOLEAN);
        if (! $enabled) {
            return response()->json(['ok' => false, 'message' => 'Modo satélite desactivado.'], 404);
        }

        $configuredHub = rtrim(trim((string) $settings->get('satellite_hub_url', '')), '/');
        $incomingHub = rtrim(trim((string) $request->input('hub', '')), '/');

        if ($configuredHub === '' || $incomingHub === '' || ! hash_equals($configuredHub, $incomingHub)) {
            return response()->json(['ok' => false, 'message' => 'Origen no autorizado.'], 401);
        }

        Artisan::queue('network:sync');

        return response()->json([
            'ok' => true,
            'queued' => true,
            'message' => 'Sincronización encolada.',
        ]);
    }

    private function authenticateSite(Request $request): NetworkSite
    {
        $token = trim((string) $request->bearerToken());
        $site = NetworkSite::findByPlainToken($token);

        if (! $site) {
            abort(401, 'Token de red inválido o no autorizado.');
        }

        if (! $site->is_active) {
            abort(403, 'Este satélite está pausado en la Web Madre.');
        }

        return $site;
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeMovie(Movie $movie, string $langFilter): array
    {
        $torrents = $movie->torrents;
        if ($langFilter !== '') {
            $filtered = $torrents->filter(fn (Torrent $t): bool => in_array($langFilter, array_map('strtolower', (array) $t->audio_languages), true));
            if ($filtered->isNotEmpty()) {
                $torrents = $filtered;
            }
        }

        return [
            'title' => $movie->title,
            'original_title' => $movie->original_title,
            'slug' => $movie->slug,
            'synopsis' => $movie->synopsis,
            'editorial_content' => $movie->editorial_content,
            'release_year' => $movie->release_year,
            'duration_minutes' => $movie->duration_minutes,
            'tmdb_id' => $movie->tmdb_id,
            'imdb_id' => $movie->imdb_id,
            'trailer_youtube_id' => $movie->trailer_youtube_id,
            'rating_tmdb' => $movie->rating_tmdb,
            'imdb_rating' => $movie->imdb_rating,
            'is_featured' => $movie->is_featured,
            'status' => $movie->status,
            'poster_path' => $movie->poster_path,
            'backdrop_path' => $movie->backdrop_path,
            'poster_url' => $movie->poster_url,
            'backdrop_url' => $movie->backdrop_url,
            'updated_at' => $movie->updated_at?->toIso8601String(),
            'genres' => $movie->genres->map(fn ($g): array => ['name' => $g->name, 'slug' => $g->slug])->values()->all(),
            'torrents' => $torrents->map(fn (Torrent $t): array => $this->serializeTorrent($t))->values()->all(),
            'download_links' => $movie->activeDownloadLinks->map(fn ($l): array => [
                'server' => $l->server,
                'url' => $l->url,
                'quality' => $l->quality,
                'file_size' => $l->file_size,
                'parts_count' => $l->parts_count,
                'password' => $l->password,
                'audio_languages' => $l->audio_languages,
                'is_active' => $l->is_active,
                'sort_order' => $l->sort_order,
            ])->values()->all(),
            'videos' => $movie->activeVideos->map(fn ($v): array => [
                'server_name' => $v->server_name,
                'title' => $v->title,
                'language' => $v->language,
                'quality' => $v->quality,
                'embed_url' => $v->embed_url,
                'is_active' => $v->is_active,
                'sort_order' => $v->sort_order,
            ])->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeSeries(Series $series, string $langFilter): array
    {
        return [
            'title' => $series->title,
            'original_title' => $series->original_title,
            'slug' => $series->slug,
            'synopsis' => $series->synopsis,
            'editorial_content' => $series->editorial_content,
            'first_air_year' => $series->first_air_year,
            'end_year' => $series->end_year,
            'status' => $series->status,
            'tmdb_id' => $series->tmdb_id,
            'imdb_id' => $series->imdb_id,
            'trailer_youtube_id' => $series->trailer_youtube_id,
            'rating_tmdb' => $series->rating_tmdb,
            'imdb_rating' => $series->imdb_rating,
            'number_of_seasons' => $series->number_of_seasons,
            'number_of_episodes' => $series->number_of_episodes,
            'is_featured' => $series->is_featured,
            'poster_path' => $series->poster_path,
            'backdrop_path' => $series->backdrop_path,
            'poster_url' => $series->poster_url,
            'backdrop_url' => $series->backdrop_url,
            'updated_at' => $series->updated_at?->toIso8601String(),
            'genres' => $series->genres->map(fn ($g): array => ['name' => $g->name, 'slug' => $g->slug])->values()->all(),
            'seasons' => $series->seasons->map(fn ($season): array => [
                'season_number' => $season->season_number,
                'name' => $season->name,
                'overview' => $season->overview,
                'poster_path' => $season->poster_path,
                'poster_url' => $season->poster_url,
                'air_date' => $season->air_date?->toDateString(),
                'torrents' => $season->torrents
                    ->whereNull('episode_id')
                    ->filter(fn (Torrent $t): bool => $langFilter === '' || in_array($langFilter, array_map('strtolower', (array) $t->audio_languages), true))
                    ->map(fn (Torrent $t): array => $this->serializeTorrent($t))
                    ->values()
                    ->all(),
                'episodes' => $season->episodes->map(fn ($ep): array => [
                    'episode_number' => $ep->episode_number,
                    'name' => $ep->name,
                    'overview' => $ep->overview,
                    'still_path' => $ep->still_path,
                    'still_url' => $ep->still_url,
                    'air_date' => $ep->air_date?->toDateString(),
                    'duration_minutes' => $ep->duration_minutes,
                    'torrents' => $ep->torrents
                        ->filter(fn (Torrent $t): bool => $langFilter === '' || in_array($langFilter, array_map('strtolower', (array) $t->audio_languages), true))
                        ->map(fn (Torrent $t): array => $this->serializeTorrent($t))
                        ->values()
                        ->all(),
                    'download_links' => $ep->activeDownloadLinks->map(fn ($l): array => [
                        'server' => $l->server,
                        'url' => $l->url,
                        'quality' => $l->quality,
                        'file_size' => $l->file_size,
                        'parts_count' => $l->parts_count,
                        'password' => $l->password,
                        'audio_languages' => $l->audio_languages,
                        'is_active' => $l->is_active,
                        'sort_order' => $l->sort_order,
                    ])->values()->all(),
                    'videos' => $ep->activeVideos->map(fn ($v): array => [
                        'server_name' => $v->server_name,
                        'title' => $v->title,
                        'language' => $v->language,
                        'quality' => $v->quality,
                        'embed_url' => $v->embed_url,
                        'is_active' => $v->is_active,
                        'sort_order' => $v->sort_order,
                    ])->values()->all(),
                ])->values()->all(),
            ])->values()->all(),
            'download_links' => $series->activeDownloadLinks->map(fn ($l): array => [
                'server' => $l->server,
                'url' => $l->url,
                'quality' => $l->quality,
                'file_size' => $l->file_size,
                'parts_count' => $l->parts_count,
                'password' => $l->password,
                'audio_languages' => $l->audio_languages,
                'is_active' => $l->is_active,
                'sort_order' => $l->sort_order,
            ])->values()->all(),
            'videos' => $series->activeVideos->map(fn ($v): array => [
                'server_name' => $v->server_name,
                'title' => $v->title,
                'language' => $v->language,
                'quality' => $v->quality,
                'embed_url' => $v->embed_url,
                'is_active' => $v->is_active,
                'sort_order' => $v->sort_order,
            ])->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeTorrent(Torrent $torrent): array
    {
        return [
            'quality' => $torrent->quality,
            'codec' => $torrent->codec,
            'audio_languages' => $torrent->audio_languages,
            'subtitles' => $torrent->subtitles,
            'file_size' => $torrent->file_size,
            'file_size_bytes' => $torrent->file_size_bytes,
            'magnet_link' => $torrent->magnet_link,
            'info_hash' => $torrent->info_hash,
            'seeders_count' => $torrent->seeders_count,
            'leechers_count' => $torrent->leechers_count,
            'is_verified' => $torrent->is_verified,
            'torrent_file_path' => $torrent->torrent_file_path,
            'torrent_file_url' => filled($torrent->torrent_file_path)
                ? route('api.v1.network.torrent-file', $torrent)
                : null,
        ];
    }
}
