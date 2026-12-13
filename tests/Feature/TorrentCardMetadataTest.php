<?php

namespace Tests\Feature;

use App\Models\Language;
use App\Models\Movie;
use App\Models\Quality;
use App\Models\Season;
use App\Models\Series;
use App\Models\Torrent;
use App\Services\CardTorrentMetadataService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TorrentCardMetadataTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_best_torrent_is_used_for_movie_card_metadata(): void
    {
        Quality::create(['name' => '1080p', 'slug' => '1080p', 'sort_order' => 2, 'is_active' => true]);
        Quality::create(['name' => '2160p 4K', 'slug' => '2160p-4k', 'sort_order' => 1, 'is_active' => true]);
        $movie = Movie::factory()->create();
        Torrent::factory()->for($movie)->create(['quality' => '1080p', 'file_size' => '2.4 GB', 'audio_languages' => ['eng']]);
        Torrent::factory()->for($movie)->create(['quality' => '2160p 4K', 'file_size' => '9.7 GB', 'audio_languages' => ['lat', 'cas', 'eng', 'otro']]);

        $metadata = app(CardTorrentMetadataService::class)->for(
            $movie->load('torrents'),
            Language::query()->get()->keyBy('code'),
            Quality::query()->pluck('sort_order', 'name')->all(),
        );

        $this->assertSame('2160p 4K', $metadata['quality']);
        $this->assertSame('9.7 GB', $metadata['size']);
        $this->assertSame(['lat', 'cas', 'eng'], $metadata['languages']->pluck('code')->all());
    }

    public function test_series_cards_only_use_a_series_wide_torrent(): void
    {
        Quality::create(['name' => '1080p', 'slug' => '1080p', 'sort_order' => 1, 'is_active' => true]);
        $series = Series::factory()->create();
        $season = Season::create(['series_id' => $series->id, 'season_number' => 1]);
        Torrent::factory()->create(['movie_id' => null, 'series_id' => $series->id, 'season_id' => $season->id, 'episode_id' => null, 'quality' => '1080p']);

        $metadata = app(CardTorrentMetadataService::class)->for(
            $series->load('torrents'),
            Language::query()->get()->keyBy('code'),
            Quality::query()->pluck('sort_order', 'name')->all(),
        );

        $this->assertNull($metadata);
    }

    public function test_it_aggregates_audio_languages_across_all_movie_torrents(): void
    {
        Quality::create(['name' => 'DVDRip', 'slug' => 'dvdrip', 'sort_order' => 1, 'is_active' => true]);
        Quality::create(['name' => '1080p', 'slug' => '1080p', 'sort_order' => 2, 'is_active' => true]);
        $movie = Movie::factory()->create();
        Torrent::factory()->for($movie)->create([
            'quality' => 'DVDRip',
            'file_size' => '983.68 MB',
            'audio_languages' => ['cas'],
        ]);
        Torrent::factory()->for($movie)->create([
            'quality' => '1080p',
            'file_size' => '2.10 GB',
            'audio_languages' => ['lat'],
        ]);

        $metadata = app(CardTorrentMetadataService::class)->for(
            $movie->load('torrents'),
            Language::query()->get()->keyBy('code'),
            Quality::query()->pluck('sort_order', 'name')->all(),
        );

        $this->assertSame('DVDRip', $metadata['quality']);
        $this->assertSame('983.68 MB', $metadata['size']);
        $this->assertSame(['cas', 'lat'], $metadata['languages']->pluck('code')->all());
    }
}
