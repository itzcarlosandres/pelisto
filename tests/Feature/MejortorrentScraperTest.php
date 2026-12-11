<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Models\Torrent;
use App\Models\User;
use App\Services\Scraper\MejortorrentClient;
use App\Services\Scraper\MejortorrentImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
