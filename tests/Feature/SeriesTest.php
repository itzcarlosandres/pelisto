<?php

namespace Tests\Feature;

use App\Models\Episode;
use App\Models\Genre;
use App\Models\Quality;
use App\Models\Season;
use App\Models\Series;
use App\Models\Torrent;
use App\Models\User;
use App\Services\ImageService;
use App\Services\ImdbService;
use App\Services\SeriesMetadataService;
use App\Services\TmdbService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class SeriesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Genre::firstOrCreate(['slug' => 'drama'], ['name' => 'Drama']);
        Quality::firstOrCreate(['name' => '1080p'], ['resolution' => '1920x1080', 'badge_color' => 'info', 'sort_order' => 1]);
    }

    public function test_series_catalog_page_is_accessible(): void
    {
        $series = Series::create([
            'title' => 'Breaking Bad',
            'slug' => 'breaking-bad-2008',
            'first_air_year' => 2008,
            'status' => 'published',
            'number_of_seasons' => 5,
        ]);

        $response = $this->get('/series');

        $response->assertOk();
        $response->assertSee('Breaking Bad');
        $response->assertSee('5 Temp');
    }

    public function test_series_detail_page_is_accessible_with_seasons_and_episodes(): void
    {
        $series = Series::create([
            'title' => 'Stranger Things',
            'slug' => 'stranger-things-2016',
            'first_air_year' => 2016,
            'status' => 'published',
            'number_of_seasons' => 4,
        ]);

        $season = Season::create([
            'series_id' => $series->id,
            'season_number' => 1,
            'name' => 'Temporada 1',
        ]);

        $episode = Episode::create([
            'series_id' => $series->id,
            'season_id' => $season->id,
            'episode_number' => 1,
            'name' => 'Capítulo Uno: La desaparición de Will Byers',
            'duration_minutes' => 48,
        ]);

        $torrent = Torrent::create([
            'series_id' => $series->id,
            'season_id' => $season->id,
            'episode_id' => $episode->id,
            'quality' => '1080p',
            'file_size' => '1.2 GB',
        ]);

        $response = $this->get('/serie/stranger-things-2016');

        $response->assertOk();
        $response->assertSee('Stranger Things');
        $response->assertSee('Temporada 1');
        $response->assertSee('La desaparición de Will Byers');
        $response->assertSee('1080p');
    }

    public function test_public_season_and_episode_pages_have_stable_urls(): void
    {
        $series = Series::create(['title' => 'Serie indexable', 'slug' => 'serie-indexable-2026', 'status' => 'published']);
        $season = Season::create(['series_id' => $series->id, 'season_number' => 1, 'name' => 'Temporada uno']);
        $episode = Episode::create(['series_id' => $series->id, 'season_id' => $season->id, 'episode_number' => 1, 'name' => 'El comienzo']);

        $this->get(route('series.seasons.show', ['series' => $series, 'season' => $season->season_number]))
            ->assertOk()
            ->assertSee('Temporada uno');
        $this->get(route('series.episodes.show', ['series' => $series, 'season' => $season->season_number, 'episode' => $episode->episode_number]))
            ->assertOk()
            ->assertSee('El comienzo');
    }

    public function test_series_metadata_service_syncs_seasons_and_episodes(): void
    {
        $tmdbMock = Mockery::mock(TmdbService::class);
        $imdbMock = Mockery::mock(ImdbService::class);
        $imageMock = Mockery::mock(ImageService::class);

        $tmdbMock->shouldReceive('hasApiKey')->andReturn(true);
        $tmdbMock->shouldReceive('getTvDetails')->with(1399)->andReturn([
            'id' => 1399,
            'name' => 'Game of Thrones',
            'seasons' => [
                [
                    'season_number' => 1,
                    'name' => 'Season 1',
                    'overview' => 'Trouble is brewing in the Seven Kingdoms.',
                    'episode_count' => 1,
                    'air_date' => '2011-04-17',
                ],
            ],
        ]);

        $tmdbMock->shouldReceive('getSeasonDetails')->with(1399, 1)->andReturn([
            'episodes' => [
                [
                    'episode_number' => 1,
                    'name' => 'Winter Is Coming',
                    'overview' => 'Ned Stark is torn by his allegiance.',
                    'runtime' => 62,
                    'vote_average' => 8.8,
                    'air_date' => '2011-04-17',
                ],
            ],
        ]);

        $service = new SeriesMetadataService($tmdbMock, $imdbMock, $imageMock);

        $series = Series::create([
            'title' => 'Game of Thrones',
            'slug' => 'game-of-thrones-2011',
            'tmdb_id' => 1399,
            'first_air_year' => 2011,
            'status' => 'published',
        ]);

        $service->syncSeasonsAndEpisodes($series, true);

        $this->assertDatabaseHas('seasons', [
            'series_id' => $series->id,
            'season_number' => 1,
            'name' => 'Temporada 1',
        ]);

        $this->assertDatabaseHas('episodes', [
            'series_id' => $series->id,
            'episode_number' => 1,
            'name' => 'Se acerca el invierno',
        ]);
    }

    public function test_admin_series_resource_is_configured(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin);

        $response = $this->get('/admin/series');
        $response->assertOk();
    }
}
