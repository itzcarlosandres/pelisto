<?php

namespace Tests\Feature;

use App\Filament\Pages\Settings;
use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MaintenanceModeTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_toggle_maintenance_mode_in_settings_and_guests_see_503(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        Livewire::test(Settings::class)
            ->set('data.maintenance_enabled', true)
            ->set('data.maintenance_title', 'En mantenimiento ahora')
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue((bool) app(SettingsService::class)->site()['maintenance_enabled']);

        auth()->logout();

        $this->get('/')
            ->assertStatus(503)
            ->assertSee('En mantenimiento ahora');
    }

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
