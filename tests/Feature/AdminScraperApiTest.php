<?php

namespace Tests\Feature;

use App\Jobs\ImportMovieJob;
use App\Jobs\ImportSeriesJob;
use App\Jobs\SyncMoviesJob;
use App\Models\Movie;
use App\Models\User;
use App\Services\Scraper\ImportTracker;
use App\Services\Scraper\MejortorrentImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use RuntimeException;
use Tests\TestCase;

class AdminScraperApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_rejected_from_the_scraper_api(): void
    {
        $this->getJson('/admin/api/mejortorrent/settings')->assertUnauthorized();
    }

    public function test_regular_users_cannot_read_scraper_settings(): void
    {
        $user = User::factory()->create(['is_admin' => false]);

        $this->actingAs($user)
            ->getJson('/admin/api/mejortorrent/settings')
            ->assertForbidden();
    }

    public function test_regular_users_cannot_trigger_imports(): void
    {
        Queue::fake();
        $user = User::factory()->create(['is_admin' => false]);

        $this->actingAs($user)
            ->postJson('/admin/api/mejortorrent/import-movie', ['url' => 'https://dontorrent.tips/pelicula/1/prueba'])
            ->assertForbidden();

        Queue::assertNothingPushed();
    }

    public function test_regular_users_cannot_change_scraper_settings(): void
    {
        $user = User::factory()->create(['is_admin' => false]);

        $this->actingAs($user)
            ->postJson('/admin/api/mejortorrent/settings', ['mejortorrent_base_url' => 'https://ejemplo.test'])
            ->assertForbidden();

        $this->assertDatabaseMissing('settings', ['key' => 'mejortorrent_base_url']);
    }

    public function test_admins_can_read_scraper_settings(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->getJson('/admin/api/mejortorrent/settings')
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_importing_a_movie_only_enqueues_the_job(): void
    {
        Queue::fake();
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)
            ->postJson('/admin/api/mejortorrent/import-movie', ['url' => 'https://dontorrent.tips/pelicula/1/prueba'])
            ->assertOk()
            ->assertJsonPath('queued', true);

        Queue::assertPushed(ImportMovieJob::class);
        $this->assertNotEmpty($response->json('tracking_id'));
    }

    public function test_importing_a_series_only_enqueues_the_job(): void
    {
        Queue::fake();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->postJson('/admin/api/mejortorrent/import-series', ['url' => 'https://dontorrent.tips/serie/1/prueba'])
            ->assertOk()
            ->assertJsonPath('queued', true);

        Queue::assertPushed(ImportSeriesJob::class);
    }

    public function test_batch_sync_only_enqueues_the_job(): void
    {
        Queue::fake();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->postJson('/admin/api/mejortorrent/sync-movies', ['limit' => 3])
            ->assertOk()
            ->assertJsonPath('queued', true);

        Queue::assertPushed(SyncMoviesJob::class);
    }

    public function test_the_import_status_can_be_polled(): void
    {
        Queue::fake();
        $admin = User::factory()->admin()->create();

        $trackingId = $this->actingAs($admin)
            ->postJson('/admin/api/mejortorrent/import-movie', ['url' => 'https://dontorrent.tips/pelicula/1/prueba'])
            ->json('tracking_id');

        $this->actingAs($admin)
            ->getJson('/admin/api/mejortorrent/import-status/'.$trackingId)
            ->assertOk()
            ->assertJsonPath('status.status', ImportTracker::STATUS_QUEUED);
    }

    public function test_an_invalid_url_is_rejected(): void
    {
        Queue::fake();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->postJson('/admin/api/mejortorrent/import-movie', ['url' => 'no-es-una-url'])
            ->assertStatus(422);

        Queue::assertNothingPushed();
    }

    public function test_an_unknown_import_status_returns_not_found(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->getJson('/admin/api/mejortorrent/import-status/inexistente')
            ->assertNotFound();
    }

    public function test_the_movie_import_job_records_its_result(): void
    {
        $movie = Movie::factory()->create(['title' => 'Interstellar']);
        $importer = $this->createMock(MejortorrentImporter::class);
        $importer->method('importMovieByUrl')->willReturn($movie);
        $tracker = new ImportTracker;
        $tracker->queue('job-1', 'movie', 'https://dontorrent.tips/pelicula/1/Interstellar');

        (new ImportMovieJob('https://dontorrent.tips/pelicula/1/Interstellar', 'job-1', false))->handle($importer, $tracker);

        $status = $tracker->status('job-1');
        $this->assertSame(ImportTracker::STATUS_COMPLETED, $status['status']);
        $this->assertSame('Interstellar', $status['result']['title']);
        $this->assertSame($movie->id, $status['result']['id']);
    }

    public function test_the_movie_import_job_records_failures(): void
    {
        $importer = $this->createMock(MejortorrentImporter::class);
        $importer->method('importMovieByUrl')->willThrowException(new RuntimeException('Fallo de red'));
        $tracker = new ImportTracker;
        $tracker->queue('job-2', 'movie', 'https://dontorrent.tips/pelicula/2/Error');

        try {
            (new ImportMovieJob('https://dontorrent.tips/pelicula/2/Error', 'job-2', false))->handle($importer, $tracker);
            $this->fail('El job debía relanzar la excepción.');
        } catch (RuntimeException $e) {
            $this->assertSame('Fallo de red', $e->getMessage());
        }

        $status = $tracker->status('job-2');
        $this->assertSame(ImportTracker::STATUS_FAILED, $status['status']);
        $this->assertSame('Fallo de red', $status['message']);
    }
}
