<?php

namespace Tests\Unit;

use App\Services\Scraper\MejortorrentClient;
use App\Services\Scraper\MejortorrentParser;
use App\Services\SettingsService;
use App\Services\Storage\TorrentStorageService;
use App\Services\TorrentParserService;
use Tests\TestCase;

class MejortorrentParserTest extends TestCase
{
    public function test_parses_movie_cards(): void
    {
        $parser = new MejortorrentParser;

        $sampleHtml = '
            <div class="card">
                <a href="/pelicula/31202/Nightborn">
                    <img src="//images.weserv.nl/?output=webp&w=120&h=165&url=doncdn.com/imagenes/peliculas/Nightborn-[BluRay-1080p]-[DonTorrent]-[3UKC].webp" alt="Nightborn">
                </a>
            </div>
            <div class="card">
                <a href="/pelicula/31203/Gladiator-II">
                    <img src="//images.weserv.nl/?output=webp&w=120&h=165&url=doncdn.com/imagenes/peliculas/Gladiator-II-[4K]-[DonTorrent].webp" alt="Gladiator II">
                </a>
            </div>
        ';

        $cards = $parser->parseMovieCards($sampleHtml, 'https://dontorrent.tips');

        $this->assertCount(2, $cards);
        $this->assertEquals(31202, $cards[0]['id']);
        $this->assertEquals('Nightborn', $cards[0]['title']);
        $this->assertEquals('1080p', $cards[0]['quality']);
        $this->assertEquals('https://dontorrent.tips/pelicula/31202/Nightborn', $cards[0]['url']);

        $this->assertEquals(31203, $cards[1]['id']);
        $this->assertEquals('Gladiator II', $cards[1]['title']);
        $this->assertEquals('2160p 4K', $cards[1]['quality']);
    }

    public function test_parses_movie_detail(): void
    {
        $parser = new MejortorrentParser;

        $sampleHtml = '
            <div data-content-id="31202" data-tabla="peliculas">
                <h1 class="descargarTitulo">Nightborn</h1>
                <b class="bold">Año:</b> <a>2024</a>
                <meta property="og:image" content="https://doncdn.com/imagenes/peliculas/Nightborn-[BluRay-1080p].jpg" />
                <b class="bold">Descripción:</b> Una familia viaja a una cabaña remota en el bosque...
            </div>
        ';

        $detail = $parser->parseMovieDetail($sampleHtml, 'https://dontorrent.tips/pelicula/31202/Nightborn');

        $this->assertNotNull($detail);
        $this->assertEquals(31202, $detail['content_id']);
        $this->assertEquals('Nightborn', $detail['title']);
        $this->assertEquals(2024, $detail['year']);
        $this->assertEquals('1080p', $detail['quality']);
        $this->assertStringContainsString('cabaña remota', $detail['synopsis']);
    }

    public function test_parses_series_detail_and_episodes(): void
    {
        $parser = new MejortorrentParser;

        $sampleHtml = '
            <div>
                <h2 class="descargarTitulo">Severance</h2>
                <b class="bold">Formato:</b> HDTV
                <b class="bold">Descripción:</b> Mark lidera un equipo de empleados...
                <table>
                    <tr>
                        <td>1x01</td>
                        <td><button class="protected-download" data-content-id="5501">Descargar</button></td>
                        <td>2024-02-18</td>
                    </tr>
                    <tr>
                        <td>1x02</td>
                        <td><button class="protected-download" data-content-id="5502">Descargar</button></td>
                        <td>2024-02-25</td>
                    </tr>
                </table>
            </div>
        ';

        $detail = $parser->parseSeriesDetail($sampleHtml, 'https://dontorrent.tips/serie/123/Severance');

        $this->assertNotNull($detail);
        $this->assertEquals('Severance', $detail['title']);
        $this->assertEquals('HDTV', $detail['format']);
        $this->assertCount(2, $detail['episodes']);

        $this->assertEquals('1x01', $detail['episodes'][0]['code']);
        $this->assertEquals(1, $detail['episodes'][0]['season_number']);
        $this->assertEquals(1, $detail['episodes'][0]['episode_number']);
        $this->assertEquals(5501, $detail['episodes'][0]['content_id']);
        $this->assertEquals('2024-02-18', $detail['episodes'][0]['date']);

        $this->assertEquals('1x02', $detail['episodes'][1]['code']);
        $this->assertEquals(1, $detail['episodes'][1]['season_number']);
        $this->assertEquals(2, $detail['episodes'][1]['episode_number']);
        $this->assertEquals(5502, $detail['episodes'][1]['content_id']);
    }

    public function test_solves_pow_challenge(): void
    {
        $client = new MejortorrentClient(app(SettingsService::class));

        // Un reto artificial simple
        $challenge = 'test_challenge_abc_123';
        $nonce = $client->solvePoW($challenge, 3);

        $hash = hash('sha256', $challenge.$nonce);
        $this->assertStringStartsWith('000', $hash);
    }

    public function test_generates_branded_torrent_filename(): void
    {
        $storage = new TorrentStorageService(app(TorrentParserService::class));

        $filename1 = $storage->generateBrandedFilename('Gladiator II', '1080p', 'https://dontorrent.tips/descargar/Gladiator_II_[1080p]_[dontorrent].torrent');
        $this->assertStringStartsWith('PeliculasTorrent_', $filename1);
        $this->assertStringEndsWith('.torrent', $filename1);
        $this->assertStringNotContainsString('dontorrent', strtolower($filename1));

        $filename2 = $storage->generateBrandedFilename('Severance - 1x01', 'HDTV');
        $this->assertStringStartsWith('PeliculasTorrent_', $filename2);
        $this->assertStringEndsWith('.torrent', $filename2);
    }

    public function test_card_image_urls_follow_the_configured_domain(): void
    {
        $parser = new MejortorrentParser;

        $sampleHtml = '
            <div class="card">
                <a href="/pelicula/31202/Nightborn">
                    <img src="https://dontorrent.bargains/imagenes/peliculas/Nightborn-[BluRay-1080p].webp" alt="Nightborn">
                </a>
            </div>
        ';

        $cards = $parser->parseMovieCards($sampleHtml, 'https://www48.mejortorrent.eu/inicio');

        $this->assertCount(1, $cards);
        $this->assertEquals('https://www48.mejortorrent.eu/imagenes/peliculas/Nightborn-[BluRay-1080p].webp', $cards[0]['image_url']);
        $this->assertEquals('1080p', $cards[0]['quality']);
    }

    public function test_stable_image_hosts_are_not_rewritten(): void
    {
        $parser = new MejortorrentParser;

        $sampleHtml = '
            <div class="card">
                <a href="/pelicula/31202/Nightborn">
                    <img src="//images.weserv.nl/?output=webp&w=120&h=165&url=doncdn.com/imagenes/peliculas/Nightborn.webp" alt="Nightborn">
                </a>
            </div>
        ';

        $cards = $parser->parseMovieCards($sampleHtml, 'https://www48.mejortorrent.eu');

        $this->assertEquals('https://images.weserv.nl/?output=webp&w=120&h=165&url=doncdn.com/imagenes/peliculas/Nightborn.webp', $cards[0]['image_url']);
    }

    public function test_detail_poster_url_follows_the_configured_domain(): void
    {
        $parser = new MejortorrentParser;

        $sampleHtml = '
            <div data-content-id="31202" data-tabla="peliculas">
                <h1 class="descargarTitulo">Nightborn</h1>
                <b class="bold">Año:</b> <a>2024</a>
                <meta property="og:image" content="https://dontorrent.bargains/imagenes/peliculas/Nightborn.jpg" />
                <b class="bold">Descripción:</b> Una familia viaja a una cabaña remota...
            </div>
        ';

        $detail = $parser->parseMovieDetail($sampleHtml, 'https://www48.mejortorrent.eu/pelicula/31202/Nightborn');

        $this->assertEquals('https://www48.mejortorrent.eu/imagenes/peliculas/Nightborn.jpg', $detail['poster_url']);
    }

    public function test_series_cards_prefer_lazy_loaded_images_over_placeholders(): void
    {
        $parser = new MejortorrentParser;

        $sampleHtml = '
            <div class="serie-card">
                <a href="/serie/123/Severance" data-popover-id="123">
                    <img src="data:image/gif;base64,R0lGODlhAQABAAAAACw="
                         data-src="https://dontorrent.bargains/imagenes/series/Severance-[1080p].webp"
                         alt="Severance">
                </a>
            </div>
        ';

        $series = $parser->parseSeriesCards($sampleHtml, 'https://www48.mejortorrent.eu/inicio');

        $this->assertCount(1, $series);
        $this->assertEquals('https://www48.mejortorrent.eu/imagenes/series/Severance-[1080p].webp', $series[0]['image_url']);
    }

    public function test_movie_cards_accept_lazy_loaded_images(): void
    {
        $parser = new MejortorrentParser;

        $sampleHtml = '
            <a href="/pelicula/31202/Nightborn">
                <img src="data:image/gif;base64,R0lGODlhAQABAAAAACw=" data-lazy-src="https://dontorrent.bargains/imagenes/peliculas/Nightborn-[720p].webp">
            </a>
        ';

        $cards = $parser->parseMovieCards($sampleHtml, 'https://www48.mejortorrent.eu');

        $this->assertCount(1, $cards);
        $this->assertEquals('https://www48.mejortorrent.eu/imagenes/peliculas/Nightborn-[720p].webp', $cards[0]['image_url']);
        $this->assertEquals('720p', $cards[0]['quality']);
    }
}
