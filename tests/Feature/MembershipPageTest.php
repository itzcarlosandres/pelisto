<?php

namespace Tests\Feature;

use App\Models\MembershipCode;
use App\Models\User;
use App\Services\MembershipService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MembershipPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_membership_landing_is_public(): void
    {
        $this->get(route('membership.index'))
            ->assertOk()
            ->assertSee('Membresía')
            ->assertSee('Colaborador')
            ->assertSee('Premium');
    }

    public function test_the_membership_landing_has_its_own_seo_metadata_in_production(): void
    {
        $this->app->instance('env', 'production');

        $this->get(route('membership.index'))
            ->assertOk()
            ->assertSee('<title>Membresía — '.config('site.name').'</title>', false)
            ->assertSee('content="index, follow"', false)
            ->assertSee('rel="canonical" href="'.route('membership.index').'"', false);
    }

    public function test_guests_are_redirected_from_the_account_membership_page(): void
    {
        $this->get(route('account.membership'))->assertRedirect(route('login'));
    }

    public function test_a_user_sees_their_membership_status_and_benefits(): void
    {
        $user = User::factory()->create();
        app(MembershipService::class)->grant($user, 'supporter', now()->addDays(30));

        $this->actingAs($user)
            ->get(route('account.membership'))
            ->assertOk()
            ->assertSee('Colaborador')
            ->assertSee('Enlaces de descarga directa')
            ->assertDontSee('$isDefaultTier', false)
            ->assertDontSee('@endphp', false);
    }

    public function test_a_code_can_be_redeemed_from_the_account(): void
    {
        $user = User::factory()->create();
        MembershipCode::create([
            'code' => 'SUPPORTER-2026',
            'tier' => 'supporter',
            'duration_days' => 30,
            'max_uses' => 2,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->post(route('account.membership.redeem'), ['code' => 'supporter-2026'])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertSame('supporter', $user->refresh()->membership_tier);
    }

    public function test_an_invalid_code_shows_a_validation_error(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('account.membership'))
            ->post(route('account.membership.redeem'), ['code' => 'NO-EXISTE'])
            ->assertRedirect(route('account.membership'))
            ->assertSessionHasErrors('code');

        $this->assertSame('free', $user->refresh()->membership_tier);
    }

    public function test_activating_a_membership_shows_a_one_time_welcome_with_confetti(): void
    {
        $user = User::factory()->create();
        MembershipCode::create([
            'code' => 'SUPPORTER-2026',
            'tier' => 'supporter',
            'duration_days' => 30,
            'max_uses' => 2,
            'is_active' => true,
        ]);

        $this->actingAs($user)->post(route('account.membership.redeem'), ['code' => 'SUPPORTER-2026']);

        $this->actingAs($user)
            ->get(route('account.membership'))
            ->assertOk()
            ->assertSee('¡Bienvenido a Colaborador!')
            ->assertSee('membership-confetti', false);

        // La celebración no se repite en la siguiente visita.
        $this->actingAs($user)
            ->get(route('account.membership'))
            ->assertOk()
            ->assertDontSee('¡Bienvenido a Colaborador!');
    }

    public function test_an_approved_membership_payment_is_celebrated_once(): void
    {
        $user = User::factory()->create();
        app(MembershipService::class)->grant($user, 'premium', now()->addMonth(), 'payment', 'Pago #1');

        $this->actingAs($user)
            ->get(route('account.membership'))
            ->assertOk()
            ->assertSee('¡Bienvenido a Premium!')
            ->assertSee('membership-confetti', false);

        $this->actingAs($user)
            ->get(route('account.membership'))
            ->assertOk()
            ->assertDontSee('¡Bienvenido a Premium!');
    }
}
