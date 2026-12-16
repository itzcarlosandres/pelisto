<?php

namespace Tests\Unit;

use App\Services\Scraper\CinecalidadClient;
use App\Services\Scraper\CinecalidadParser;
use App\Services\SettingsService;
use Tests\TestCase;

class CinecalidadParserTest extends TestCase
{
    public function test_unwraps_ouo_shortener_url_cleanly(): void
    {
        $client = new CinecalidadClient(app(SettingsService::class));

        $wrapped = 'https://ouo.io/qs/1zLfpH0h?s=https://www.cinecalidad.my/protect/ver.php?i=wmB0ZhMrHQ0&title=Clayface%20%282026%29';
        $unwrapped = $client->unwrapShortenerUrl($wrapped);

        $this->assertSame('https://www.cinecalidad.my/protect/ver.php?i=wmB0ZhMrHQ0&title=Clayface%20%282026%29', $unwrapped);
    }

    public function test_parses_cards_detail_and_dual_lat_magnet(): void
    {
        $parser = new CinecalidadParser;

        $catalogHtml = <<<'HTML'
            <a href="https://www.cinecalidad.my/pelicula/mortales-2025-online-descarga/">
                <img src="https://www.cinecalidad.my/wp-content/uploads/2026/12/mortales-2025-4k-220x320.jpg" title="Mortales (2025)" alt="Mortales (2025)">
            </a>
        HTML;

        $cards = $parser->parseMovieCards($catalogHtml);
        $this->assertCount(1, $cards);
        $this->assertSame('Mortales', $cards[0]['title']);
        $this->assertSame(2025, $cards[0]['year']);
        $this->assertSame('2160p 4K', $cards[0]['quality']);

        $detailHtml = <<<'HTML'
            <html>
                <head>
                    <meta property="og:description" content="Sinopsis de prueba">
                    <meta property="og:image" content="https://www.cinecalidad.my/poster.jpg">
                </head>
                <body>
                    <h1>Mortales (2025)</h1>
                    <a href="https://ouo.io/qs/1zLfpH0h?s=https://www.cinecalidad.my/protect/ver.php?i=abc123&title=Mortales%20%282025%29+4K+UHD">4K BitTorrent</a>
                    <a href="https://www.cinecalidad.my/protect/ver.php?i=def456&title=Mortales%20%282025%29">BitTorrent</a>
                </body>
            </html>
        HTML;

        $detail = $parser->parseMovieDetail($detailHtml, 'https://www.cinecalidad.my/pelicula/mortales-2025-online-descarga/');
        $this->assertNotNull($detail);
        $this->assertSame('Mortales', $detail['title']);
        $this->assertSame(2025, $detail['year']);
        $this->assertCount(2, $detail['protect_links']);
        $this->assertSame('2160p 4K', $detail['protect_links'][0]['quality']);
        $this->assertSame('1080p', $detail['protect_links'][1]['quality']);

        $protectHtml = '<input value="magnet:?xt=urn:btih:37ff7ddc8ff92166a721adc9d9cc1b7b052e7b82&dn=Mortales.2025.1080p-dual-lat-cinecalidad.my.mp4">';
        $extracted = $parser->extractMagnetFromProtectHtml($protectHtml);
        $this->assertNotNull($extracted);
        $this->assertSame('37ff7ddc8ff92166a721adc9d9cc1b7b052e7b82', $extracted['info_hash']);
        $this->assertSame(['lat', 'eng'], $extracted['audio_languages']);
    }
}
