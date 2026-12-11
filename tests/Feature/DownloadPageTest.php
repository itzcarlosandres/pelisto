<?php

namespace Tests\Feature;

use App\Filament\Pages\Settings;
use App\Models\Episode;
use App\Models\Movie;
use App\Models\Season;
use App\Models\Series;
use App\Models\Torrent;
use App\Models\User;
use App\Services\MembershipService;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class DownloadPageTest extends TestCase
{
    use RefreshDatabase;

    private function member(): User
    {
        $user = User::factory()->create();
        app(MembershipService::class)->grant($user, 'supporter', now()->addMonth());

        return $user;
    }

    public function test_movie_downloads_open_on_an_internal_page_without_counting_visits(): void
    {
        $this->actingAs($this->member());
        $movie = Movie::factory()->create(['title' => 'Película de prueba']);
        $torrent = Torrent::factory()->for($movie)->create(['quality' => '1080p', 'downloads_count' => 0]);

        $this->get(route('movie.show', $movie))->assertOk()->assertSee(route('downloads.movie', $movie), false)->assertDontSee($torrent->magnet_link);
        $this->get(route('downloads.movie', $movie))->assertOk()->assertSee('Película de prueba')->assertSee('1080p')->assertSee('Abrir magnet')->assertSee('Copiar magnet')->assertSee('noindex, follow')->assertSee($torrent->magnet_link);

        $this->assertSame(0, $torrent->fresh()->downloads_count);
    }

    public function test_empty_download_page_offers_a_way_back(): void
    {
        $movie = Movie::factory()->create();

        $this->get(route('downloads.movie', $movie))->assertOk()->assertSee('Enlaces próximamente')->assertSee(route('movie.show', $movie), false);
    }

    public function test_drafts_are_not_accessible_through_any_download_endpoint(): void
    {
        $this->actingAs($this->member());
        $movie = Movie::factory()->draft()->create();
        $torrent = Torrent::factory()->for($movie)->create(['downloads_count' => 0]);

        $this->get(route('downloads.movie', $movie))->assertNotFound();
        $this->get(route('downloads.file', $torrent))->assertNotFound();
        $this->get(route('series.torrent.download', $torrent))->assertNotFound();
        $this->post(route('torrents.track', $torrent))->assertNotFound();
        $this->post(route('torrents.report', $torrent), ['reason' => 'dead_link'])->assertNotFound();

        $this->assertSame(0, $torrent->fresh()->downloads_count);
        $this->assertDatabaseCount('reports', 0);
    }

    private function series(): array
    {
        $series = Series::create(['title' => 'Serie de prueba', 'slug' => 'serie-prueba', 'status' => 'published', 'first_air_year' => 2024]);
        $season = Season::create(['series_id' => $series->id, 'season_number' => 1, 'name' => 'Temporada 1']);
        $episode = Episode::create(['series_id' => $series->id, 'season_id' => $season->id, 'episode_number' => 2, 'name' => 'Segundo capítulo']);

        return [$series, $season, $episode];
    }

    public function test_episode_and_season_pages_only_show_their_own_links(): void
    {
        $this->actingAs($this->member());
        [$series, $season, $episode] = $this->series();
        $chapter = Torrent::factory()->create(['movie_id' => null, 'series_id' => $series->id, 'season_id' => $season->id, 'episode_id' => $episode->id, 'quality' => '1080p']);
        $pack = Torrent::factory()->create(['movie_id' => null, 'series_id' => $series->id, 'season_id' => $season->id, 'quality' => '720p']);

        $this->get(route('downloads.series', ['series' => $series, 'capitulo' => $episode->id]))->assertOk()->assertSee('Capítulo 2')->assertSee('Segundo capítulo')->assertSee($chapter->magnet_link)->assertDontSee($pack->magnet_link);
        $this->get(route('downloads.series', ['series' => $series, 'temporada' => $season->id]))->assertOk()->assertSee('Temporada 1 completa')->assertSee($pack->magnet_link)->assertDontSee($chapter->magnet_link);
        $this->get(route('series.show', $series))->assertOk()->assertSee(route('downloads.series', ['series' => $series, 'capitulo' => $episode->id]), false)->assertDontSee($chapter->magnet_link);
    }

    public function test_episode_from_another_series_is_not_accessible(): void
    {
        [$series, $season, $episode] = $this->series();
        $other = Series::create(['title' => 'Otra serie', 'slug' => 'otra-serie', 'status' => 'published']);

        $this->get(route('downloads.series', ['series' => $other, 'capitulo' => $episode->id]))->assertNotFound();
        $this->get(route('downloads.series', ['series' => $other, 'temporada' => $season->id]))->assertNotFound();
    }

    public function test_removed_episode_links_are_hidden_and_cannot_be_downloaded(): void
    {
        $this->actingAs($this->member());
        [$series, $season, $episode] = $this->series();
        $torrent = Torrent::factory()->create(['movie_id' => null, 'series_id' => $series->id, 'season_id' => $season->id, 'episode_id' => $episode->id]);
        $episode->delete();

        $this->get(route('downloads.series', $series))->assertOk()->assertDontSee($torrent->magnet_link);
        $this->get(route('downloads.file', $torrent))->assertNotFound();
    }

    #[TestWith(['public', 'movie'])]
    #[TestWith(['local', 'series'])]
    #[TestWith(['public', 'series'])]
    public function test_torrent_files_are_served_from_the_correct_disk_and_counted(string $disk, string $type): void
    {
        $this->actingAs($this->member());
        Storage::fake($disk);
        Storage::disk($disk)->put('torrents/example.torrent', 'torrent-test-content');
        $attributes = ['torrent_file_path' => 'torrents/example.torrent', 'downloads_count' => 0];
        if ($type === 'series') {
            [$series] = $this->series();
            $attributes += ['movie_id' => null, 'series_id' => $series->id];
        }
        $torrent = Torrent::factory()->create($attributes);

        $this->get(route('downloads.file', $torrent))->assertOk()->assertDownload('descarga-'.$torrent->id.'.torrent')->assertStreamedContent('torrent-test-content');

        $this->assertSame(1, $torrent->fresh()->downloads_count);
    }

    #[TestWith(['torrents/missing.torrent'])]
    #[TestWith(['torrents/../../.env'])]
    #[TestWith(['site-assets/private.png'])]
    public function test_missing_and_unsafe_files_do_not_count_as_downloads(string $path): void
    {
        $this->actingAs($this->member());
        Storage::fake('public');
        $torrent = Torrent::factory()->create(['torrent_file_path' => $path, 'downloads_count' => 0]);

        $this->get(route('downloads.file', $torrent))->assertNotFound();

        $this->assertSame(0, $torrent->fresh()->downloads_count);
    }

    public function test_admin_download_settings_apply_and_can_disable_reporting(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $torrent = Torrent::factory()->create(['file_size' => '7.8 GB', 'codec' => 'AV1']);

        Livewire::test(Settings::class)->set('data.downloads_title', 'Elige una descarga')->set('data.downloads_instructions', 'Instrucciones propias.')->set('data.downloads_show_size', false)->set('data.downloads_show_codec', false)->set('data.downloads_allow_reports', false)->call('save')->assertHasNoFormErrors();

        $this->assertSame('Elige una descarga', app(SettingsService::class)->site()['downloads_title']);
        $this->get(route('downloads.movie', $torrent->movie))->assertOk()->assertSee('Elige una descarga')->assertSee('Instrucciones propias.')->assertDontSee('7.8 GB')->assertDontSee('AV1')->assertDontSee('Reportar enlace');
        $this->post(route('torrents.report', $torrent), ['reason' => 'dead_link'])->assertForbidden();
        $this->assertDatabaseCount('reports', 0);
    }

    public function test_invalid_download_text_does_not_save_other_settings(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(Settings::class)->set('data.downloads_title', '')->set('data.name', 'No guardar')->call('save')->assertHasFormErrors(['downloads_title']);

        $this->assertSame(config('site.name'), app(SettingsService::class)->site()['name']);
    }

    #[TestWith(['downloads_show_languages', 'Audio'])]
    #[TestWith(['downloads_show_subtitles', 'Subtítulos'])]
    #[TestWith(['downloads_show_seeders', 'Seeders'])]
    #[TestWith(['downloads_show_verified', 'Verificado'])]
    public function test_optional_download_information_can_be_hidden(string $setting, string $label): void
    {
        $this->actingAs($this->member());
        $torrent = Torrent::factory()->create();
        app(SettingsService::class)->set('site', json_encode([$setting => false]));

        $this->get(route('downloads.movie', $torrent->movie))->assertOk()->assertDontSee($label)->assertSee('Abrir magnet');
    }

    public function test_instructions_can_be_omitted(): void
    {
        $movie = Movie::factory()->create();
        app(SettingsService::class)->set('site', json_encode(['downloads_instructions' => '']));

        $this->get(route('downloads.movie', $movie))->assertOk()->assertDontSee('Antes de descargar');
    }

    public function test_draft_series_cannot_expose_downloads(): void
    {
        $this->actingAs($this->member());
        [$series] = $this->series();
        $torrent = Torrent::factory()->create(['movie_id' => null, 'series_id' => $series->id]);
        $series->update(['status' => 'draft']);

        $this->get(route('downloads.series', $series))->assertNotFound();
        $this->get(route('downloads.file', $torrent))->assertNotFound();
    }

    public function test_download_pages_remain_noindex_in_production(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');
        $movie = Movie::factory()->create();

        $this->get(route('downloads.movie', $movie))->assertOk()->assertSee('<meta name="robots" content="noindex, follow">', false);
    }

    public function test_unsafe_links_and_instructions_are_not_executable(): void
    {
        $this->actingAs($this->member());
        $torrent = Torrent::factory()->create(['magnet_link' => 'javascript:alert(1)']);
        app(SettingsService::class)->set('site', json_encode(['downloads_instructions' => '<script>unsafe()</script>']));

        $this->get(route('downloads.movie', $torrent->movie))->assertOk()->assertDontSee('javascript:alert(1)', false)->assertDontSee('<script>unsafe()</script>', false)->assertSee('&lt;script&gt;unsafe()&lt;/script&gt;', false);
        $this->get(route('series.torrent.download', $torrent))->assertNotFound();
    }

    public function test_public_magnet_tracking_and_reports_still_work(): void
    {
        $torrent = Torrent::factory()->create(['downloads_count' => 0]);

        $this->post(route('torrents.track', $torrent))->assertOk()->assertJson(['ok' => true, 'downloads' => 1]);
        $this->post(route('torrents.report', $torrent), ['reason' => 'dead_link', 'comment' => 'No conecta'])->assertOk()->assertJson(['ok' => true]);

        $this->assertDatabaseHas('reports', ['torrent_id' => $torrent->id, 'reason' => 'dead_link', 'comment' => 'No conecta']);
    }
}
