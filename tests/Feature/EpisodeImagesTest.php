<?php

namespace Tests\Feature;

use App\Models\Episode;
use App\Models\Series;
use App\Services\ImageService;
use App\Services\ImdbService;
use App\Services\SeriesMetadataService;
use App\Services\TmdbService;
use App\Services\TranslationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\TestCase;

class EpisodeImagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_tmdb_episode_and_season_images_are_downloaded_and_displayed(): void
    {
        Storage::fake('public');
        Http::preventStrayRequests();
        Http::fake([
            'https://image.tmdb.org/t/p/original/*.jpg' => Http::response($this->imageBinary()),
        ]);
        $series = Series::create(['title' => 'Serie de prueba', 'tmdb_id' => 1399]);
        $service = $this->metadataService(true, '/chapter.jpg', '/season.jpg');

        $service->syncSeasonsAndEpisodes($series);

        $episode = $series->episodes()->firstOrFail();
        $season = $series->seasons()->firstOrFail();
        Storage::disk('public')->assertExists([$episode->still_path, $season->poster_path]);
        $this->assertStringStartsWith('series/episodes/', $episode->still_path);
        $this->assertSame(asset('storage/'.$episode->still_path), $episode->still_url);
        $this->assertSame('image/webp', getimagesize(Storage::disk('public')->path($episode->still_path))['mime']);
        Http::assertSentCount(2);
    }

    public function test_imdb_episode_thumbnail_is_stored_locally(): void
    {
        Storage::fake('public');
        Http::preventStrayRequests();
        Http::fake(['https://example.test/chapter.jpg' => Http::response($this->imageBinary())]);
        $series = Series::create(['title' => 'Serie de prueba', 'imdb_id' => 'tt1234567']);

        $this->metadataService(false, 'https://example.test/chapter.jpg')->syncSeasonsAndEpisodes($series);

        $episode = $series->episodes()->firstOrFail();
        Storage::disk('public')->assertExists($episode->still_path);
        $this->assertStringStartsWith('series/episodes/', $episode->still_path);
        $this->assertSame(asset('storage/'.$episode->still_path), $episode->still_url);
        Http::assertSentCount(1);
    }

    public function test_resync_preserves_images_when_download_fails_or_provider_has_no_image(): void
    {
        Storage::fake('public');
        Http::preventStrayRequests();
        Http::fake(['https://image.tmdb.org/t/p/original/*.jpg' => Http::response('', 503)]);
        $series = Series::create(['title' => 'Serie de prueba', 'tmdb_id' => 1399]);
        $season = $series->seasons()->create(['season_number' => 1, 'poster_path' => 'series/seasons/existing.webp']);
        $episode = $season->episodes()->create([
            'series_id' => $series->id, 'episode_number' => 1, 'name' => 'Piloto',
            'still_path' => 'series/episodes/existing.webp',
        ]);

        $this->metadataService(true, '/chapter.jpg', '/season.jpg')->syncSeasonsAndEpisodes($series);
        $this->metadataService(true, null)->syncSeasonsAndEpisodes($series);

        $this->assertSame('series/episodes/existing.webp', $episode->fresh()->still_path);
        $this->assertSame('series/seasons/existing.webp', $season->fresh()->poster_path);
        $this->assertDatabaseCount('episodes', 1);
        Http::assertSentCount(2);
    }

    public function test_legacy_remote_images_and_missing_images_have_valid_urls(): void
    {
        $series = new Series(['backdrop_path' => 'series/backdrop.webp']);
        $episode = new Episode(['still_path' => 'https://example.test/legacy.jpg']);
        $episode->setRelation('series', $series);

        $this->assertSame('https://example.test/legacy.jpg', $episode->still_url);
        $episode->still_path = null;
        $this->assertSame(asset('storage/series/backdrop.webp'), $episode->still_url);
    }

    private function metadataService(bool $fromTmdb, ?string $episodeImage, ?string $seasonImage = null): SeriesMetadataService
    {
        $tmdb = Mockery::mock(TmdbService::class);
        $tmdb->shouldReceive('hasApiKey')->andReturn($fromTmdb);
        $imdb = Mockery::mock(ImdbService::class);
        $translator = Mockery::mock(TranslationService::class);
        $translator->shouldReceive('toSpanish')->andReturn('Piloto');

        if ($fromTmdb) {
            $tmdb->shouldReceive('getTvDetails')->with(1399)->andReturn([
                'seasons' => [['season_number' => 1, 'poster_path' => $seasonImage]],
            ]);
            $tmdb->shouldReceive('getSeasonDetails')->with(1399, 1)->andReturn([
                'episodes' => [['episode_number' => 1, 'name' => 'Pilot', 'still_path' => $episodeImage]],
            ]);
        } else {
            $imdb->shouldReceive('getSeriesDetails')->with('tt1234567')->andReturn([
                'videos' => [['season' => 1, 'episode' => 1, 'name' => 'Pilot', 'thumbnail' => $episodeImage]],
            ]);
        }

        return new SeriesMetadataService($tmdb, $imdb, app(ImageService::class), $translator);
    }

    private function imageBinary(): string
    {
        $image = imagecreatetruecolor(2, 2);
        ob_start();
        imagepng($image);
        imagedestroy($image);

        return ob_get_clean();
    }
}
