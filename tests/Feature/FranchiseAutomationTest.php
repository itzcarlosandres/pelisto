<?php

namespace Tests\Feature;

use App\Models\Franchise;
use App\Models\Movie;
use App\Services\SettingsService;
use App\Services\TmdbImporterService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FranchiseAutomationTest extends TestCase
{
    use RefreshDatabase;

    public function test_tmdb_importer_automatically_creates_and_links_movie_collection(): void
    {
        Cache::flush();
        app(SettingsService::class)->set('tmdb_api_key', 'test-key-123');

        Http::fake([
            'https://api.themoviedb.org/3/movie/671*' => Http::response([
                'id' => 671,
                'title' => 'Harry Potter y la piedra filosofal',
                'original_title' => 'Harry Potter and the Philosopher\'s Stone',
                'overview' => 'Un niño huérfano descubre que es mago.',
                'release_date' => '2001-11-16',
                'runtime' => 152,
                'vote_average' => 7.9,
                'genres' => [],
                'belongs_to_collection' => [
                    'id' => 1241,
                    'name' => 'Harry Potter - Colección',
                    'poster_path' => null,
                    'backdrop_path' => null,
                ],
                'videos' => ['results' => []],
                'credits' => ['cast' => [], 'crew' => []],
                'external_ids' => ['imdb_id' => 'tt0241527'],
            ]),
            'https://api.themoviedb.org/3/movie/672*' => Http::response([
                'id' => 672,
                'title' => 'Harry Potter y la cámara secreta',
                'original_title' => 'Harry Potter and the Chamber of Secrets',
                'overview' => 'Segundo año en Hogwarts.',
                'release_date' => '2002-11-15',
                'runtime' => 161,
                'vote_average' => 7.7,
                'genres' => [],
                'belongs_to_collection' => [
                    'id' => 1241,
                    'name' => 'Harry Potter - Colección',
                    'poster_path' => null,
                    'backdrop_path' => null,
                ],
                'videos' => ['results' => []],
                'credits' => ['cast' => [], 'crew' => []],
                'external_ids' => ['imdb_id' => 'tt0295297'],
            ]),
            'https://api.themoviedb.org/3/collection/1241*' => Http::response([
                'id' => 1241,
                'name' => 'Harry Potter - Colección',
                'overview' => 'La saga completa del joven mago.',
                'poster_path' => null,
                'backdrop_path' => null,
            ]),
        ]);

        $importer = app(TmdbImporterService::class);
        $first = $importer->import('movie', 671)['record'];
        $second = $importer->import('movie', 672)['record'];

        $this->assertDatabaseCount('franchises', 1);

        $franchise = Franchise::query()->where('tmdb_id', 1241)->firstOrFail();
        $this->assertSame('Harry Potter - Colección', $franchise->name);
        $this->assertSame('La saga completa del joven mago.', $franchise->overview);
        $this->assertSame($franchise->id, $first->fresh()->franchise_id);
        $this->assertSame($franchise->id, $second->fresh()->franchise_id);

        $first->update(['status' => 'published']);
        $second->update(['status' => 'published']);

        $this->get('/colecciones')
            ->assertOk()
            ->assertSee('Colecciones y Sagas de Películas Completas', false)
            ->assertSee('Harry Potter - Colección')
            ->assertSee('2 películas');

        $this->get('/colecciones/'.$franchise->slug)
            ->assertOk()
            ->assertSee('Harry Potter - Colección — Saga completa (2 películas)', false)
            ->assertSee('"@type":"CollectionPage"', false)
            ->assertSee('Harry Potter y la piedra filosofal')
            ->assertSee('Harry Potter y la cámara secreta')
            ->assertSee('Parte 1')
            ->assertSee('Parte 2');

        $this->get(route('movie.show', $first))
            ->assertOk()
            ->assertSee('Ver saga completa')
            ->assertSee('Harry Potter y la cámara secreta');

        $pagesSitemap = $this->get(route('seo.sitemap.content', ['section' => 'pages']))
            ->assertOk()
            ->streamedContent();
        $this->assertStringContainsString(route('collections.index'), $pagesSitemap);
        $this->assertStringContainsString(route('collections.show', $franchise->slug), $pagesSitemap);
    }

    public function test_franchises_sync_command_backfills_existing_movies(): void
    {
        Cache::flush();
        app(SettingsService::class)->set('tmdb_api_key', 'test-key-123');

        $movie = Movie::factory()->create([
            'title' => 'John Wick',
            'tmdb_id' => 245891,
            'franchise_id' => null,
            'status' => 'published',
        ]);

        Http::fake([
            'https://api.themoviedb.org/3/movie/245891*' => Http::response([
                'id' => 245891,
                'title' => 'John Wick',
                'belongs_to_collection' => [
                    'id' => 404609,
                    'name' => 'John Wick - Colección',
                ],
            ]),
            'https://api.themoviedb.org/3/collection/404609*' => Http::response([
                'id' => 404609,
                'name' => 'John Wick - Colección',
                'overview' => 'Saga de acción protagonizada por Keanu Reeves.',
            ]),
        ]);

        $this->artisan('franchises:sync')
            ->assertExitCode(0);

        $franchise = Franchise::query()->where('tmdb_id', 404609)->first();
        $this->assertNotNull($franchise);
        $this->assertSame($franchise->id, $movie->fresh()->franchise_id);
    }
}
