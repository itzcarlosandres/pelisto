<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Models\Setting;
use App\Models\Torrent;
use App\Models\User;
use App\Services\HomeLayoutService;
use App\Services\Scraper\MejortorrentClient;
use App\Services\Scraper\MejortorrentImporter;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MejortorrentScraperTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_scraper_page_or_api(): void
    {
        $response = $this->get('/admin/mejortorrent-scraper');
        $response->assertRedirect('/admin/login');

        $apiRes = $this->getJson('/admin/api/mejortorrent/settings');
        $apiRes->assertUnauthorized();
    }

    public function test_admin_can_access_scraper_page(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get('/admin/mejortorrent-scraper');
        $response->assertOk();
        $response->assertSee('Scraper MejorTorrent');
    }

    public function test_admin_can_read_and_save_scraper_settings(): void
    {
        $admin = User::factory()->admin()->create();

        $getRes = $this->actingAs($admin)->getJson('/admin/api/mejortorrent/settings');
        $getRes->assertOk();
        $getRes->assertJsonStructure(['success', 'settings' => ['mejortorrent_base_url']]);

        $postRes = $this->actingAs($admin)->postJson('/admin/api/mejortorrent/settings', [
            'mejortorrent_base_url' => 'https://dontorrent.tips',
            'flaresolverr_url' => 'http://127.0.0.1:8191',
            'mejortorrent_cf_clearance' => 'test_cf_clearance_value',
            'mejortorrent_cron_enabled' => true,
        ]);

        $postRes->assertOk();
        $postRes->assertJson(['success' => true]);

        $this->assertDatabaseHas('settings', [
            'key' => 'flaresolverr_url',
            'value' => 'http://127.0.0.1:8191',
        ]);
    }

    public function test_import_movie_creates_movie_and_torrent_records(): void
    {
        $sampleHtml = '
            <div data-content-id="31202" data-tabla="peliculas">
                <h1 class="descargarTitulo">Gladiator II</h1>
                <b class="bold">Año:</b> <a>2024</a>
                <b class="bold">Descripción:</b> Años después de presenciar la muerte del héroe Máximo...
            </div>
        ';

        // Fake torrent content bencode válido básico
        $fakeTorrentBinary = 'd8:announce27:http://tracker.example/ann13:announce-listll27:http://tracker.example/ann4:info4:name12:Gladiator_II6:lengthi1048576e12:piece lengthi262144e6:pieces20:12345678901234567890ee';

        $clientMock = $this->createMock(MejortorrentClient::class);
        $clientMock->method('fetchHtml')->willReturn($sampleHtml);
        $clientMock->method('requestPowChallenge')->willReturn('challenge123');
        $clientMock->method('solvePoW')->willReturn(42);
        $clientMock->method('validatePow')->willReturn('https://dontorrent.tips/descargar.php?test=1');
        $clientMock->method('downloadBinary')->willReturn($fakeTorrentBinary);

        $this->app->instance(MejortorrentClient::class, $clientMock);

        $importer = $this->app->make(MejortorrentImporter::class);
        $movie = $importer->importMovieByUrl('https://dontorrent.tips/pelicula/31202/Gladiator-II', false);

        $this->assertInstanceOf(Movie::class, $movie);
        $this->assertEquals('Gladiator II', $movie->title);

        // Verificar que el registro Torrent se creó y se vinculó correctamente a la película
        $this->assertDatabaseHas('torrents', [
            'movie_id' => $movie->id,
            'is_verified' => true,
        ]);

        $torrent = Torrent::where('movie_id', $movie->id)->first();
        $this->assertNotNull($torrent);
        $this->assertNotEmpty($torrent->torrent_file_path);
        $this->assertStringContainsString('PeliculasTorrent_', $torrent->torrent_file_path);
    }

    public function test_artisan_command_is_registered(): void
    {
        $this->artisan('mejortorrent:scrape --help')
            ->assertSuccessful();
    }

    public function test_proxy_and_resilience_settings_are_saved_and_encrypted(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->postJson('/admin/api/mejortorrent/settings', [
            'scraper_proxy_mode' => 'sticky',
            'scraper_proxy_list' => 'http://usuario:clave@127.0.0.1:8080',
            'scraper_request_delay_ms' => 1500,
            'scraper_max_retries' => 4,
        ])->assertOk()->assertJson(['success' => true]);

        $settings = app(SettingsService::class);
        $this->assertSame('sticky', $settings->get('scraper_proxy_mode'));
        $this->assertSame('http://usuario:clave@127.0.0.1:8080', $settings->get('scraper_proxy_list'));
        $this->assertSame('1500', $settings->get('scraper_request_delay_ms'));
        $this->assertSame('4', $settings->get('scraper_max_retries'));

        $raw = (string) DB::table('settings')->where('key', 'scraper_proxy_list')->value('value');
        $this->assertStringNotContainsString('clave', $raw);
    }

    public function test_admin_can_test_the_connection(): void
    {
        $admin = User::factory()->admin()->create();
        app(SettingsService::class)->set('mejortorrent_base_url', 'https://portal.test');
        Http::fake(['portal.test/*' => Http::response('<html>ok</html>', 200)]);

        $this->actingAs($admin)
            ->postJson('/admin/api/mejortorrent/test-connection')
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_catalog_marks_movies_as_imported_by_normalized_slug_and_source_map(): void
    {
        $movieBySlug = Movie::factory()->create([
            'title' => 'Rescate Implacable',
            'original_title' => 'A Working Man',
            'slug' => 'rescate-implacable-2025-a1b2',
            'status' => 'published',
        ]);

        $movieByMap = Movie::factory()->create([
            'title' => 'Título Completamente Distinto',
            'slug' => 'titulo-completamente-distinto-2026',
            'status' => 'published',
        ]);

        Setting::updateOrCreate(
            ['key' => 'scraper_imported_movie_map'],
            ['value' => json_encode([99002 => $movieByMap->id])]
        );

        $importer = app(MejortorrentImporter::class);
        $method = new \ReflectionMethod($importer, 'annotateMovieCards');
        $method->setAccessible(true);

        $annotated = $method->invoke($importer, [
            [
                'id' => 99001,
                'title' => 'Rescate Implacable 4k',
                'url' => 'https://portal.test/pelicula/99001/Rescate-Implacable-4K',
                'image_url' => '',
                'quality' => '2160p 4K',
                'slug' => 'rescate-implacable-4k',
            ],
            [
                'id' => 99002,
                'title' => 'Nombre Original En Portal',
                'url' => 'https://portal.test/pelicula/99002/Nombre-Original-En-Portal',
                'image_url' => '',
                'quality' => '1080p',
                'slug' => 'nombre-original-en-portal',
            ],
            [
                'id' => 99003,
                'title' => 'Pelicula Nueva Sin Importar',
                'url' => 'https://portal.test/pelicula/99003/Pelicula-Nueva-Sin-Importar',
                'image_url' => '',
                'quality' => '1080p',
                'slug' => 'pelicula-nueva-sin-importar',
            ],
        ]);

        $this->assertTrue($annotated[0]['is_imported']);
        $this->assertSame($movieBySlug->id, $annotated[0]['existing_id']);

        $this->assertTrue($annotated[1]['is_imported']);
        $this->assertSame($movieByMap->id, $annotated[1]['existing_id']);

        $this->assertFalse($annotated[2]['is_imported']);
        $this->assertNull($annotated[2]['existing_id']);

        $found = $importer->findExistingBySourceUrl('https://portal.test/pelicula/99002/Nombre-Original-En-Portal', 'movie');
        $this->assertNotNull($found);
        $this->assertSame($movieByMap->id, $found->id);
    }

    public function test_home_slides_and_sections_place_most_recently_updated_movies_first(): void
    {
        $olderCreatedButRecentlyUpdated = Movie::factory()->create([
            'title' => 'Editada Reciente',
            'status' => 'published',
            'backdrop_path' => 'movies/backdrops/recent.webp',
            'is_featured' => false,
            'created_at' => now()->subDays(10),
            'updated_at' => now(),
        ]);

        $newerCreatedNotUpdated = Movie::factory()->create([
            'title' => 'Creada Antes Sin Editar',
            'status' => 'published',
            'backdrop_path' => 'movies/backdrops/older.webp',
            'is_featured' => false,
            'created_at' => now()->subDays(2),
            'updated_at' => now()->subDays(2),
        ]);

        $slides = app(HomeLayoutService::class)->slides();
        $this->assertSame($olderCreatedButRecentlyUpdated->id, $slides->first()->id);
        $this->assertSame($newerCreatedNotUpdated->id, $slides->last()->id);
    }
}
