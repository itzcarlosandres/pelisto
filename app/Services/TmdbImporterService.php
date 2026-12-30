<?php

namespace App\Services;

use App\Models\Episode;
use App\Models\Genre;
use App\Models\Movie;
use App\Models\Person;
use App\Models\Season;
use App\Models\Series;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TmdbImporterService
{
    public function __construct(
        private readonly TmdbService $tmdb,
        private readonly ImageService $images,
    ) {}

    public function isAvailable(): bool
    {
        return $this->tmdb->hasApiKey();
    }

    /**
     * @return Collection<int, array{id: int, title: string, year: int|null, overview: string|null, poster_url: string|null}>
     */
    public function search(string $type, string $query): Collection
    {
        $this->ensureType($type);

        $results = $type === 'movie' ? $this->tmdb->searchMovies($query) : $this->tmdb->searchTv($query);

        return collect($results)
            ->filter(fn (mixed $result): bool => is_array($result) && isset($result['id']))
            ->take(20)
            ->map(function (array $result) use ($type): array {
                $date = $result[$type === 'movie' ? 'release_date' : 'first_air_date'] ?? null;

                return [
                    'id' => (int) $result['id'],
                    'title' => $result[$type === 'movie' ? 'title' : 'name'] ?? $result[$type === 'movie' ? 'original_title' : 'original_name'] ?? 'Sin título',
                    'year' => $this->yearFromDate($date),
                    'overview' => $result['overview'] ?? null,
                    'poster_url' => $this->tmdb->posterUrl($result['poster_path'] ?? null),
                ];
            })
            ->values();
    }

    /**
     * @return array{type: string, id: int, title: string, year: int|null, synopsis: string|null, poster_url: string|null, existing: Model|null}
     */
    public function preview(string $type, int $tmdbId): array
    {
        $this->ensureType($type);
        $details = $this->details($type, $tmdbId);

        return [
            'type' => $type,
            'id' => $tmdbId,
            'title' => $details[$type === 'movie' ? 'title' : 'name'] ?? $details[$type === 'movie' ? 'original_title' : 'original_name'] ?? 'Sin título',
            'year' => $this->year($details, $type),
            'synopsis' => $details['overview'] ?? null,
            'poster_url' => $this->tmdb->posterUrl($details['poster_path'] ?? null),
            'existing' => $this->existing($type, $tmdbId),
        ];
    }

    /**
     * @return array{record: Movie|Series, existed: bool}
     */
    public function import(string $type, int $tmdbId): array
    {
        $this->ensureType($type);

        if ($existing = $this->existing($type, $tmdbId)) {
            return ['record' => $existing, 'existed' => true];
        }

        $details = $this->details($type, $tmdbId);

        return $type === 'movie'
            ? ['record' => $this->importMovie($details), 'existed' => false]
            : ['record' => $this->importSeries($details), 'existed' => false];
    }

    /** @return array<string, mixed> */
    private function details(string $type, int $tmdbId): array
    {
        if (! $this->tmdb->hasApiKey()) {
            throw ValidationException::withMessages(['tmdb' => 'Configura una API key de TMDB antes de importar.']);
        }

        $details = $type === 'movie' ? $this->tmdb->getMovieDetails($tmdbId) : $this->tmdb->getTvDetails($tmdbId);

        if ((int) ($details['id'] ?? 0) !== $tmdbId) {
            throw ValidationException::withMessages(['tmdb' => 'TMDB no pudo confirmar este título. Vuelve a intentarlo.']);
        }

        return $details;
    }

    private function importMovie(array $details): Movie
    {
        $images = $this->tmdb->downloadImages($details);

        return DB::transaction(function () use ($details, $images): Movie {
            $movie = Movie::create([
                'title' => $details['title'] ?? $details['original_title'] ?? 'Sin título',
                'original_title' => $details['original_title'] ?? null,
                'slug' => $this->slug($details['title'] ?? $details['original_title'] ?? 'pelicula', $this->year($details, 'movie'), (int) $details['id']),
                'synopsis' => $details['overview'] ?? null,
                'release_year' => $this->year($details, 'movie'),
                'duration_minutes' => $details['runtime'] ?? null,
                'tmdb_id' => (int) $details['id'],
                'imdb_id' => $details['external_ids']['imdb_id'] ?? null,
                'poster_path' => $images['poster_path'],
                'backdrop_path' => $images['backdrop_path'],
                'trailer_youtube_id' => $this->trailer($details),
                'rating_tmdb' => $details['vote_average'] ?? null,
                'status' => 'draft',
            ]);

            $this->syncGenres($movie, $details['genres'] ?? []);
            $this->syncMoviePeople($movie, $details);
            app(FranchiseSyncService::class)->syncForMovie($movie, $details);

            return $movie;
        });
    }

    private function importSeries(array $details): Series
    {
        $images = $this->tmdb->downloadTvImages($details);
        $seasons = $this->prepareSeasons((int) $details['id'], $details);

        return DB::transaction(function () use ($details, $images, $seasons): Series {
            $series = Series::create([
                'title' => $details['name'] ?? $details['original_name'] ?? 'Sin título',
                'original_title' => $details['original_name'] ?? null,
                'slug' => $this->slug($details['name'] ?? $details['original_name'] ?? 'serie', $this->year($details, 'series'), (int) $details['id']),
                'synopsis' => $details['overview'] ?? null,
                'first_air_year' => $this->year($details, 'series'),
                'end_year' => $this->yearFromDate($details['last_air_date'] ?? null),
                'status' => 'draft',
                'tmdb_id' => (int) $details['id'],
                'imdb_id' => $details['external_ids']['imdb_id'] ?? null,
                'poster_path' => $images['poster_path'],
                'backdrop_path' => $images['backdrop_path'],
                'trailer_youtube_id' => $this->trailer($details),
                'rating_tmdb' => $details['vote_average'] ?? null,
                'number_of_seasons' => $details['number_of_seasons'] ?? 0,
                'number_of_episodes' => $details['number_of_episodes'] ?? 0,
            ]);

            $this->syncGenres($series, $details['genres'] ?? []);
            $this->syncSeriesPeople($series, $details);
            $this->storeSeasons($series, $seasons);

            return $series;
        });
    }

    /** @return array<int, array<string, mixed>> */
    private function prepareSeasons(int $tmdbId, array $details): array
    {
        return collect($details['seasons'] ?? [])
            ->filter(fn (mixed $season): bool => is_array($season) && isset($season['season_number']))
            ->filter(fn (array $season): bool => (int) $season['season_number'] > 0 || filled($season['episode_count'] ?? null))
            ->map(function (array $season) use ($tmdbId): array {
                $seasonNumber = (int) $season['season_number'];
                $episodes = $this->tmdb->getSeasonDetails($tmdbId, $seasonNumber)['episodes'] ?? [];

                return [
                    'number' => $seasonNumber,
                    'name' => $season['name'] ?? 'Temporada '.$seasonNumber,
                    'overview' => $season['overview'] ?? null,
                    'air_date' => $season['air_date'] ?? null,
                    'episode_count' => $season['episode_count'] ?? count($episodes),
                    'poster_path' => $this->downloadImage($season['poster_path'] ?? null, 'series/seasons'),
                    'episodes' => collect($episodes)->filter(fn (mixed $episode): bool => is_array($episode))->map(fn (array $episode): array => [
                        'number' => (int) ($episode['episode_number'] ?? 0),
                        'name' => $episode['name'] ?? 'Capítulo '.($episode['episode_number'] ?? ''),
                        'overview' => $episode['overview'] ?? null,
                        'air_date' => $episode['air_date'] ?? null,
                        'duration_minutes' => $episode['runtime'] ?? null,
                        'rating_tmdb' => $episode['vote_average'] ?? null,
                        'still_path' => $this->downloadImage($episode['still_path'] ?? null, 'series/episodes'),
                    ])->filter(fn (array $episode): bool => $episode['number'] > 0)->values()->all(),
                ];
            })
            ->values()
            ->all();
    }

    /** @param array<int, array<string, mixed>> $seasons */
    private function storeSeasons(Series $series, array $seasons): void
    {
        foreach ($seasons as $seasonData) {
            $season = Season::create([
                'series_id' => $series->id,
                'season_number' => $seasonData['number'],
                'name' => $seasonData['name'],
                'overview' => $seasonData['overview'],
                'air_date' => $seasonData['air_date'],
                'episode_count' => $seasonData['episode_count'],
                'poster_path' => $seasonData['poster_path'],
            ]);

            foreach ($seasonData['episodes'] as $episodeData) {
                Episode::create([
                    'series_id' => $series->id,
                    'season_id' => $season->id,
                    'episode_number' => $episodeData['number'],
                    'name' => $episodeData['name'],
                    'overview' => $episodeData['overview'],
                    'air_date' => $episodeData['air_date'],
                    'duration_minutes' => $episodeData['duration_minutes'],
                    'rating_tmdb' => $episodeData['rating_tmdb'],
                    'still_path' => $episodeData['still_path'],
                ]);
            }
        }
    }

    /** @param array<int, array<string, mixed>> $genres */
    private function syncGenres(Movie|Series $media, array $genres): void
    {
        $ids = collect($genres)
            ->filter(fn (mixed $genre): bool => is_array($genre) && filled($genre['name'] ?? null))
            ->map(fn (array $genre): int => Genre::firstOrCreate(['slug' => Str::slug($genre['name'])], ['name' => $genre['name']])->id)
            ->all();

        $media->genres()->sync($ids);
    }

    private function syncMoviePeople(Movie $movie, array $details): void
    {
        $relations = [];
        foreach (collect($details['credits']['cast'] ?? [])->take(12) as $person) {
            if (is_array($person) && filled($person['name'] ?? null)) {
                $relations[$this->person($person)->id] = ['role' => 'actor', 'character_name' => $person['character'] ?? null];
            }
        }
        foreach (collect($details['credits']['crew'] ?? [])->where('job', 'Director') as $person) {
            if (is_array($person) && filled($person['name'] ?? null)) {
                $relations[$this->person($person)->id] = ['role' => 'director', 'character_name' => null];
            }
        }
        $movie->people()->sync($relations);
    }

    private function syncSeriesPeople(Series $series, array $details): void
    {
        $relations = [];
        foreach (collect($details['credits']['cast'] ?? [])->take(12) as $person) {
            if (is_array($person) && filled($person['name'] ?? null)) {
                $relations[$this->person($person)->id] = ['role' => 'actor', 'character_name' => $person['character'] ?? null];
            }
        }
        foreach ($details['created_by'] ?? [] as $person) {
            if (is_array($person) && filled($person['name'] ?? null)) {
                $relations[$this->person($person)->id] = ['role' => 'creator', 'character_name' => null];
            }
        }
        $series->people()->sync($relations);
    }

    private function person(array $data): Person
    {
        $person = Person::firstOrCreate(['slug' => Str::slug($data['name'])], ['name' => $data['name']]);
        if (blank($person->profile_path) && filled($data['profile_path'] ?? null)) {
            $person->update(['profile_path' => $this->tmdb->downloadPersonImage($data['profile_path'])]);
        }

        return $person;
    }

    private function existing(string $type, int $tmdbId): ?Model
    {
        return $type === 'movie'
            ? Movie::withTrashed()->where('tmdb_id', $tmdbId)->first()
            : Series::withTrashed()->where('tmdb_id', $tmdbId)->first();
    }

    private function trailer(array $details): ?string
    {
        foreach ($details['videos']['results'] ?? [] as $video) {
            if (($video['site'] ?? null) === 'YouTube' && ($video['type'] ?? null) === 'Trailer') {
                return $video['key'] ?? null;
            }
        }

        return null;
    }

    private function downloadImage(?string $path, string $directory): ?string
    {
        return blank($path) ? null : $this->images->downloadAsWebp(rtrim((string) config('services.tmdb.image_base_url'), '/').'/original/'.ltrim($path, '/'), $directory);
    }

    private function year(array $details, string $type): ?int
    {
        return $this->yearFromDate($details[$type === 'movie' ? 'release_date' : 'first_air_date'] ?? null);
    }

    private function yearFromDate(mixed $date): ?int
    {
        return is_string($date) && strlen($date) >= 4 ? (int) substr($date, 0, 4) : null;
    }

    private function slug(string $title, ?int $year, int $tmdbId): string
    {
        return Str::slug($title).'-'.($year ?? now()->year).'-'.$tmdbId;
    }

    private function ensureType(string $type): void
    {
        if (! in_array($type, ['movie', 'series'], true)) {
            throw ValidationException::withMessages(['type' => 'El tipo de contenido no es válido.']);
        }
    }
}
