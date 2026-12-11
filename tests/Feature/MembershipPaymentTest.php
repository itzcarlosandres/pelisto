<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MembershipPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_landing_shows_plan_prices_and_payment_notes(): void
    {
        $this->get(route('membership.index'))
            ->assertOk()
            ->assertSee('Planes')
            ->assertSee('$5.00')
            ->assertSee('Colaborador · 1 mes')
            ->assertSee('Los pagos son manuales');
    }

    public function test_guests_cannot_submit_a_payment_request(): void
    {
        $this->post(route('account.membership.payment.store'), [
            'plan' => 'supporter-1m',
            'method' => 'transfer',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseCount('membership_payments', 0);
    }

    public function test_a_user_can_submit_a_manual_payment_request(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('account.membership.payment.store'), [
                'plan' => 'supporter-1m',
                'method' => 'transfer',
                'reference' => 'TRX-123',
                'note' => 'Pagado el lunes',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('membership_payments', [
            'user_id' => $user->id,
            'tier' => 'supporter',
            'plan_key' => 'supporter-1m',
            'status' => 'pending',
            'reference' => 'TRX-123',
        ]);

        // El pago no activa la membresía por sí solo: la aprueba un administrador.
        $this->assertSame('free', $user->refresh()->membership_tier);
    }

    public function test_an_unknown_plan_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('account.membership.payment.store'), [
                'plan' => 'no-existe',
                'method' => 'transfer',
            ])
            ->assertSessionHasErrors('plan');
    }

    public function test_an_unknown_payment_method_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('account.membership.payment.store'), [
                'plan' => 'supporter-1m',
                'method' => 'no-existe',
            ])
            ->assertSessionHasErrors('method');
    }
}
