<?php

namespace Tests\Feature;

use App\Filament\Pages\Settings;
use App\Models\Setting;
use App\Models\User;
use App\Services\SettingsService;
use App\Services\TmdbService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class SettingsPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_admins_can_open_the_settings_page(): void
    {
        $this->get('/admin/settings')
            ->assertOk()
            ->assertSee('Configuración')
            ->assertSee('API key de TMDB')
            ->assertSee('Estado de la conexión');
    }

    public function test_guests_cannot_open_the_settings_page(): void
    {
        auth()->logout();

        $this->get('/admin/settings')->assertRedirect('/admin/login');
    }

    public function test_it_saves_the_tmdb_api_key(): void
    {
        Livewire::test(Settings::class)
            ->set('data.tmdb_api_key', 'clave-de-prueba')
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('settings', ['key' => 'tmdb_api_key']);
        $this->assertSame('clave-de-prueba', app(SettingsService::class)->get('tmdb_api_key'));
    }

    public function test_the_api_key_is_stored_encrypted(): void
    {
        Livewire::test(Settings::class)
            ->set('data.tmdb_api_key', 'clave-secreta')
            ->call('save');

        $raw = Setting::where('key', 'tmdb_api_key')->value('value');

        $this->assertNotSame('clave-secreta', $raw);
        $this->assertStringNotContainsString('clave-secreta', (string) $raw);
    }

    public function test_the_stored_key_takes_priority_over_the_env_variable(): void
    {
        config()->set('services.tmdb.key', 'clave-del-env');

        app(SettingsService::class)->set('tmdb_api_key', 'clave-de-la-base-de-datos');

        $this->assertSame('clave-de-la-base-de-datos', app(TmdbService::class)->apiKey());
    }

    public function test_it_validates_the_api_key_against_tmdb(): void
    {
        Http::fake([
            'api.themoviedb.org/3/configuration*' => Http::response(['images' => ['base_url' => 'https://image.tmdb.org/t/p/']]),
        ]);

        Livewire::test(Settings::class)
            ->set('data.tmdb_api_key', 'clave-valida')
            ->call('testConnection');

        Http::assertSent(fn ($request): bool => str_contains($request->url(), '/3/configuration'));
    }

    public function test_it_reports_an_invalid_api_key(): void
    {
        Http::fake([
            'api.themoviedb.org/3/configuration*' => Http::response([
                'status_code' => 7,
                'status_message' => 'Invalid API key: You must be granted a valid key.',
            ], 401),
        ]);

        $result = app(TmdbService::class)->validateApiKey('clave-invalida');

        $this->assertFalse($result['valid']);
        $this->assertSame('La API key no es válida.', $result['message']);
    }

    public function test_changing_the_key_invalidates_the_tmdb_cache(): void
    {
        Http::fake([
            'api.themoviedb.org/3/movie/*' => Http::response(['id' => 1, 'title' => 'Pelicula']),
        ]);

        app(SettingsService::class)->set('tmdb_api_key', 'clave-antigua');
        app(TmdbService::class)->getMovieDetails(1);

        Http::assertSentCount(1);

        app(SettingsService::class)->set('tmdb_api_key', 'clave-nueva');
        app(TmdbService::class)->getMovieDetails(1);

        // Con una clave distinta la caché no se reutiliza y se vuelve a consultar TMDB.
        Http::assertSentCount(2);
    }

    public function test_clearing_the_key_falls_back_to_the_env_variable(): void
    {
        config()->set('services.tmdb.key', 'clave-del-env');

        app(SettingsService::class)->set('tmdb_api_key', 'clave-temporal');

        Livewire::test(Settings::class)
            ->set('data.tmdb_api_key', '')
            ->call('save');

        $this->assertNull(app(SettingsService::class)->get('tmdb_api_key'));
        $this->assertSame('clave-del-env', app(TmdbService::class)->apiKey());
    }

    public function test_brand_icon_picker_renders_and_supports_switching_styles(): void
    {
        Livewire::test(Settings::class)
            ->set('data.brand_mode', 'icon_text')
            ->assertSee('Elige un icono')
            ->set('brandIconStyle', 'solid')
            ->assertSet('brandIconStyle', 'solid')
            ->assertSee('Elige un icono');
    }
}
