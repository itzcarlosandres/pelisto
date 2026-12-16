<?php

namespace Tests\Feature\Api\V1;

use App\Models\Genre;
use App\Models\Movie;
use App\Models\Series;
use App\Models\Torrent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LauncherApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_launcher_home_and_catalog_endpoints_return_published_media(): void
    {
        $genre = Genre::create(['name' => 'Acción', 'slug' => 'accion']);
        $movie = Movie::factory()->create([
            'title' => 'Horizonte Estelar',
            'status' => 'published',
            'is_featured' => true,
        ]);
        $movie->genres()->attach($genre);
        Torrent::factory()->for($movie)->create(['quality' => '1080p', 'is_verified' => true]);

        $series = Series::factory()->create([
            'title' => 'Crónicas Nocturnas',
            'status' => 'published',
        ]);

        $this->getJson('/api/v1/home')
            ->assertOk()
            ->assertJsonPath('hero.0.title', 'Horizonte Estelar')
            ->assertJsonPath('recent_movies.0.title', 'Horizonte Estelar')
            ->assertJsonPath('recent_series.0.title', 'Crónicas Nocturnas')
            ->assertJsonPath('counts.movies', 1)
            ->assertJsonPath('counts.series', 1);

        $this->getJson('/api/v1/catalog?q=Horizonte')
            ->assertOk()
            ->assertJsonCount(1, 'items')
            ->assertJsonPath('items.0.slug', $movie->slug);

        $this->getJson('/api/v1/movies/'.$movie->slug)
            ->assertOk()
            ->assertJsonPath('media.title', 'Horizonte Estelar')
            ->assertJsonCount(1, 'media.torrents');
    }

    public function test_launcher_auth_library_and_quota_consume_flow(): void
    {
        $user = User::factory()->create([
            'email' => 'launcher@pelismaraton.cv',
            'password' => bcrypt('secret1234'),
            'membership_tier' => 'free',
            'free_downloads_used' => 0,
        ]);

        $movie = Movie::factory()->create(['status' => 'published']);
        $torrent = Torrent::factory()->for($movie)->create([
            'magnet_link' => 'magnet:?xt=urn:btih:0123456789abcdef0123456789abcdef01234567',
            'is_verified' => true,
        ]);

        $login = $this->postJson('/api/v1/auth/login', [
            'email' => 'launcher@pelismaraton.cv',
            'password' => 'secret1234',
        ])->assertOk();

        $token = (string) $login->json('token');
        $this->assertNotEmpty($token);

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('user.email', 'launcher@pelismaraton.cv')
            ->assertJsonPath('user.quota.remaining', 5);

        $this->withToken($token)
            ->postJson('/api/v1/account/library/movie/'.$movie->id)
            ->assertOk()
            ->assertJsonPath('saved', true);

        $this->withToken($token)
            ->getJson('/api/v1/account/library')
            ->assertOk()
            ->assertJsonCount(1, 'items');

        $this->withToken($token)
            ->postJson('/api/v1/torrents/'.$torrent->id.'/consume')
            ->assertOk()
            ->assertJsonPath('quota.used', 1)
            ->assertJsonPath('quota.remaining', 4);
    }

    public function test_launcher_latest_releases_endpoint_filters_by_since(): void
    {
        $oldMovie = Movie::factory()->create([
            'title' => 'Película Antigua',
            'status' => 'published',
            'updated_at' => now()->subHours(5),
        ]);

        $newMovie = Movie::factory()->create([
            'title' => 'Estreno Reciente',
            'status' => 'published',
            'updated_at' => now(),
        ]);

        $newSeries = Series::factory()->create([
            'title' => 'Serie Reciente',
            'status' => 'published',
            'updated_at' => now()->addSecond(),
        ]);

        $this->getJson('/api/v1/releases/latest')
            ->assertOk()
            ->assertJsonCount(3, 'items')
            ->assertJsonPath('items.0.title', 'Serie Reciente')
            ->assertJsonPath('items.1.title', 'Estreno Reciente');

        $since = now()->subMinutes(10)->toIso8601String();
        $this->getJson('/api/v1/releases/latest?since='.urlencode($since))
            ->assertOk()
            ->assertJsonCount(2, 'items')
            ->assertJsonMissing(['title' => $oldMovie->title]);
    }

    public function test_launcher_catalog_filters_by_year_and_exposes_version(): void
    {
        Movie::factory()->create([
            'title' => 'Película 2024',
            'release_year' => 2024,
            'status' => 'published',
        ]);

        Movie::factory()->create([
            'title' => 'Película 2020',
            'release_year' => 2020,
            'status' => 'published',
        ]);

        $this->getJson('/api/v1/catalog?type=movies&year=2024')
            ->assertOk()
            ->assertJsonCount(1, 'items')
            ->assertJsonPath('items.0.title', 'Película 2024');

        $this->getJson('/api/v1/launcher/version')
            ->assertOk()
            ->assertJsonStructure(['version', 'download_url', 'notes']);
    }
}
