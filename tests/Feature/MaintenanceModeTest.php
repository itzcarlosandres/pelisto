<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MaintenanceModeTest extends TestCase
{
    use RefreshDatabase;

    public function test_maintenance_mode_blocks_public_visitors_with_503_and_allows_admins(): void
    {
        $site = config('site');
        $site['maintenance_enabled'] = true;
        $site['maintenance_title'] = 'Actualización en curso';
        $site['maintenance_message'] = 'Volvemos en 10 minutos.';
        $site['maintenance_eta'] = '~10 min';

        app(SettingsService::class)->set('site', json_encode($site, JSON_THROW_ON_ERROR));

        $this->get('/')
            ->assertStatus(503)
            ->assertSee('Actualización en curso')
            ->assertSee('Volvemos en 10 minutos.')
            ->assertSee('~10 min');

        $this->getJson('/api/v1/home')
            ->assertOk()
            ->assertJsonPath('maintenance.enabled', true)
            ->assertJsonPath('maintenance.title', 'Actualización en curso');

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/')
            ->assertOk();
    }
}
