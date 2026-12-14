<?php

namespace App\Services;

use App\Models\Episode;
use App\Models\Genre;
use App\Models\Person;
use App\Models\Season;
use App\Models\Series;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Agrega la información de TMDB e IMDb para Series de TV,
 * gestiona la descarga de carátulas y sincroniza temporadas y episodios.
 */
class SeriesMetadataService
{
    public function __construct(
        protected TmdbService $tmdb,
        protected ImdbService $imdb,
        protected ImageService $images,
        protected ?TranslationService $translator = null,
    ) {
        $this->translator ??= app(TranslationService::class);
    }

    /**
     * Búsqueda unificada de Series en TMDb e IMDb con caché.
     * Funciona incluso si no se ha configurado la API key de TMDb.
     *
     * @return Collection<int, array{source: string, id: string, title: string, year: ?int, poster: ?string, subtitle: ?string}>
     */
    public function search(string $query): Collection
    {
        $normalized = trim(strtolower($query));
        if (strlen($normalized) < 2) {
            return collect();
        }

        $cacheKey = 'series.search.unified.'.md5($normalized);

        $cached = Cache::remember($cacheKey, now()->addHours(6), function () use ($query): array {
            $results = collect();

            if ($this->tmdb->hasApiKey()) {
                foreach ($this->tmdb->searchTv($query) as $tv) {
                    $year = isset($tv['first_air_date']) && strlen($tv['first_air_date']) >= 4
                        ? (int) substr($tv['first_air_date'], 0, 4)
                        : null;

                    $results->push([
                        'source' => 'tmdb',
                        'id' => (string) $tv['id'],
                        'title' => $tv['name'] ?? $tv['original_name'] ?? 'Sin título',
                        'year' => $year,
                        'poster' => $this->tmdb->posterUrl($tv['poster_path'] ?? null),
                        'subtitle' => 'TMDB Series',
                    ]);
                }
            }

            // Búsqueda en IMDb (Siempre disponible sin API Key)
            foreach ($this->imdb->searchSeries($query) as $item) {
                $results->push([
                    'source' => 'imdb',
                    'id' => $item['imdb_id'],
                    'title' => $item['title'],
                    'year' => $item['year'],
                    'poster' => $item['poster'],
                    'subtitle' => 'IMDb',
                ]);
            }

            return $results->values()->all();
        });

        return collect(is_array($cached) ? $cached : []);
    }

    /**
     * Prepara la carga útil completa de una serie con caché.
     */
    public function prepare(string $source, string $id): array
    {
        $cacheKey = "series.prepare.{$source}.{$id}";

        return Cache::remember($cacheKey, now()->addHours(12), function () use ($source, $id) {
            $payload = $source === 'imdb'
                ? $this->resolveFromImdb($id)
                : $this->resolveFromTmdb($id);

            // Asegurar que la sinopsis esté siempre en español
            if (! empty($payload['synopsis'])) {
                $payload['synopsis'] = $this->translator->toSpanish($payload['synopsis']);
            }

            // Descargar imágenes a WebP
            if (! empty($payload['poster_url'])) {
                $payload['poster_path'] = $this->images->downloadAsWebp($payload['poster_url'], 'series');
            }
            if (! empty($payload['backdrop_url'])) {
                $payload['backdrop_path'] = $this->images->downloadAsWebp($payload['backdrop_url'], 'series');
            }

            return $payload;
        });
    }

    protected function resolveFromTmdb(string $tmdbId): array
    {
        $tmdbDetails = $this->tmdb->getTvDetails((int) $tmdbId);
        $imdbDetails = [];

        if (! empty($tmdbDetails['external_ids']['imdb_id'])) {
            try {
                $imdbDetails = $this->imdb->getSeriesDetails($tmdbDetails['external_ids']['imdb_id']);
            } catch (\Throwable) {
            }
        }

        return $this->merge($tmdbDetails, $imdbDetails);
    }

    protected function resolveFromImdb(string $imdbId): array
    {
        $imdbDetails = $this->imdb->getSeriesDetails($imdbId);
        $tmdbDetails = [];

        if (empty($imdbDetails['tmdb_id']) && $this->tmdb->hasApiKey()) {
            $found = $this->tmdb->findTvByImdbId($imdbId);
            if ($found && ! empty($found['id'])) {
                $imdbDetails['tmdb_id'] = $found['id'];
            }
        }

        if (! empty($imdbDetails['tmdb_id']) && $this->tmdb->hasApiKey()) {
            $tmdbDetails = $this->tmdb->getTvDetails((int) $imdbDetails['tmdb_id']);
        }

        return $this->merge($tmdbDetails, $imdbDetails);
    }

    protected function merge(array $tmdb, array $imdb): array
    {
        $payload = [
            'title' => $tmdb['name'] ?? $imdb['title'] ?? null,
            'original_title' => $tmdb['original_name'] ?? $imdb['original_title'] ?? null,
            'synopsis' => $tmdb['overview'] ?? $imdb['synopsis'] ?? null,
            'first_air_year' => null,
            'end_year' => null,
            'status' => 'published',
            'tmdb_id' => isset($tmdb['id']) ? (int) $tmdb['id'] : ($imdb['tmdb_id'] ?? null),
            'imdb_id' => $tmdb['external_ids']['imdb_id'] ?? $imdb['imdb_id'] ?? null,
            'rating_tmdb' => isset($tmdb['vote_average']) ? (float) $tmdb['vote_average'] : ($imdb['rating_tmdb'] ?? null),
            'imdb_rating' => $imdb['rating_imdb'] ?? null,
            'number_of_seasons' => $tmdb['number_of_seasons'] ?? $imdb['number_of_seasons'] ?? 1,
            'number_of_episodes' => $tmdb['number_of_episodes'] ?? $imdb['number_of_episodes'] ?? 0,
            'trailer_youtube_id' => $this->pickTrailer($tmdb) ?? $imdb['trailer_youtube_id'] ?? null,
            'genres' => ! empty($tmdb['genres']) ? $this->pickGenres($tmdb) : ($imdb['genres'] ?? []),
            'cast' => ! empty($tmdb['credits']['cast']) ? $this->pickCast($tmdb) : array_map(fn ($name) => ['name' => $name, 'character' => null, 'profile_path' => null], $imdb['cast'] ?? []),
            'creators' => ! empty($tmdb['created_by']) ? $this->pickCreators($tmdb) : array_map(fn ($name) => ['name' => $name, 'profile_path' => null], $imdb['creators'] ?? []),
            'poster_url' => ! empty($tmdb['poster_path'])
                ? rtrim((string) config('services.tmdb.image_base_url'), '/').'/w780'.$tmdb['poster_path']
                : ($imdb['poster_url'] ?? null),
            'backdrop_url' => ! empty($tmdb['backdrop_path'])
                ? rtrim((string) config('services.tmdb.image_base_url'), '/').'/original'.$tmdb['backdrop_path']
                : ($imdb['backdrop_url'] ?? null),
            'raw_seasons' => $tmdb['seasons'] ?? [],
            'raw_videos' => $imdb['videos'] ?? [],
        ];

        if (! empty($tmdb['first_air_date'])) {
            $payload['first_air_year'] = (int) substr($tmdb['first_air_date'], 0, 4);
        } elseif (! empty($imdb['first_air_year'])) {
            $payload['first_air_year'] = (int) $imdb['first_air_year'];
        }

        if (! empty($tmdb['last_air_date'])) {
            $payload['end_year'] = (int) substr($tmdb['last_air_date'], 0, 4);
        }

        return $payload;
    }

    /**
     * Busca si ya existe la serie en el catálogo.
     */
    public function findExistingSeries(array $payload): ?Series
    {
        $imdbId = $payload['imdb_id'] ?? null;
        $tmdbId = $payload['tmdb_id'] ?? null;

        if (empty($imdbId) && empty($tmdbId)) {
            return null;
        }

        return Series::query()
            ->when(! empty($imdbId), fn ($q) => $q->orWhere('imdb_id', $imdbId))
            ->when(! empty($tmdbId), fn ($q) => $q->orWhere('tmdb_id', $tmdbId))
            ->first();
    }

    /**
     * Aplica la carga útil sobre el modelo Series: metadatos, géneros y personas.
     */
    public function applyTo(Series $series, array $payload): Series
    {
        foreach ([
            'title', 'original_title', 'synopsis', 'first_air_year', 'end_year',
            'tmdb_id', 'imdb_id', 'rating_tmdb', 'imdb_rating', 'trailer_youtube_id',
            'number_of_seasons', 'number_of_episodes',
        ] as $field) {
            if (array_key_exists($field, $payload) && $payload[$field] !== null) {
                $series->{$field} = $payload[$field];
            }
        }

        // Asegurar que la sinopsis siempre esté en español
        if (! empty($series->synopsis)) {
            $series->synopsis = $this->translator->toSpanish($series->synopsis);
        }

        if (! empty($payload['poster_path'])) {
            $series->poster_path = $payload['poster_path'];
        }

        if (! empty($payload['backdrop_path'])) {
            $series->backdrop_path = $payload['backdrop_path'];
        }

        if (empty($series->slug)) {
            $series->slug = Str::slug($series->title).'-'.($series->first_air_year ?? now()->year);
        }

        if (! $series->exists) {
            $series->save();
        }

        $this->syncGenres($series, $payload['genres'] ?? []);
        $this->syncPeople($series, $payload);

        return $series;
    }

    /**
     * Sincroniza e importa automáticamente todas las temporadas y capítulos.
     * Soporta TMDb y Cinemeta/IMDb de forma transparente, garantizando descripciones en español.
     */
    public function syncSeasonsAndEpisodes(Series $series, bool $includeEpisodes = true): void
    {
        if ($this->tmdb->hasApiKey() && empty($series->tmdb_id) && ! empty($series->imdb_id)) {
            $found = $this->tmdb->findTvByImdbId($series->imdb_id);
            if (! empty($found['id'])) {
                $series->tmdb_id = (int) $found['id'];
                $series->saveQuietly();
            }
        }

        // 1. Si TMDb está disponible con clave y hay tmdb_id
        if ($this->tmdb->hasApiKey() && ! empty($series->tmdb_id)) {
            $details = $this->tmdb->getTvDetails((int) $series->tmdb_id);
            $seasonsData = $details['seasons'] ?? [];

            foreach ($seasonsData as $sData) {
                $seasonNum = $sData['season_number'] ?? null;
                if ($seasonNum === null || ($seasonNum === 0 && empty($sData['episode_count']))) {
                    continue;
                }

                $seasonOverview = ! empty($sData['overview']) ? $this->translator->toSpanish($sData['overview']) : null;
                $seasonName = $sData['name'] ?? ($seasonNum === 0 ? 'Especiales' : 'Temporada '.$seasonNum);
                if (str_starts_with(strtolower($seasonName), 'season ')) {
                    $seasonName = 'Temporada '.substr($seasonName, 7);
                }

                $season = Season::updateOrCreate(
                    [
                        'series_id' => $series->id,
                        'season_number' => $seasonNum,
                    ],
                    [
                        'name' => $seasonName,
                        'overview' => $seasonOverview,
                        'air_date' => ! empty($sData['air_date']) ? $sData['air_date'] : null,
                        'episode_count' => $sData['episode_count'] ?? 0,
                        ...$this->downloadImageAttributes($sData['poster_path'] ?? null, 'poster_path', 'series/seasons', true),
                    ]
                );

                if ($includeEpisodes) {
                    $seasonDetails = $this->tmdb->getSeasonDetails((int) $series->tmdb_id, $seasonNum);
                    if (empty($season->poster_path) && ! empty($seasonDetails['poster_path'])) {
                        $seasonPosterAttrs = $this->downloadImageAttributes($seasonDetails['poster_path'], 'poster_path', 'series/seasons', true);
                        if (! empty($seasonPosterAttrs)) {
                            $season->update($seasonPosterAttrs);
                        }
                    }
                    $episodes = $seasonDetails['episodes'] ?? [];

                    foreach ($episodes as $ep) {
                        $epNum = $ep['episode_number'] ?? null;
                        if ($epNum === null) {
                            continue;
                        }

                        $epOverview = ! empty($ep['overview']) ? $this->translator->toSpanish($ep['overview']) : null;
                        $epName = ! empty($ep['name']) ? $this->translator->toSpanish($ep['name']) : 'Capítulo '.$epNum;

                        Episode::updateOrCreate(
                            [
                                'season_id' => $season->id,
                                'episode_number' => $epNum,
                            ],
                            [
                                'series_id' => $series->id,
                                'name' => $epName,
                                'overview' => $epOverview,
                                'air_date' => ! empty($ep['air_date']) ? $ep['air_date'] : null,
                                'duration_minutes' => $ep['runtime'] ?? null,
                                'rating_tmdb' => isset($ep['vote_average']) ? (float) $ep['vote_average'] : null,
                                ...$this->downloadImageAttributes($ep['still_path'] ?? null, 'still_path', 'series/episodes', true),
                            ]
                        );
                    }
                }
            }

            return;
        }

        // 2. Si no hay TMDb o no hay clave, importar desde Cinemeta/IMDb
        if (! empty($series->imdb_id)) {
            $imdbDetails = $this->imdb->getSeriesDetails($series->imdb_id);
            $videos = $imdbDetails['videos'] ?? [];

            if (empty($videos)) {
                return;
            }

            // Agrupar videos por número de temporada
            $grouped = collect($videos)->groupBy('season');

            foreach ($grouped as $seasonNum => $eps) {
                if (! is_numeric($seasonNum) || $seasonNum < 1) {
                    continue;
                }

                $season = Season::updateOrCreate(
                    [
                        'series_id' => $series->id,
                        'season_number' => (int) $seasonNum,
                    ],
                    [
                        'name' => 'Temporada '.$seasonNum,
                        'episode_count' => count($eps),
                    ]
                );

                if ($includeEpisodes) {
                    foreach ($eps as $ep) {
                        $epNum = $ep['number'] ?? $ep['episode'] ?? null;
                        if ($epNum === null) {
                            continue;
                        }

                        $airDate = null;
                        if (! empty($ep['firstAired'])) {
                            $airDate = substr((string) $ep['firstAired'], 0, 10);
                        }

                        $rawOverview = $ep['overview'] ?? $ep['description'] ?? null;
                        $epOverview = ! empty($rawOverview) ? $this->translator->toSpanish($rawOverview) : null;
                        $rawName = $ep['name'] ?? $ep['title'] ?? null;
                        $epName = ! empty($rawName) ? $this->translator->toSpanish($rawName) : 'Capítulo '.$epNum;

                        Episode::updateOrCreate(
                            [
                                'season_id' => $season->id,
                                'episode_number' => (int) $epNum,
                            ],
                            [
                                'series_id' => $series->id,
                                'name' => $epName,
                                'overview' => $epOverview,
                                'air_date' => $airDate,
                                ...$this->downloadImageAttributes($ep['thumbnail'] ?? null, 'still_path', 'series/episodes'),
                                'rating_tmdb' => isset($ep['rating']) ? (float) $ep['rating'] : null,
                            ]
                        );
                    }
                }
            }
        }
    }

    /**
     * @return array<string, string>
     */
    protected function downloadImageAttributes(?string $path, string $attribute, string $directory, bool $fromTmdb = false): array
    {
        if (blank($path)) {
            return [];
        }

        $url = $fromTmdb
            ? rtrim((string) config('services.tmdb.image_base_url'), '/').'/original/'.ltrim($path, '/')
            : $path;

        $storedPath = $this->images->downloadAsWebp($url, $directory);

        return $storedPath ? [$attribute => $storedPath] : [];
    }

    protected function pickGenres(array $tmdb): array
    {
        return array_map(fn ($g) => $g['name'], $tmdb['genres'] ?? []);
    }

    protected function pickCast(array $tmdb): array
    {
        $cast = [];
        foreach (array_slice($tmdb['credits']['cast'] ?? [], 0, 10) as $actor) {
            $cast[] = [
                'name' => $actor['name'],
                'character' => $actor['character'] ?? null,
                'profile_path' => $actor['profile_path'] ?? null,
            ];
        }

        return $cast;
    }

    protected function pickCreators(array $tmdb): array
    {
        $creators = [];
        foreach ($tmdb['created_by'] ?? [] as $creator) {
            $creators[] = [
                'name' => $creator['name'],
                'profile_path' => $creator['profile_path'] ?? null,
            ];
        }

        return $creators;
    }

    protected function pickTrailer(array $tmdb): ?string
    {
        $videos = $tmdb['videos']['results'] ?? [];
        foreach ($videos as $video) {
            if (($video['site'] ?? '') === 'YouTube' && ($video['type'] ?? '') === 'Trailer') {
                return $video['key'];
            }
        }

        return null;
    }

    protected function syncGenres(Series $series, array $genreNames): void
    {
        if (empty($genreNames)) {
            return;
        }

        $ids = [];
        foreach ($genreNames as $name) {
            $genre = Genre::firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'badge_color' => 'purple']
            );
            $ids[] = $genre->id;
        }

        $series->genres()->sync($ids);
    }

    protected function syncPeople(Series $series, array $payload): void
    {
        $pivot = [];

        foreach ($payload['cast'] ?? [] as $actor) {
            $person = Person::firstOrCreate(
                ['name' => $actor['name']]
            );
            $pivot[$person->id] = ['role' => 'actor', 'character_name' => $actor['character'] ?? null];
        }

        foreach ($payload['creators'] ?? [] as $creator) {
            $person = Person::firstOrCreate(
                ['name' => $creator['name']]
            );
            $pivot[$person->id] = ['role' => 'creator', 'character_name' => null];
        }

        $series->people()->sync($pivot);
    }
}
