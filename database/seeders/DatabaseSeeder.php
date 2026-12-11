<?php

namespace Database\Seeders;

use App\Models\Movie;
use App\Models\Torrent;
use App\Services\MovieMetadataService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Películas de ejemplo con su identificador de IMDb correspondiente.
     */
    protected array $movies = [
        ['imdb_id' => 'tt1375666', 'torrents' => ['2160p 4K', '1080p', '720p']],
        ['imdb_id' => 'tt0133093', 'torrents' => ['2160p 4K', '1080p']],
        ['imdb_id' => 'tt0816692', 'torrents' => ['2160p 4K', '1080p', '720p']],
        ['imdb_id' => 'tt0468569', 'torrents' => ['1080p', '720p']],
        ['imdb_id' => 'tt0499549', 'torrents' => ['1080p', '720p']],
        ['imdb_id' => 'tt4154796', 'torrents' => ['2160p 4K', '1080p']],
        ['imdb_id' => 'tt7286456', 'torrents' => ['1080p', '720p']],
        ['imdb_id' => 'tt15239678', 'torrents' => ['2160p 4K', '1080p']],
    ];

    public function run(): void
    {
        $metadata = app(MovieMetadataService::class);

        foreach ($this->movies as $entry) {
            $movie = $this->createMovie($metadata, $entry['imdb_id']);

            if (! $movie) {
                continue;
            }

            $this->createTorrents($movie, $entry['torrents']);
        }
    }

    protected function createMovie(MovieMetadataService $metadata, string $imdbId): ?Movie
    {
        $payload = $metadata->prepare('imdb', $imdbId);

        if (empty($payload['title'])) {
            $this->command?->warn("No se pudo obtener metadata de {$imdbId}.");

            return null;
        }

        $movie = Movie::updateOrCreate(
            ['imdb_id' => $imdbId],
            [
                'title' => $payload['title'],
                'original_title' => $payload['original_title'] ?? $payload['title'],
                'slug' => Str::slug($payload['title']).'-'.($payload['release_year'] ?? now()->year),
                'synopsis' => $payload['synopsis'] ?? null,
                'release_year' => $payload['release_year'] ?? null,
                'duration_minutes' => $payload['duration_minutes'] ?? null,
                'tmdb_id' => $payload['tmdb_id'] ?? null,
                'imdb_id' => $imdbId,
                'poster_path' => $payload['poster_path'] ?? null,
                'backdrop_path' => $payload['backdrop_path'] ?? null,
                'trailer_youtube_id' => $payload['trailer_youtube_id'] ?? null,
                'rating_tmdb' => $payload['rating_tmdb'] ?? null,
                'imdb_rating' => $payload['imdb_rating'] ?? null,
                'is_featured' => in_array($imdbId, ['tt1375666', 'tt0816692', 'tt7286456'], true),
                'status' => 'published',
                'views_count' => random_int(100, 5000),
            ]
        );

        $metadata->applyTo($movie, $payload);
        $movie->save();

        return $movie;
    }

    protected function createTorrents(Movie $movie, array $qualities): void
    {
        foreach ($qualities as $quality) {
            Torrent::create([
                'movie_id' => $movie->id,
                'quality' => $quality,
                'codec' => 'x265 HEVC',
                'audio_languages' => ['Latino', 'Castellano', 'Inglés'],
                'subtitles' => ['Español', 'Inglés'],
                'file_size' => $this->fakeFileSize(),
                'magnet_link' => 'magnet:?xt=urn:btih:'.bin2hex(random_bytes(20)).'&dn='.urlencode($movie->title),
                'info_hash' => bin2hex(random_bytes(20)),
                'seeders_count' => random_int(10, 250),
                'leechers_count' => random_int(1, 60),
                'downloads_count' => random_int(0, 1500),
                'is_verified' => true,
            ]);
        }
    }

    protected function fakeFileSize(): string
    {
        return number_format(random_int(15, 90), 1, '.', '').' GB';
    }
}
