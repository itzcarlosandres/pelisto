<?php

namespace Tests\Feature;

use App\Filament\Widgets\SiteTrafficBreakdownWidget;
use App\Models\SiteVisit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SiteVisitTrackingTest extends TestCase
{
    use RefreshDatabase;

    public function test_tracks_public_visit_with_country_device_and_referrer(): void
    {
        $this->withHeaders([
            'CF-IPCountry' => 'CO',
            'User-Agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 Mobile/15E148',
            'Referer' => 'https://www.google.com/search?q=pelismaraton',
        ])->get('/')->assertOk();

        $this->assertDatabaseHas('site_visits', [
            'country_code' => 'CO',
            'device_type' => 'mobile',
            'source' => 'Google',
        ]);

        $countBeforeAdmin = SiteVisit::count();
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->get('/admin')->assertOk();

        $this->assertSame($countBeforeAdmin, SiteVisit::count());

        Livewire::actingAs($admin)
            ->test(SiteTrafficBreakdownWidget::class)
            ->assertSee('Colombia')
            ->assertSee('Móvil')
            ->assertSee('Google');
    }
}
