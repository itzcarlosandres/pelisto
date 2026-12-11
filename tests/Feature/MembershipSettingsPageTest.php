<?php

namespace Tests\Feature;

use App\Filament\Pages\MembershipSettings;
use App\Models\User;
use App\Services\MembershipSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MembershipSettingsPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $this->get('/admin/membership-settings')->assertRedirect('/admin/login');
    }

    public function test_non_admins_cannot_access_the_page(): void
    {
        $user = User::factory()->create(['is_admin' => false]);

        $this->actingAs($user)->get('/admin/membership-settings')->assertForbidden();
    }

    public function test_admins_can_open_the_page(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/admin/membership-settings')
            ->assertOk()
            ->assertSee('Ajustes de membresía')
            ->assertSee('Planes y precios');
    }

    public function test_admins_can_save_the_settings(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $component = Livewire::test(MembershipSettings::class);
        $component->assertFormFieldExists('currency');
        $component->assertFormSet(['currency' => 'USD']);
        $component->set('data.currency', 'EUR')->assertFormSet(['currency' => 'EUR']);
        $component->set('data.currency_symbol', '€')->call('save')->assertHasNoFormErrors();

        $settings = app(MembershipSettingsService::class)->all();
        $this->assertSame('EUR', $settings['currency']);
        $this->assertSame('€', $settings['currency_symbol']);
        $this->assertNotEmpty($settings['plans']);
        $this->assertNotEmpty($settings['payment_methods']);
    }
}
