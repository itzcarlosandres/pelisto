<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Models\Series;
use App\Models\User;
use App\Services\ImageService;
use App\Services\TmdbImporterService;
use App\Services\TmdbService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class TmdbImporterServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_imports_a_movie_from_tmdb_as_a_draft(): void
    {
        $tmdb = Mockery::mock(TmdbService::class);
        $images = Mockery::mock(ImageService::class);
        $tmdb->shouldReceive('hasApiKey')->once()->andReturnTrue();
        $tmdb->shouldReceive('getMovieDetails')->once()->with(27205)->andReturn([
            'id' => 27205,
            'title' => 'Inception',
            'original_title' => 'Inception',
            'overview' => 'Un ladrón que roba secretos corporativos.',
            'release_date' => '2010-07-16',
            'runtime' => 148,
            'vote_average' => 8.4,
            'genres' => [['name' => 'Ciencia ficción']],
            'external_ids' => ['imdb_id' => 'tt1375666'],
            'videos' => ['results' => [['site' => 'YouTube', 'type' => 'Trailer', 'key' => 'abc123']]],
            'credits' => [
                'cast' => [['name' => 'Leonardo DiCaprio', 'character' => 'Cobb']],
                'crew' => [['name' => 'Christopher Nolan', 'job' => 'Director']],
            ],
        ]);
        $tmdb->shouldReceive('downloadImages')->once()->andReturn(['poster_path' => 'movies/inception.webp', 'backdrop_path' => 'movies/inception-backdrop.webp']);

        $result = (new TmdbImporterService($tmdb, $images))->import('movie', 27205);

        $this->assertFalse($result['existed']);
        $this->assertInstanceOf(Movie::class, $result['record']);
        $this->assertDatabaseHas('movies', ['tmdb_id' => 27205, 'status' => 'draft', 'title' => 'Inception']);
        $this->assertDatabaseHas('genres', ['name' => 'Ciencia ficción']);
    }

    public function test_it_imports_a_series_with_its_seasons_and_episodes_as_a_draft(): void
    {
        $tmdb = Mockery::mock(TmdbService::class);
        $images = Mockery::mock(ImageService::class);
        $tmdb->shouldReceive('hasApiKey')->once()->andReturnTrue();
        $tmdb->shouldReceive('getTvDetails')->once()->with(1399)->andReturn([
            'id' => 1399,
            'name' => 'Game of Thrones',
            'overview' => 'Una lucha por el trono.',
            'first_air_date' => '2011-04-17',
            'last_air_date' => '2019-05-19',
            'number_of_seasons' => 1,
            'number_of_episodes' => 1,
            'genres' => [['name' => 'Drama']],
            'credits' => ['cast' => [], 'crew' => []],
            'created_by' => [],
            'seasons' => [['season_number' => 1, 'name' => 'Season 1', 'episode_count' => 1]],
        ]);
        $tmdb->shouldReceive('downloadTvImages')->once()->andReturn(['poster_path' => 'series/got.webp', 'backdrop_path' => 'series/got-backdrop.webp']);
        $tmdb->shouldReceive('getSeasonDetails')->once()->with(1399, 1)->andReturn([
            'episodes' => [['episode_number' => 1, 'name' => 'Winter Is Coming', 'runtime' => 62, 'vote_average' => 8.8]],
        ]);

        $result = (new TmdbImporterService($tmdb, $images))->import('series', 1399);

        $this->assertFalse($result['existed']);
        $this->assertInstanceOf(Series::class, $result['record']);
        $this->assertDatabaseHas('series', ['tmdb_id' => 1399, 'status' => 'draft']);
        $this->assertDatabaseHas('seasons', ['series_id' => $result['record']->id, 'season_number' => 1]);
        $this->assertDatabaseHas('episodes', ['series_id' => $result['record']->id, 'episode_number' => 1]);
    }

    public function test_it_returns_an_existing_title_without_creating_a_duplicate(): void
    {
        $movie = Movie::factory()->create(['tmdb_id' => 27205]);
        $tmdb = Mockery::mock(TmdbService::class);
        $images = Mockery::mock(ImageService::class);

        $result = (new TmdbImporterService($tmdb, $images))->import('movie', 27205);

        $this->assertTrue($result['existed']);
        $this->assertTrue($movie->is($result['record']));
        $this->assertSame(1, Movie::where('tmdb_id', 27205)->count());
    }

    public function test_only_administrators_can_access_the_importer(): void
    {
        $this->get('/admin/tmdb-importer')->assertRedirect('/admin/login');

        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/tmdb-importer')
            ->assertOk()
            ->assertSee('Importa películas y series desde TMDB');
    }
}
