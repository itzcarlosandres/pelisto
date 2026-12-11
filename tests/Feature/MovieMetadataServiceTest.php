<?php

namespace Tests\Feature;

use App\Services\ImdbService;
use App\Services\MovieMetadataService;
use App\Services\TmdbService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MovieMetadataServiceTest extends TestCase
{
    public function test_it_searches_movies_on_imdb(): void
    {
        Http::fake([
            'v3.sg.media-imdb.com/*' => Http::response([
                'd' => [
                    [
                        'id' => 'tt1375666',
                        'l' => 'Inception',
                        'y' => 2010,
                        'q' => 'feature',
                        'i' => ['imageUrl' => 'https://example.test/poster.jpg'],
                        's' => 'Leonardo DiCaprio',
                    ],
                    [
                        'id' => 'tt9999999',
                        'l' => 'Serie de Television',
                        'q' => 'TV series',
                    ],
                ],
            ]),
        ]);

        $results = app(ImdbService::class)->searchMovies('Inception');

        $this->assertCount(1, $results);
        $this->assertSame('tt1375666', $results[0]['imdb_id']);
        $this->assertSame('Inception', $results[0]['title']);
        $this->assertSame(2010, $results[0]['year']);
    }

    public function test_it_reads_imdb_movie_details(): void
    {
        Http::fake([
            'v3-cinemeta.strem.io/*' => Http::response([
                'meta' => [
                    'imdb_id' => 'tt1375666',
                    'moviedb_id' => 27205,
                    'name' => 'Inception',
                    'description' => 'Un ladrón de ideas.',
                    'year' => 2010,
                    'runtime' => '148 min',
                    'imdbRating' => 8.8,
                    'genres' => ['Action', 'Sci-Fi'],
                    'cast' => ['Leonardo DiCaprio'],
                    'director' => ['Christopher Nolan'],
                    'trailerStreams' => [['title' => 'Inception', 'ytId' => 'cdx31ak4KbQ']],
                    'poster' => 'https://example.test/poster.jpg',
                    'background' => 'https://example.test/backdrop.jpg',
                ],
            ]),
        ]);

        $details = app(ImdbService::class)->getMovieDetails('tt1375666');

        $this->assertSame('Inception', $details['title']);
        $this->assertSame(2010, $details['release_year']);
        $this->assertSame(148, $details['duration_minutes']);
        $this->assertSame(8.8, $details['rating_imdb']);
        $this->assertSame('cdx31ak4KbQ', $details['trailer_youtube_id']);
        $this->assertSame(['Action', 'Sci-Fi'], $details['genres']);
        $this->assertSame(['Christopher Nolan'], $details['directors']);
    }

    public function test_it_merges_tmdb_and_imdb_metadata(): void
    {
        config()->set('services.tmdb.key', 'test-key');

        Http::fake([
            'api.themoviedb.org/3/movie/27205*' => Http::response([
                'id' => 27205,
                'title' => 'Inception',
                'original_title' => 'Inception',
                'overview' => 'Robar ideas es el golpe perfecto.',
                'release_date' => '2010-07-16',
                'runtime' => 148,
                'vote_average' => 8.4,
                'poster_path' => '/poster.jpg',
                'backdrop_path' => '/backdrop.jpg',
                'genres' => [['id' => 1, 'name' => 'Acción']],
                'external_ids' => ['imdb_id' => 'tt1375666'],
                'videos' => ['results' => [['site' => 'YouTube', 'type' => 'Trailer', 'key' => 'abc123']]],
                'credits' => [
                    'cast' => [['name' => 'Leonardo DiCaprio', 'character' => 'Cobb', 'profile_path' => '/p.jpg']],
                    'crew' => [['name' => 'Christopher Nolan', 'job' => 'Director', 'profile_path' => null]],
                ],
            ]),
            'v3-cinemeta.strem.io/*' => Http::response([
                'meta' => [
                    'imdb_id' => 'tt1375666',
                    'name' => 'Inception',
                    'imdbRating' => 8.8,
                    'runtime' => '148 min',
                    'genres' => ['Action', 'Sci-Fi'],
                    'cast' => ['Leonardo DiCaprio'],
                    'director' => ['Christopher Nolan'],
                    'trailerStreams' => [['ytId' => 'cdx31ak4KbQ']],
                ],
            ]),
        ]);

        $payload = app(MovieMetadataService::class)->prepare('tmdb', '27205');

        $this->assertSame('Inception', $payload['title']);
        $this->assertSame(2010, $payload['release_year']);
        $this->assertSame(148, $payload['duration_minutes']);
        $this->assertSame(8.4, $payload['rating_tmdb']);
        $this->assertSame(8.8, $payload['imdb_rating']);
        $this->assertSame('tt1375666', $payload['imdb_id']);
        $this->assertSame('abc123', $payload['trailer_youtube_id']);
        $this->assertSame(['Acción'], $payload['genres']);
        $this->assertSame('Cobb', $payload['cast'][0]['character_name']);
    }

    public function test_tmdb_is_skipped_without_an_api_key(): void
    {
        config()->set('services.tmdb.key', 'your_tmdb_api_key_here');

        $this->assertFalse(app(TmdbService::class)->hasApiKey());
        $this->assertSame([], app(TmdbService::class)->searchMovies('Inception'));
        $this->assertSame([], app(TmdbService::class)->getMovieDetails(27205));
    }
}
