<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Models\Torrent;
use App\Services\Scraper\CinecalidadImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CinecalidadImporterTest extends TestCase
{
    use RefreshDatabase;

    public function test_importing_latino_from_cinecalidad_keeps_existing_castellano_torrent(): void
    {
        $movie = Movie::factory()->create([
            'title' => 'Mortales',
            'slug' => 'mortales-2025',
            'release_year' => 2025,
            'tmdb_id' => 987654,
            'status' => 'published',
        ]);

        $casTorrent = Torrent::factory()->for($movie)->create([
            'quality' => '1080p',
            'info_hash' => 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa',
            'audio_languages' => ['cas'],
        ]);

        Http::fake([
            'https://www.cinecalidad.my/pelicula/mortales-2025/*' => Http::response(<<<'HTML'
                <html>
                    <head><meta property="og:description" content="Desc"></head>
                    <body>
                        <h1>Mortales (2025)</h1>
                        <a href="https://www.cinecalidad.my/protect/ver.php?i=hd1&title=Mortales%20%282025%29">BitTorrent</a>
                        <a href="https://www.cinecalidad.my/protect/ver.php?i=uhd1&title=Mortales%20%282025%29+4K+UHD">4K BitTorrent</a>
                    </body>
                </html>
            HTML, 200),
            'https://www.cinecalidad.my/protect/ver.php?i=hd1*' => Http::response(
                '<input value="magnet:?xt=urn:btih:bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb&dn=Mortales.2025.1080p-dual-lat.mp4">',
                200
            ),
            'https://www.cinecalidad.my/protect/ver.php?i=uhd1*' => Http::response(
                '<input value="magnet:?xt=urn:btih:cccccccccccccccccccccccccccccccccccccccc&dn=Mortales.2025.2160p-lat.mp4">',
                200
            ),
        ]);

        $result = app(CinecalidadImporter::class)->importMovieByUrl('https://www.cinecalidad.my/pelicula/mortales-2025/', false);

        $this->assertNotNull($result);
        $this->assertSame($movie->id, $result->id);
        $this->assertDatabaseHas('torrents', ['id' => $casTorrent->id, 'movie_id' => $movie->id]);
        $this->assertDatabaseHas('torrents', [
            'movie_id' => $movie->id,
            'quality' => '1080p',
            'info_hash' => 'bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb',
        ]);
        $this->assertDatabaseHas('torrents', [
            'movie_id' => $movie->id,
            'quality' => '2160p 4K',
            'info_hash' => 'cccccccccccccccccccccccccccccccccccccccc',
        ]);
        $this->assertSame(3, $movie->torrents()->count());
    }

    public function test_attach_latino_by_movie_rejects_mismatched_year_and_accepts_matching_year(): void
    {
        $movie2025 = Movie::factory()->create([
            'title' => 'El Mono',
            'slug' => 'el-mono-2025',
            'release_year' => 2025,
            'status' => 'published',
        ]);

        Torrent::factory()->for($movie2025)->create([
            'quality' => '1080p',
            'info_hash' => '1111111111111111111111111111111111111111',
            'audio_languages' => ['cas'],
        ]);

        Http::fake([
            'https://www.cinecalidad.my/?s=*' => Http::response(<<<'HTML'
                <a href="https://www.cinecalidad.my/pelicula/el-mono-2015/">
                    <img src="https://www.cinecalidad.my/poster-2015.jpg" title="El Mono (2015)">
                </a>
                <a href="https://www.cinecalidad.my/pelicula/el-mono-2025/">
                    <img src="https://www.cinecalidad.my/poster-2025.jpg" title="El Mono (2025)">
                </a>
            HTML, 200),
            'https://www.cinecalidad.my/pelicula/el-mono-2025/*' => Http::response(<<<'HTML'
                <html>
                    <body>
                        <h1>El Mono (2025)</h1>
                        <a href="https://www.cinecalidad.my/protect/ver.php?i=mono25&title=El%20Mono%20%282025%29">BitTorrent</a>
                    </body>
                </html>
            HTML, 200),
            'https://www.cinecalidad.my/protect/ver.php?i=mono25*' => Http::response(
                '<input value="magnet:?xt=urn:btih:2222222222222222222222222222222222222222&dn=El.Mono.2025.1080p-lat.mp4">',
                200
            ),
        ]);

        $attached = app(CinecalidadImporter::class)->attachLatinoByMovie($movie2025);

        $this->assertTrue($attached);
        $this->assertDatabaseHas('torrents', [
            'movie_id' => $movie2025->id,
            'info_hash' => '2222222222222222222222222222222222222222',
        ]);
        $this->assertSame(2, $movie2025->torrents()->count());
    }
}
