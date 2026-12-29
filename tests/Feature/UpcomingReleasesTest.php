<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Services\SettingsService;
use App\Services\UpcomingReleasesService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class UpcomingReleasesTest extends TestCase
{
    use RefreshDatabase;

    public function test_upcoming_releases_fetches_from_tmdb_and_marks_locally_available_titles(): void
    {
        Cache::flush();
        app(SettingsService::class)->set('tmdb_api_key', 'test-key-123');

        $existingMovie = Movie::factory()->create([
            'title' => 'Estreno Ya Importado',
            'slug' => 'estreno-ya-importado',
            'tmdb_id' => 555001,
            'status' => 'published',
        ]);

        $futureDate = now()->addDays(10)->toDateString();

        Http::fake([
            'https://api.themoviedb.org/3/movie/upcoming*' => Http::response([
                'results' => [
                    [
                        'id' => 555001,
                        'title' => 'Estreno Ya Importado',
                        'poster_path' => '/imported.jpg',
                        'release_date' => $futureDate,
                        'vote_average' => 8.1,
                        'popularity' => 120.5,
                    ],
                    [
                        'id' => 555002,
                        'title' => 'Estreno Futuro',
                        'poster_path' => '/future.jpg',
                        'release_date' => $futureDate,
                        'vote_average' => 7.4,
                        'popularity' => 95.0,
                    ],
                ],
            ]),
            'https://api.themoviedb.org/3/discover/tv*' => Http::response([
                'results' => [
                    [
                        'id' => 777001,
                        'name' => 'Nueva Serie 2027',
                        'poster_path' => '/serie.jpg',
                        'first_air_date' => $futureDate,
                        'vote_average' => 7.9,
                        'popularity' => 88.0,
                    ],
                ],
            ]),
        ]);

        $items = app(UpcomingReleasesService::class)->list(14);

        $this->assertCount(3, $items);

        $imported = $items->firstWhere('tmdb_id', 555001);
        $this->assertTrue($imported['available']);
        $this->assertStringContainsString($existingMovie->slug, $imported['url']);

        $future = $items->firstWhere('tmdb_id', 555002);
        $this->assertFalse($future['available']);
        $this->assertStringContainsString('https://image.tmdb.org/t/p/w342/future.jpg', $future['poster_url']);

        $series = $items->firstWhere('tmdb_id', 777001);
        $this->assertSame('series', $series['type']);
        $this->assertFalse($series['available']);

        $this->get('/proximos-estrenos')
            ->assertOk()
            ->assertSee('Próximos estrenos')
            ->assertSee('Estreno Futuro')
            ->assertSee('site-nav__membership');

        config(['membership.show_membership_nav' => false]);
        $this->get('/proximos-estrenos')
            ->assertOk()
            ->assertDontSee('site-nav__membership');

        config([
            'site.welcome_enabled' => false,
            'site.home_sections' => [
                [
                    'key' => 'upcoming_releases',
                    'title' => 'Próximos estrenos',
                    'type' => 'upcoming_releases',
                    'count' => 7,
                    'enabled' => true,
                ],
            ],
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Próximos estrenos')
            ->assertSee('Estreno Futuro');

        $this->getJson('/api/v1/upcoming?limit=10')
            ->assertOk()
            ->assertJsonCount(3, 'items')
            ->assertJsonPath('items.0.tmdb_id', 555001)
            ->assertJsonPath('items.0.available', true)
            ->assertJsonPath('items.1.tmdb_id', 555002)
            ->assertJsonPath('items.1.available', false);
    }
}
