<?php

namespace Tests\Feature;

use App\Models\Episode;
use App\Models\Season;
use App\Models\Series;
use App\Models\Setting;
use App\Models\Torrent;
use App\Services\DeepSeekService;
use App\Services\ImageService;
use App\Services\MediaNormalizer;
use App\Services\MovieMetadataService;
use App\Services\Scraper\MejortorrentClient;
use App\Services\Scraper\MejortorrentImporter;
use App\Services\Scraper\MejortorrentParser;
use App\Services\SeriesMetadataService;
use App\Services\Storage\TorrentStorageService;
use App\Services\TranslationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Mockery;
use Tests\TestCase;

class SeriesMissingEpisodesSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_detects_incomplete_series_and_imports_only_missing_episodes(): void
    {
        Cache::flush();

        $series = Series::create([
            'title' => 'Caldas: El último barco',
            'slug' => 'caldas-el-ultimo-barco',
            'synopsis' => 'Serie de prueba.',
            'status' => 'published',
            'tmdb_id' => 998877,
            'poster_path' => 'series/poster.webp',
            'number_of_seasons' => 1,
            'number_of_episodes' => 3,
        ]);

        $season = Season::create([
            'series_id' => $series->id,
            'season_number' => 1,
            'name' => 'Temporada 1',
        ]);

        foreach ([4, 5, 6] as $epNum) {
            $ep = Episode::create([
                'series_id' => $series->id,
                'season_id' => $season->id,
                'episode_number' => $epNum,
                'name' => "Capítulo 1x0{$epNum}",
            ]);

            Torrent::create([
                'series_id' => $series->id,
                'season_id' => $season->id,
                'episode_id' => $ep->id,
                'quality' => 'HDTV',
                'info_hash' => str_repeat((string) $epNum, 40),
                'magnet_link' => 'magnet:?xt=urn:btih:'.str_repeat((string) $epNum, 40),
                'torrent_file_path' => "torrents/caldas-1x0{$epNum}.torrent",
                'file_size' => '500 MB',
                'file_size_bytes' => 524288000,
                'audio_languages' => ['Castellano'],
                'is_verified' => true,
            ]);
        }

        $sourceUrl = 'https://dontorrent.tips/serie/12345/Caldas-El-ultimo-barco';
        Setting::updateOrCreate(
            ['key' => 'scraper_series_source_urls'],
            ['value' => json_encode([$series->id => [$sourceUrl]])]
        );

        $client = Mockery::mock(MejortorrentClient::class);
        $client->shouldReceive('resetCaptchaFlag')->once();
        $client->shouldReceive('wasCaptchaRequired')->andReturn(false);
        $client->shouldReceive('fetchHtml')->with($sourceUrl, false)->once()->andReturn('<html></html>');
        $client->shouldReceive('requestPowChallenge')->times(3)->andReturn('challenge-abc');
        $client->shouldReceive('solvePoW')->times(3)->andReturn(12345);
        $client->shouldReceive('validatePow')->times(3)->andReturn('https://dontorrent.tips/download/1.torrent');
        $client->shouldReceive('downloadBinary')->times(3)->andReturn(str_repeat('A', 200));

        $parser = Mockery::mock(MejortorrentParser::class);
        $parser->shouldReceive('parseSeriesDetail')->once()->andReturn([
            'title' => 'Caldas: El último barco',
            'synopsis' => 'Serie de prueba.',
            'poster_url' => null,
            'episodes' => [
                ['season_number' => 1, 'episode_number' => 1, 'code' => '1x01', 'date' => '2026-01-01', 'quality' => 'HDTV', 'content_id' => 101, 'tabla' => 'series'],
                ['season_number' => 1, 'episode_number' => 2, 'code' => '1x02', 'date' => '2026-01-02', 'quality' => 'HDTV', 'content_id' => 102, 'tabla' => 'series'],
                ['season_number' => 1, 'episode_number' => 3, 'code' => '1x03', 'date' => '2026-01-03', 'quality' => 'HDTV', 'content_id' => 103, 'tabla' => 'series'],
                ['season_number' => 1, 'episode_number' => 4, 'code' => '1x04', 'date' => '2026-01-04', 'quality' => 'HDTV', 'content_id' => 104, 'tabla' => 'series'],
                ['season_number' => 1, 'episode_number' => 5, 'code' => '1x05', 'date' => '2026-01-05', 'quality' => 'HDTV', 'content_id' => 105, 'tabla' => 'series'],
                ['season_number' => 1, 'episode_number' => 6, 'code' => '1x06', 'date' => '2026-01-06', 'quality' => 'HDTV', 'content_id' => 106, 'tabla' => 'series'],
            ],
        ]);

        $torrentStorage = Mockery::mock(TorrentStorageService::class);
        $seq = 1;
        $torrentStorage->shouldReceive('storeTorrent')->times(3)->andReturnUsing(function () use (&$seq) {
            $hash = str_repeat((string) ($seq++), 40);

            return [
                'path' => "torrents/caldas-{$seq}.torrent",
                'magnet_link' => "magnet:?xt=urn:btih:{$hash}",
                'info_hash' => $hash,
                'file_size' => '510 MB',
                'file_size_bytes' => 534773760,
            ];
        });

        $deepSeek = Mockery::mock(DeepSeekService::class);
        $deepSeek->shouldReceive('shouldAutoEnrich')->andReturn(false);
        $this->app->instance(DeepSeekService::class, $deepSeek);

        $importer = new MejortorrentImporter(
            $client,
            $parser,
            $torrentStorage,
            Mockery::mock(MovieMetadataService::class),
            Mockery::mock(SeriesMetadataService::class),
            Mockery::mock(ImageService::class),
            Mockery::mock(TranslationService::class),
            new MediaNormalizer
        );

        $result = $importer->syncIncompleteSeries(3, true);

        $this->assertSame(1, $result['checked']);
        $this->assertSame(1, $result['updated']);
        $this->assertSame(3, $result['added_episodes']);
        $this->assertSame(1, Series::count());
        $this->assertSame(6, Episode::where('series_id', $series->id)->count());
        $this->assertSame(6, Torrent::where('series_id', $series->id)->count());
        $this->assertSame(6, $series->fresh()->number_of_episodes);
    }

    public function test_discovers_source_url_via_client_search_when_not_stored(): void
    {
        Cache::flush();

        $series = Series::create([
            'title' => 'Caldas: El último barco',
            'slug' => 'caldas-el-ultimo-barco',
            'synopsis' => 'Serie de prueba.',
            'status' => 'published',
            'number_of_seasons' => 1,
            'number_of_episodes' => 1,
        ]);

        $season = Season::create([
            'series_id' => $series->id,
            'season_number' => 1,
            'name' => 'Temporada 1',
        ]);

        Episode::create([
            'series_id' => $series->id,
            'season_id' => $season->id,
            'episode_number' => 1,
            'name' => 'Capítulo 1x01',
        ]);

        $client = Mockery::mock(MejortorrentClient::class);
        $client->shouldReceive('getBaseUrl')->andReturn('https://dontorrent.tips');
        $client->shouldReceive('search')->with('Caldas: El último barco')->once()->andReturn(
            '<a href="/serie/12345/Caldas-El-ultimo-barco">Caldas</a>'
        );

        $importer = new MejortorrentImporter(
            $client,
            new MejortorrentParser,
            Mockery::mock(TorrentStorageService::class),
            Mockery::mock(MovieMetadataService::class),
            Mockery::mock(SeriesMetadataService::class),
            Mockery::mock(ImageService::class),
            Mockery::mock(TranslationService::class),
            new MediaNormalizer
        );

        $found = $importer->findIncompleteSeries(3, false);

        $this->assertCount(1, $found);
        $this->assertSame(['https://dontorrent.tips/serie/12345/Caldas-El-ultimo-barco'], $found[0]['urls']);
    }
}
