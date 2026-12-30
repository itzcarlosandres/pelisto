<?php

namespace App\Services;

use App\Models\Genre;
use App\Models\Movie;
use App\Models\Person;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Agrega la información de TMDB e IMDb en una carga útil única y la aplica
 * sobre un modelo Movie (géneros, reparto, imágenes y metadatos).
 */
class MovieMetadataService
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
     * Búsqueda unificada: TMDB (si hay API key) + IMDb con caché de alto rendimiento.
     *
     * @return Collection<int, array{source: string, id: string, title: string, year: ?int, poster: ?string, subtitle: ?string}>
     */
    public function search(string $query): Collection
    {
        $normalized = trim(strtolower($query));
        if (strlen($normalized) < 2) {
            return collect();
        }

        $cacheKey = 'movies.search.unified.'.md5($normalized);

        $cached = Cache::remember($cacheKey, now()->addHours(6), function () use ($query): array {
            $results = collect();

            if ($this->tmdb->hasApiKey()) {
                foreach ($this->tmdb->searchMovies($query) as $movie) {
                    $results->push([
                        'source' => 'tmdb',
                        'id' => (string) $movie['id'],
                        'title' => $movie['title'] ?? $movie['original_title'] ?? 'Sin título',
                        'year' => isset($movie['release_date']) ? (int) substr($movie['release_date'], 0, 4) : null,
                        'poster' => $this->tmdb->posterUrl($movie['poster_path'] ?? null),
                        'subtitle' => 'TMDB',
                    ]);
                }
            }

            foreach ($this->imdb->searchMovies($query) as $movie) {
                $results->push([
                    'source' => 'imdb',
                    'id' => $movie['imdb_id'],
                    'title' => $movie['title'],
                    'year' => $movie['year'],
                    'poster' => $movie['poster'],
                    'subtitle' => 'IMDb',
                ]);
            }

            return $results->values()->all();
        });

        return collect(is_array($cached) ? $cached : []);
    }

    /**
     * Prepara la carga útil completa de una película con caché para extracción ultrarrápida.
     */
    public function prepare(string $source, string $id): array
    {
        $cacheKey = "movies.prepare.{$source}.{$id}";

        return Cache::remember($cacheKey, now()->addHours(12), function () use ($source, $id) {
            $payload = $source === 'imdb'
                ? $this->resolveFromImdb($id)
                : $this->resolveFromTmdb($id);

            // Asegurar sinopsis siempre en español
            if (! empty($payload['synopsis'])) {
                $payload['synopsis'] = $this->translator->toSpanish($payload['synopsis']);
            }

            $payload['poster_path'] = $this->downloadPoster($payload);
            $payload['backdrop_path'] = $this->downloadBackdrop($payload);

            return $payload;
        });
    }

    /**
     * Busca si ya existe una película registrada en el sistema a partir de sus identificadores.
     */
    public function findExistingMovie(array $payload): ?Movie
    {
        $imdbId = $payload['imdb_id'] ?? null;
        $tmdbId = $payload['tmdb_id'] ?? null;

        if (empty($imdbId) && empty($tmdbId)) {
            return null;
        }

        return Movie::query()
            ->when(! empty($imdbId), fn ($q) => $q->orWhere('imdb_id', $imdbId))
            ->when(! empty($tmdbId), fn ($q) => $q->orWhere('tmdb_id', $tmdbId))
            ->first();
    }

    /**
     * Aplica la carga útil sobre el modelo: metadatos, imágenes, géneros y reparto.
     */
    public function applyTo(Movie $movie, array $payload): Movie
    {
        foreach (['title', 'original_title', 'synopsis', 'release_year', 'duration_minutes',
            'tmdb_id', 'imdb_id', 'rating_tmdb', 'imdb_rating', 'trailer_youtube_id'] as $field) {
            if (array_key_exists($field, $payload) && $payload[$field] !== null) {
                $movie->{$field} = $payload[$field];
            }
        }

        if (! empty($payload['poster_path'])) {
            $movie->poster_path = $payload['poster_path'];
        }

        if (! empty($payload['backdrop_path'])) {
            $movie->backdrop_path = $payload['backdrop_path'];
        }

        if (empty($movie->slug)) {
            $movie->slug = Str::slug($movie->title).'-'.($movie->release_year ?? now()->year);
        }

        if (! $movie->exists) {
            $movie->save();
        }

        $this->syncGenres($movie, $payload['genres'] ?? []);
        $this->syncPeople($movie, $payload);

        if (! empty($payload['belongs_to_collection']) || $movie->tmdb_id) {
            app(FranchiseSyncService::class)->syncForMovie(
                $movie,
                ! empty($payload['belongs_to_collection'])
                    ? ['belongs_to_collection' => $payload['belongs_to_collection']]
                    : null
            );
        }

        return $movie;
    }

    protected function resolveFromImdb(string $imdbId): array
    {
        $imdbDetails = $this->imdb->getMovieDetails($imdbId);
        $tmdbDetails = [];

        if (! empty($imdbDetails['tmdb_id'])) {
            $tmdbDetails = $this->tmdb->getMovieDetails((int) $imdbDetails['tmdb_id']);
        } elseif ($this->tmdb->hasApiKey()) {
            $found = $this->tmdb->findByImdbId($imdbId);

            if ($found) {
                $tmdbDetails = $this->tmdb->getMovieDetails((int) $found['id']);
            }
        }

        return $this->merge($tmdbDetails, $imdbDetails);
    }

    protected function resolveFromTmdb(string $tmdbId): array
    {
        $tmdbDetails = $this->tmdb->getMovieDetails((int) $tmdbId);
        $imdbDetails = [];

        if (! empty($tmdbDetails['external_ids']['imdb_id'])) {
            $imdbDetails = $this->imdb->getMovieDetails($tmdbDetails['external_ids']['imdb_id']);
        }

        return $this->merge($tmdbDetails, $imdbDetails);
    }

    /**
     * Combina los datos de ambas fuentes priorizando TMDB para lo visual.
     */
    protected function merge(array $tmdb, array $imdb): array
    {
        $payload = [
            'title' => $tmdb['title'] ?? $imdb['title'] ?? null,
            'original_title' => $tmdb['original_title'] ?? $imdb['original_title'] ?? null,
            'synopsis' => $tmdb['overview'] ?? $imdb['synopsis'] ?? null,
            'release_year' => null,
            'duration_minutes' => $tmdb['runtime'] ?? $imdb['duration_minutes'] ?? null,
            'tmdb_id' => isset($tmdb['id']) ? (int) $tmdb['id'] : ($imdb['tmdb_id'] ?? null),
            'imdb_id' => $tmdb['external_ids']['imdb_id'] ?? $imdb['imdb_id'] ?? null,
            'rating_tmdb' => isset($tmdb['vote_average']) ? (float) $tmdb['vote_average'] : null,
            'imdb_rating' => $imdb['rating_imdb'] ?? null,
            'trailer_youtube_id' => $this->pickTrailer($tmdb) ?? $imdb['trailer_youtube_id'] ?? null,
            'genres' => $this->pickGenres($tmdb, $imdb),
            'cast' => $this->pickCast($tmdb, $imdb),
            'directors' => $this->pickDirectors($tmdb, $imdb),
            'poster_url' => $this->tmdb->posterUrl($tmdb['poster_path'] ?? null) ?? $imdb['poster_url'] ?? null,
            'backdrop_url' => ! empty($tmdb['backdrop_path'])
                ? rtrim((string) config('services.tmdb.image_base_url'), '/').'/original'.$tmdb['backdrop_path']
                : ($imdb['backdrop_url'] ?? null),
            'belongs_to_collection' => $tmdb['belongs_to_collection'] ?? null,
        ];

        if (! empty($tmdb['release_date'])) {
            $payload['release_year'] = (int) substr($tmdb['release_date'], 0, 4);
        } elseif (! empty($imdb['release_year'])) {
            $payload['release_year'] = $imdb['release_year'];
        }

        return $payload;
    }

    protected function pickTrailer(array $tmdb): ?string
    {
        $videos = $tmdb['videos']['results'] ?? [];

        foreach ($videos as $video) {
            if (($video['site'] ?? '') === 'YouTube' && ($video['type'] ?? '') === 'Trailer') {
                return $video['key'];
            }
        }

        foreach ($videos as $video) {
            if (($video['site'] ?? '') === 'YouTube') {
                return $video['key'];
            }
        }

        return null;
    }

    protected function pickGenres(array $tmdb, array $imdb): array
    {
        if (! empty($tmdb['genres'])) {
            return collect($tmdb['genres'])->pluck('name')->values()->all();
        }

        return $imdb['genres'] ?? [];
    }

    protected function pickCast(array $tmdb, array $imdb): array
    {
        if (! empty($tmdb['credits']['cast'])) {
            return collect($tmdb['credits']['cast'])->take(12)->map(fn ($member) => [
                'name' => $member['name'],
                'character_name' => $member['character'] ?? null,
                'profile_path' => $member['profile_path'] ?? null,
            ])->values()->all();
        }

        return collect($imdb['cast'] ?? [])->take(12)->map(fn ($name) => [
            'name' => $name,
            'character_name' => null,
            'profile_path' => null,
        ])->values()->all();
    }

    protected function pickDirectors(array $tmdb, array $imdb): array
    {
        if (! empty($tmdb['credits']['crew'])) {
            return collect($tmdb['credits']['crew'])
                ->filter(fn ($member) => ($member['job'] ?? '') === 'Director')
                ->map(fn ($member) => [
                    'name' => $member['name'],
                    'profile_path' => $member['profile_path'] ?? null,
                ])->values()->all();
        }

        return collect($imdb['directors'] ?? [])->map(fn ($name) => [
            'name' => $name,
            'profile_path' => null,
        ])->values()->all();
    }

    protected function downloadPoster(array $payload): ?string
    {
        if (empty($payload['poster_url'])) {
            return null;
        }

        return $this->images->downloadAsWebp($payload['poster_url'], 'movies');
    }

    protected function downloadBackdrop(array $payload): ?string
    {
        if (empty($payload['backdrop_url'])) {
            return null;
        }

        return $this->images->downloadAsWebp($payload['backdrop_url'], 'movies');
    }

    /**
     * Sincroniza el reparto y la dirección de una película ya guardada.
     *
     * @param  array{cast?: array<int, array<string, mixed>>, directors?: array<int, array<string, mixed>>}  $payload
     */
    public function syncCast(Movie $movie, array $payload): void
    {
        $this->syncPeople($movie, $payload);
    }

    protected function syncGenres(Movie $movie, array $genres): void
    {
        $ids = [];

        foreach ($genres as $name) {
            $genre = Genre::firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name]
            );
            $ids[] = $genre->id;
        }

        $movie->genres()->sync($ids);
    }

    protected function syncPeople(Movie $movie, array $payload): void
    {
        $relations = [];

        foreach ($payload['cast'] ?? [] as $member) {
            $person = $this->resolvePerson($member);
            $relations[$person->id] = [
                'role' => 'actor',
                'character_name' => $member['character_name'] ?? null,
            ];
        }

        foreach ($payload['directors'] ?? [] as $member) {
            $person = $this->resolvePerson($member);
            $relations[$person->id] = [
                'role' => 'director',
                'character_name' => null,
            ];
        }

        $movie->people()->sync($relations);
    }

    protected function resolvePerson(array $member): Person
    {
        $person = Person::firstOrCreate(
            ['slug' => Str::slug($member['name'])],
            ['name' => $member['name']]
        );

        if (empty($person->profile_path) && ! empty($member['profile_path'])) {
            $person->profile_path = $this->tmdb->downloadPersonImage($member['profile_path']);
            $person->save();
        }

        return $person;
    }
}
