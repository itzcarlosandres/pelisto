<?php

namespace Tests\Feature;

use App\Filament\Pages\NetworkSettings;
use App\Filament\Resources\NetworkSites\NetworkSiteResource;
use App\Models\Episode;
use App\Models\Genre;
use App\Models\Movie;
use App\Models\NetworkSite;
use App\Models\Season;
use App\Models\Series;
use App\Models\Torrent;
use App\Models\User;
use App\Services\Network\SatelliteSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NetworkSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_hub_network_endpoints_require_valid_active_token(): void
    {
        $this->getJson('/api/v1/network/ping')->assertStatus(401);

        $token = NetworkSite::generateToken();
        $site = NetworkSite::create([
            'name' => 'Satelite Test',
            'url' => 'https://satelite.test',
            'token_hash' => $token['hash'],
            'token_prefix' => $token['prefix'],
            'filter_type' => 'all',
            'is_active' => true,
        ]);

        $this->withToken($token['plain'])
            ->getJson('/api/v1/network/ping')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('satellite.name', 'Satelite Test');

        $site->update(['is_active' => false]);

        $this->withToken($token['plain'])
            ->getJson('/api/v1/network/feed')
            ->assertStatus(403);
    }

    public function test_hub_feed_filters_by_type_and_language_and_satellite_upserts_cleanly(): void
    {
        $genre = Genre::create(['name' => 'Acción', 'slug' => 'accion']);

        $latMovie = Movie::factory()->create([
            'title' => 'Pelicula LAT',
            'slug' => 'pelicula-lat-2026',
            'release_year' => 2026,
            'tmdb_id' => 991001,
            'status' => 'published',
        ]);
        $latMovie->genres()->attach($genre->id);
        Torrent::create([
            'movie_id' => $latMovie->id,
            'quality' => '1080p',
            'audio_languages' => ['lat'],
            'magnet_link' => 'magnet:?xt=urn:btih:aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa',
            'info_hash' => 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa',
            'is_verified' => true,
        ]);

        $casMovie = Movie::factory()->create([
            'title' => 'Pelicula CAS',
            'slug' => 'pelicula-cas-2026',
            'release_year' => 2026,
            'tmdb_id' => 991002,
            'status' => 'published',
        ]);
        Torrent::create([
            'movie_id' => $casMovie->id,
            'quality' => '1080p',
            'audio_languages' => ['cas'],
            'magnet_link' => 'magnet:?xt=urn:btih:bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb',
            'info_hash' => 'bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb',
            'is_verified' => true,
        ]);

        $series = Series::factory()->create([
            'title' => 'Serie Demo',
            'slug' => 'serie-demo-2026',
            'first_air_year' => 2026,
            'tmdb_id' => 881001,
            'status' => 'published',
        ]);
        $season = Season::create(['series_id' => $series->id, 'season_number' => 1, 'name' => 'Temporada 1']);
        $episode = Episode::create([
            'series_id' => $series->id,
            'season_id' => $season->id,
            'episode_number' => 1,
            'name' => 'Piloto',
        ]);
        Torrent::create([
            'series_id' => $series->id,
            'season_id' => $season->id,
            'episode_id' => $episode->id,
            'quality' => '1080p',
            'audio_languages' => ['lat'],
            'magnet_link' => 'magnet:?xt=urn:btih:cccccccccccccccccccccccccccccccccccccccc',
            'info_hash' => 'cccccccccccccccccccccccccccccccccccccccc',
            'is_verified' => true,
        ]);

        $token = NetworkSite::generateToken();
        NetworkSite::create([
            'name' => 'Satelite LAT',
            'url' => 'https://lat.test',
            'token_hash' => $token['hash'],
            'token_prefix' => $token['prefix'],
            'filter_type' => 'movies',
            'filter_language' => 'lat',
            'is_active' => true,
        ]);

        $response = $this->withToken($token['plain'])
            ->getJson('/api/v1/network/feed')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonCount(1, 'movies')
            ->assertJsonCount(0, 'series')
            ->assertJsonPath('movies.0.title', 'Pelicula LAT');

        $moviePayload = $response->json('movies.0');
        $moviePayload['tmdb_id'] = 991099;
        $moviePayload['slug'] = 'pelicula-lat-copia-2026';
        $moviePayload['torrents'][0]['info_hash'] = 'dddddddddddddddddddddddddddddddddddddddd';
        $moviePayload['torrents'][0]['magnet_link'] = 'magnet:?xt=urn:btih:dddddddddddddddddddddddddddddddddddddddd';

        $syncService = app(SatelliteSyncService::class);
        $synced = $syncService->upsertMovie($moviePayload, $token['plain'], false);

        $this->assertSame('Pelicula LAT', $synced->title);
        $this->assertSame(1, $synced->torrents()->count());
        $this->assertSame(1, $synced->genres()->count());

        // Probar también feed completo (all) incluyendo Series + Temporadas + Episodios
        $allToken = NetworkSite::generateToken();
        NetworkSite::create([
            'name' => 'Satelite All',
            'url' => 'https://all.test',
            'token_hash' => $allToken['hash'],
            'token_prefix' => $allToken['prefix'],
            'filter_type' => 'all',
            'is_active' => true,
        ]);

        $this->withToken($allToken['plain'])
            ->getJson('/api/v1/network/feed')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonCount(1, 'series')
            ->assertJsonPath('series.0.title', 'Serie Demo');
    }

    public function test_only_admins_can_access_network_admin_pages(): void
    {
        $user = User::factory()->create(['is_admin' => false]);
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($user)
            ->get(NetworkSiteResource::getUrl())
            ->assertForbidden();

        $this->actingAs($user)
            ->get(NetworkSettings::getUrl())
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(NetworkSiteResource::getUrl())
            ->assertOk();

        $this->actingAs($admin)
            ->get(NetworkSettings::getUrl())
            ->assertOk();
    }
}
