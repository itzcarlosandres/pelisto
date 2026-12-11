<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WelcomeScreenTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_shows_standard_home_when_welcome_is_disabled(): void
    {
        Movie::factory()->create(['status' => 'published', 'title' => 'Película Normal']);

        $this->get('/')
            ->assertOk()
            ->assertSee('Película Normal')
            ->assertDontSee('welcome-portal');
    }

    public function test_root_shows_welcome_screen_and_discover_shows_full_home_when_enabled(): void
    {
        Movie::factory()->create(['status' => 'published', 'title' => 'Película Portal']);

        $settings = app(SettingsService::class);
        $site = $settings->site();
        $site['welcome_enabled'] = true;
        $site['welcome_cta_label'] = 'Entrar al catálogo';
        $settings->set('site', json_encode($site));

        $this->get('/')
            ->assertOk()
            ->assertSee('welcome-portal')
            ->assertSee('Película Portal')
            ->assertSee('Entrar al catálogo');

        $this->get('/descubrir')
            ->assertOk()
            ->assertSee('Película Portal')
            ->assertDontSee('welcome-portal');
    }

    public function test_welcome_preview_route_renders_even_when_disabled(): void
    {
        $this->get('/bienvenida')
            ->assertOk()
            ->assertSee('welcome-portal');
    }
}
