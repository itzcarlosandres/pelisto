<?php

namespace App\Services\Network;

use App\Models\DownloadLink;
use App\Models\Episode;
use App\Models\Genre;
use App\Models\MediaVideo;
use App\Models\Movie;
use App\Models\Quality;
use App\Models\Season;
use App\Models\Series;
use App\Models\Torrent;
use App\Services\MediaNormalizer;
use App\Services\SettingsService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

class SatelliteSyncService
{
    /** @var array<string, int> */
    private array $genreCache = [];

    /** @var array<string, bool> */
    private array $qualityCache = [];

    public function __construct(
        protected SettingsService $settings,
    ) {}

    public function isEnabled(): bool
    {
        return filter_var($this->settings->get('satellite_enabled', '0'), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * @return array{ok: bool, message: string, data?: array<string, mixed>}
     */
    public function testConnection(?string $hubUrl = null, ?string $token = null): array
    {
        $baseUrl = rtrim(trim((string) ($hubUrl ?? $this->settings->get('satellite_hub_url', ''))), '/');
        $apiToken = trim((string) ($token ?? $this->settings->get('satellite_hub_token', '')));

        if ($baseUrl === '' || $apiToken === '') {
            return ['ok' => false, 'message' => 'Ingresa la URL de la Web Madre y el Token de Autorización.'];
        }

        try {
            $response = Http::timeout(12)
                ->acceptJson()
                ->withToken($apiToken)
                ->get("{$baseUrl}/api/v1/network/ping");

            $data = $response->json();

            if (! $response->successful() || empty($data['ok'])) {
                return [
                    'ok' => false,
                    'message' => $data['message'] ?? ("Error HTTP {$response->status()} al conectar con la Web Madre."),
                ];
            }

            $hubName = $data['hub_name'] ?? $baseUrl;
            $satName = $data['satellite']['name'] ?? 'Satélite';
            $moviesCount = (int) ($data['counts']['movies'] ?? 0);
            $seriesCount = (int) ($data['counts']['series'] ?? 0);

            return [
                'ok' => true,
                'message' => "Conectado a «{$hubName}» como «{$satName}» ({$moviesCount} películas, {$seriesCount} series disponibles).",
                'data' => $data,
            ];
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => 'No se pudo conectar con la Web Madre: '.$e->getMessage()];
        }
    }

    /**
     * @return array{ok: bool, message: string, movies_synced: int, series_synced: int}
     */
    public function sync(bool $full = false, int $maxPages = 5): array
    {
        if (! $this->isEnabled()) {
            return [
                'ok' => false,
                'message' => 'El Modo Satélite está desactivado.',
                'movies_synced' => 0,
                'series_synced' => 0,
            ];
        }

        $batchSize = max(5, min(50, (int) $this->settings->get('satellite_batch_size', '15')));
        $since = $full ? '' : trim((string) $this->settings->get('satellite_last_synced_at', ''));

        $moviesSynced = 0;
        $seriesSynced = 0;
        $serverTime = '';
        $page = 1;

        do {
            $batch = $this->syncBatch($page, $batchSize, $since);
            $moviesSynced += $batch['movies_synced'];
            $seriesSynced += $batch['series_synced'];

            if (! $batch['ok']) {
                return [
                    'ok' => false,
                    'message' => $batch['message'],
                    'movies_synced' => $moviesSynced,
                    'series_synced' => $seriesSynced,
                ];
            }

            if ($batch['server_time'] !== '') {
                $serverTime = $batch['server_time'];
            }

            $page++;
        } while ($batch['has_more'] && $page <= $maxPages);

        if (! $batch['has_more'] || ! $full) {
            $this->settings->set('satellite_last_synced_at', $serverTime !== '' ? $serverTime : now()->toIso8601String());
        }

        return [
            'ok' => true,
            'message' => "Sincronización completada: {$moviesSynced} películas y {$seriesSynced} series.",
            'movies_synced' => $moviesSynced,
            'series_synced' => $seriesSynced,
        ];
    }

    /**
     * Procesa un único lote paginado para no saturar CPU/RAM del VPS.
     *
     * @return array{ok: bool, message: string, has_more: bool, movies_synced: int, series_synced: int, server_time: string}
     */
    public function syncBatch(int $page = 1, int $batchSize = 15, string $since = ''): array
    {
        if (! $this->isEnabled()) {
            return [
                'ok' => false,
                'message' => 'El Modo Satélite está desactivado.',
                'has_more' => false,
                'movies_synced' => 0,
                'series_synced' => 0,
                'server_time' => '',
            ];
        }

        $baseUrl = rtrim(trim((string) $this->settings->get('satellite_hub_url', '')), '/');
        $apiToken = trim((string) $this->settings->get('satellite_hub_token', ''));

        if ($baseUrl === '' || $apiToken === '') {
            return [
                'ok' => false,
                'message' => 'Falta configurar la URL de la Web Madre o el Token.',
                'has_more' => false,
                'movies_synced' => 0,
                'series_synced' => 0,
                'server_time' => '',
            ];
        }

        $downloadFiles = filter_var($this->settings->get('satellite_download_files', '1'), FILTER_VALIDATE_BOOLEAN);
        $limit = max(5, min(50, $batchSize));
        $moviesSynced = 0;
        $seriesSynced = 0;

        $lock = Cache::lock('network:satellite-sync', 120);
        if (! $lock->get()) {
            return [
                'ok' => true,
                'message' => 'Ya hay una sincronización en curso.',
                'has_more' => false,
                'movies_synced' => 0,
                'series_synced' => 0,
                'server_time' => '',
            ];
        }

        try {
            $query = ['page' => max(1, $page), 'limit' => $limit];
            if ($since !== '') {
                $query['since'] = $since;
            }

            $response = Http::timeout(30)
                ->acceptJson()
                ->withToken($apiToken)
                ->get("{$baseUrl}/api/v1/network/feed", $query);

            $data = $response->json();

            if (! $response->successful() || empty($data['ok'])) {
                $msg = $data['message'] ?? ("Error HTTP {$response->status()} al consultar el Feed.");
                $this->settings->setMany([
                    'satellite_last_status' => 'error',
                    'satellite_last_error' => $msg,
                ]);

                return [
                    'ok' => false,
                    'message' => $msg,
                    'has_more' => false,
                    'movies_synced' => 0,
                    'series_synced' => 0,
                    'server_time' => '',
                ];
            }

            $moviesList = (array) ($data['movies'] ?? []);
            $seriesList = (array) ($data['series'] ?? []);

            if ($downloadFiles) {
                $this->prefetchBatchAssets($moviesList, $seriesList, $apiToken);
            }

            foreach ($moviesList as $movieData) {
                $this->upsertMovie($movieData, $apiToken, $downloadFiles);
                $moviesSynced++;
            }

            foreach ($seriesList as $seriesData) {
                $this->upsertSeries($seriesData, $apiToken, $downloadFiles);
                $seriesSynced++;
            }

            $totalMoviesCount = (int) $this->settings->get('satellite_movies_count', '0') + $moviesSynced;
            $totalSeriesCount = (int) $this->settings->get('satellite_series_count', '0') + $seriesSynced;

            $this->settings->setMany([
                'satellite_last_status' => 'ok',
                'satellite_last_error' => '',
                'satellite_movies_count' => (string) $totalMoviesCount,
                'satellite_series_count' => (string) $totalSeriesCount,
            ]);

            return [
                'ok' => true,
                'message' => "Lote {$page}: {$moviesSynced} películas y {$seriesSynced} series.",
                'has_more' => (bool) ($data['has_more'] ?? false),
                'movies_synced' => $moviesSynced,
                'series_synced' => $seriesSynced,
                'server_time' => (string) ($data['server_time'] ?? now()->toIso8601String()),
            ];
        } catch (Throwable $e) {
            Log::error('SatelliteSyncService error: '.$e->getMessage());
            $this->settings->setMany([
                'satellite_last_status' => 'error',
                'satellite_last_error' => $e->getMessage(),
            ]);

            return [
                'ok' => false,
                'message' => 'Error de sincronización: '.$e->getMessage(),
                'has_more' => false,
                'movies_synced' => $moviesSynced,
                'series_synced' => $seriesSynced,
                'server_time' => '',
            ];
        } finally {
            $lock->release();
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function upsertMovie(array $data, string $apiToken, bool $downloadFiles = true): Movie
    {
        return DB::transaction(function () use ($data, $apiToken, $downloadFiles): Movie {
            $movie = null;
            if (! empty($data['tmdb_id'])) {
                $movie = Movie::withTrashed()->where('tmdb_id', $data['tmdb_id'])->first();
            }
            if (! $movie && ! empty($data['slug'])) {
                $movie = Movie::withTrashed()->where('slug', $data['slug'])->first();
            }
            if (! $movie) {
                $movie = new Movie;
            } elseif ($movie->trashed()) {
                $movie->restore();
            }

            $posterPath = $downloadFiles
                ? $this->downloadRemoteAsset($data['poster_url'] ?? null, $data['poster_path'] ?? null)
                : ($movie->poster_path ?: ($data['poster_path'] ?? null));
            $backdropPath = $downloadFiles
                ? $this->downloadRemoteAsset($data['backdrop_url'] ?? null, $data['backdrop_path'] ?? null)
                : ($movie->backdrop_path ?: ($data['backdrop_path'] ?? null));

            $movie->fill([
                'title' => $data['title'],
                'original_title' => $data['original_title'] ?? null,
                'slug' => $data['slug'],
                'synopsis' => $data['synopsis'] ?? null,
                'editorial_content' => $data['editorial_content'] ?? null,
                'release_year' => $data['release_year'] ?? null,
                'duration_minutes' => $data['duration_minutes'] ?? null,
                'tmdb_id' => $data['tmdb_id'] ?? null,
                'imdb_id' => $data['imdb_id'] ?? null,
                'trailer_youtube_id' => $data['trailer_youtube_id'] ?? null,
                'rating_tmdb' => $data['rating_tmdb'] ?? null,
                'imdb_rating' => $data['imdb_rating'] ?? null,
                'is_featured' => (bool) ($data['is_featured'] ?? false),
                'status' => $data['status'] ?? 'published',
                'poster_path' => $posterPath,
                'backdrop_path' => $backdropPath,
            ]);
            $movie->save();

            $this->syncGenres($movie, (array) ($data['genres'] ?? []));
            $this->syncTorrents((array) ($data['torrents'] ?? []), $apiToken, $downloadFiles, movieId: $movie->id);
            $this->syncDownloadLinks('movie', $movie->id, (array) ($data['download_links'] ?? []));
            $this->syncVideos('movie', $movie->id, (array) ($data['videos'] ?? []));

            return $movie;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function upsertSeries(array $data, string $apiToken, bool $downloadFiles = true): Series
    {
        return DB::transaction(function () use ($data, $apiToken, $downloadFiles): Series {
            $series = null;
            if (! empty($data['tmdb_id'])) {
                $series = Series::withTrashed()->where('tmdb_id', $data['tmdb_id'])->first();
            }
            if (! $series && ! empty($data['slug'])) {
                $series = Series::withTrashed()->where('slug', $data['slug'])->first();
            }
            if (! $series) {
                $series = new Series;
            } elseif ($series->trashed()) {
                $series->restore();
            }

            $posterPath = $downloadFiles
                ? $this->downloadRemoteAsset($data['poster_url'] ?? null, $data['poster_path'] ?? null)
                : ($series->poster_path ?: ($data['poster_path'] ?? null));
            $backdropPath = $downloadFiles
                ? $this->downloadRemoteAsset($data['backdrop_url'] ?? null, $data['backdrop_path'] ?? null)
                : ($series->backdrop_path ?: ($data['backdrop_path'] ?? null));

            $series->fill([
                'title' => $data['title'],
                'original_title' => $data['original_title'] ?? null,
                'slug' => $data['slug'],
                'synopsis' => $data['synopsis'] ?? null,
                'editorial_content' => $data['editorial_content'] ?? null,
                'first_air_year' => $data['first_air_year'] ?? null,
                'end_year' => $data['end_year'] ?? null,
                'status' => $data['status'] ?? 'published',
                'tmdb_id' => $data['tmdb_id'] ?? null,
                'imdb_id' => $data['imdb_id'] ?? null,
                'trailer_youtube_id' => $data['trailer_youtube_id'] ?? null,
                'rating_tmdb' => $data['rating_tmdb'] ?? null,
                'imdb_rating' => $data['imdb_rating'] ?? null,
                'number_of_seasons' => $data['number_of_seasons'] ?? null,
                'number_of_episodes' => $data['number_of_episodes'] ?? null,
                'is_featured' => (bool) ($data['is_featured'] ?? false),
                'poster_path' => $posterPath,
                'backdrop_path' => $backdropPath,
            ]);
            $series->save();

            $this->syncGenres($series, (array) ($data['genres'] ?? []));
            $this->syncDownloadLinks('series', $series->id, (array) ($data['download_links'] ?? []));
            $this->syncVideos('series', $series->id, (array) ($data['videos'] ?? []));

            foreach ((array) ($data['seasons'] ?? []) as $seasonData) {
                $season = Season::withTrashed()
                    ->where('series_id', $series->id)
                    ->where('season_number', $seasonData['season_number'])
                    ->first() ?? new Season(['series_id' => $series->id, 'season_number' => $seasonData['season_number']]);

                if ($season->trashed()) {
                    $season->restore();
                }

                $season->fill([
                    'name' => $seasonData['name'] ?? ('Temporada '.$seasonData['season_number']),
                    'overview' => $seasonData['overview'] ?? null,
                    'air_date' => $seasonData['air_date'] ?? null,
                    'poster_path' => $downloadFiles
                        ? $this->downloadRemoteAsset($seasonData['poster_url'] ?? null, $seasonData['poster_path'] ?? null)
                        : ($season->poster_path ?: ($seasonData['poster_path'] ?? null)),
                ]);
                $season->save();

                $this->syncTorrents((array) ($seasonData['torrents'] ?? []), $apiToken, $downloadFiles, seriesId: $series->id, seasonId: $season->id);

                foreach ((array) ($seasonData['episodes'] ?? []) as $epData) {
                    $episode = Episode::withTrashed()
                        ->where('series_id', $series->id)
                        ->where('season_id', $season->id)
                        ->where('episode_number', $epData['episode_number'])
                        ->first() ?? new Episode([
                            'series_id' => $series->id,
                            'season_id' => $season->id,
                            'episode_number' => $epData['episode_number'],
                        ]);

                    if ($episode->trashed()) {
                        $episode->restore();
                    }

                    $episode->fill([
                        'name' => $epData['name'] ?? ('Episodio '.$epData['episode_number']),
                        'overview' => $epData['overview'] ?? null,
                        'air_date' => $epData['air_date'] ?? null,
                        'duration_minutes' => $epData['duration_minutes'] ?? null,
                        'still_path' => $downloadFiles
                            ? $this->downloadRemoteAsset($epData['still_url'] ?? null, $epData['still_path'] ?? null)
                            : ($episode->still_path ?: ($epData['still_path'] ?? null)),
                    ]);
                    $episode->save();

                    $this->syncTorrents(
                        (array) ($epData['torrents'] ?? []),
                        $apiToken,
                        $downloadFiles,
                        seriesId: $series->id,
                        seasonId: $season->id,
                        episodeId: $episode->id
                    );
                    $this->syncDownloadLinks('episode', $episode->id, (array) ($epData['download_links'] ?? []));
                    $this->syncVideos('episode', $episode->id, (array) ($epData['videos'] ?? []));
                }
            }

            return $series;
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $genresData
     */
    private function syncGenres(Model $media, array $genresData): void
    {
        $genreIds = [];
        foreach ($genresData as $g) {
            if (empty($g['slug']) || empty($g['name'])) {
                continue;
            }
            $slug = (string) $g['slug'];
            if (! isset($this->genreCache[$slug])) {
                $genre = Genre::firstOrCreate(['slug' => $slug], ['name' => $g['name']]);
                $this->genreCache[$slug] = $genre->id;
            }
            $genreIds[] = $this->genreCache[$slug];
        }
        $media->genres()->sync($genreIds);
    }

    /**
     * @param  array<int, array<string, mixed>>  $torrentsData
     */
    private function syncTorrents(
        array $torrentsData,
        string $apiToken,
        bool $downloadFiles,
        ?int $movieId = null,
        ?int $seriesId = null,
        ?int $seasonId = null,
        ?int $episodeId = null,
    ): void {
        foreach ($torrentsData as $t) {
            if (empty($t['quality'])) {
                continue;
            }

            if (! isset($this->qualityCache[$t['quality']])) {
                Quality::firstOrCreate(['name' => $t['quality']], MediaNormalizer::qualityAttributes($t['quality']));
                $this->qualityCache[$t['quality']] = true;
            }

            $torrentFilePath = $t['torrent_file_path'] ?? null;
            if ($downloadFiles && ! empty($t['torrent_file_url']) && ! empty($torrentFilePath)) {
                $this->downloadRemoteTorrent($t['torrent_file_url'], $torrentFilePath, $apiToken);
            }

            $existing = null;
            if (! empty($t['info_hash'])) {
                $existing = Torrent::withTrashed()
                    ->where('info_hash', $t['info_hash'])
                    ->first();
            }

            if (! $existing && ! empty($t['magnet_link'])) {
                $existing = Torrent::withTrashed()
                    ->where('magnet_link', $t['magnet_link'])
                    ->where('movie_id', $movieId)
                    ->where('series_id', $seriesId)
                    ->where('season_id', $seasonId)
                    ->where('episode_id', $episodeId)
                    ->first();
            }

            if (! $existing) {
                $existing = new Torrent;
            } elseif ($existing->trashed()) {
                $existing->restore();
            }

            $existing->fill([
                'movie_id' => $movieId,
                'series_id' => $seriesId,
                'season_id' => $seasonId,
                'episode_id' => $episodeId,
                'quality' => $t['quality'],
                'codec' => $t['codec'] ?? null,
                'audio_languages' => $t['audio_languages'] ?? [],
                'subtitles' => $t['subtitles'] ?? [],
                'file_size' => $t['file_size'] ?? null,
                'file_size_bytes' => $t['file_size_bytes'] ?? null,
                'magnet_link' => $t['magnet_link'] ?? null,
                'torrent_file_path' => $torrentFilePath,
                'info_hash' => $t['info_hash'] ?? null,
                'seeders_count' => (int) ($t['seeders_count'] ?? 0),
                'leechers_count' => (int) ($t['leechers_count'] ?? 0),
                'is_verified' => (bool) ($t['is_verified'] ?? true),
            ]);
            $existing->save();
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $linksData
     */
    private function syncDownloadLinks(string $mediaType, int $mediaId, array $linksData): void
    {
        if ($linksData === []) {
            return;
        }

        foreach ($linksData as $link) {
            if (empty($link['url']) || empty($link['server'])) {
                continue;
            }

            DownloadLink::updateOrCreate(
                [
                    'media_type' => $mediaType,
                    'media_id' => $mediaId,
                    'url' => $link['url'],
                ],
                [
                    'server' => $link['server'],
                    'quality' => $link['quality'] ?? null,
                    'file_size' => $link['file_size'] ?? null,
                    'parts_count' => (int) ($link['parts_count'] ?? 1),
                    'password' => $link['password'] ?? null,
                    'audio_languages' => $link['audio_languages'] ?? [],
                    'is_active' => (bool) ($link['is_active'] ?? true),
                    'sort_order' => (int) ($link['sort_order'] ?? 0),
                ]
            );
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $videosData
     */
    private function syncVideos(string $mediaType, int $mediaId, array $videosData): void
    {
        if ($videosData === []) {
            return;
        }

        foreach ($videosData as $video) {
            if (empty($video['embed_url']) || empty($video['server_name'])) {
                continue;
            }

            MediaVideo::updateOrCreate(
                [
                    'media_type' => $mediaType,
                    'media_id' => $mediaId,
                    'embed_url' => $video['embed_url'],
                ],
                [
                    'server_name' => $video['server_name'],
                    'title' => $video['title'] ?? null,
                    'language' => $video['language'] ?? null,
                    'quality' => $video['quality'] ?? null,
                    'is_active' => (bool) ($video['is_active'] ?? true),
                    'sort_order' => (int) ($video['sort_order'] ?? 0),
                ]
            );
        }
    }

    /**
     * Descarga en paralelo (lotes de 6) las carátulas y .torrent faltantes antes de abrir transacciones DB.
     *
     * @param  array<int, array<string, mixed>>  $moviesList
     * @param  array<int, array<string, mixed>>  $seriesList
     */
    private function prefetchBatchAssets(array $moviesList, array $seriesList, string $apiToken): void
    {
        $queue = [];
        $enqueueAsset = function (?string $url, ?string $path, bool $auth = false) use (&$queue): void {
            if (empty($url) || empty($path)) {
                return;
            }
            $cleanPath = ltrim($path, '/');
            if (str_contains($cleanPath, '..') || str_contains($cleanPath, '\\')) {
                return;
            }
            if ($auth && ! str_starts_with($cleanPath, 'torrents/')) {
                return;
            }
            if (Storage::disk('public')->exists($cleanPath)) {
                return;
            }
            $queue[$cleanPath] = ['url' => $url, 'path' => $cleanPath, 'auth' => $auth];
        };

        foreach ($moviesList as $m) {
            $enqueueAsset($m['poster_url'] ?? null, $m['poster_path'] ?? null);
            $enqueueAsset($m['backdrop_url'] ?? null, $m['backdrop_path'] ?? null);
            foreach ((array) ($m['torrents'] ?? []) as $t) {
                $enqueueAsset($t['torrent_file_url'] ?? null, $t['torrent_file_path'] ?? null, true);
            }
        }

        foreach ($seriesList as $s) {
            $enqueueAsset($s['poster_url'] ?? null, $s['poster_path'] ?? null);
            $enqueueAsset($s['backdrop_url'] ?? null, $s['backdrop_path'] ?? null);
            foreach ((array) ($s['seasons'] ?? []) as $season) {
                $enqueueAsset($season['poster_url'] ?? null, $season['poster_path'] ?? null);
                foreach ((array) ($season['torrents'] ?? []) as $t) {
                    $enqueueAsset($t['torrent_file_url'] ?? null, $t['torrent_file_path'] ?? null, true);
                }
                foreach ((array) ($season['episodes'] ?? []) as $ep) {
                    $enqueueAsset($ep['still_url'] ?? null, $ep['still_path'] ?? null);
                    foreach ((array) ($ep['torrents'] ?? []) as $t) {
                        $enqueueAsset($t['torrent_file_url'] ?? null, $t['torrent_file_path'] ?? null, true);
                    }
                }
            }
        }

        if ($queue === []) {
            return;
        }

        foreach (array_chunk(array_values($queue), 6) as $chunk) {
            try {
                $responses = Http::pool(function (Pool $pool) use ($chunk, $apiToken): array {
                    $reqs = [];
                    foreach ($chunk as $idx => $item) {
                        $pending = $pool->as((string) $idx)->timeout(12);
                        if ($item['auth']) {
                            $pending = $pending->withToken($apiToken);
                        }
                        $reqs[] = $pending->get($item['url']);
                    }

                    return $reqs;
                });

                foreach ($chunk as $idx => $item) {
                    $res = $responses[(string) $idx] ?? null;
                    if ($res instanceof Response && $res->successful()) {
                        $minLen = $item['auth'] ? 20 : 100;
                        if (strlen($res->body()) > $minLen) {
                            Storage::disk('public')->put($item['path'], $res->body());
                        }
                    }
                }
            } catch (Throwable) {
                // Continuar aunque falle algún lote de descarga
            }
        }
    }

    private function downloadRemoteAsset(?string $remoteUrl, ?string $targetPath): ?string
    {
        if (empty($remoteUrl) || empty($targetPath)) {
            return $targetPath;
        }

        $cleanPath = ltrim($targetPath, '/');
        if (str_contains($cleanPath, '..') || str_contains($cleanPath, '\\')) {
            return null;
        }

        if (Storage::disk('public')->exists($cleanPath)) {
            return $cleanPath;
        }

        try {
            $res = Http::timeout(15)->get($remoteUrl);
            if ($res->successful() && strlen($res->body()) > 100) {
                Storage::disk('public')->put($cleanPath, $res->body());

                return $cleanPath;
            }
        } catch (Throwable) {
            // Ignorar si falla la descarga de imagen para no detener el sync
        }

        return $cleanPath;
    }

    private function downloadRemoteTorrent(string $remoteUrl, string $targetPath, string $apiToken): void
    {
        $cleanPath = ltrim($targetPath, '/');
        if (! str_starts_with($cleanPath, 'torrents/') || str_contains($cleanPath, '..') || str_contains($cleanPath, '\\')) {
            return;
        }

        if (Storage::disk('public')->exists($cleanPath)) {
            return;
        }

        try {
            $res = Http::timeout(15)->withToken($apiToken)->get($remoteUrl);
            if ($res->successful() && strlen($res->body()) > 20) {
                Storage::disk('public')->put($cleanPath, $res->body());
            }
        } catch (Throwable) {
            // No interrumpir si falla un archivo .torrent individual
        }
    }
}
