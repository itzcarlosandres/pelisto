<?php

namespace Tests\Feature;

use App\Filament\Resources\MembershipCodes\Pages\CreateMembershipCode;
use App\Filament\Resources\MembershipGrants\Pages\CreateMembershipGrant;
use App\Filament\Resources\MembershipGrants\Pages\ListMembershipGrants;
use App\Filament\Resources\MembershipPayments\Pages\ListMembershipPayments;
use App\Models\MembershipPayment;
use App\Models\Movie;
use App\Models\Torrent;
use App\Models\User;
use App\Services\MembershipService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MembershipAdminTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_non_admins_cannot_open_the_membership_resources(): void
    {
        $user = User::factory()->create(['is_admin' => false]);

        $this->actingAs($user)
            ->get('/admin/membership-codes')
            ->assertForbidden();
    }

    public function test_admin_can_create_a_membership_code(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(CreateMembershipCode::class)
            ->fillForm([
                'code' => 'supporter-test',
                'tier' => 'supporter',
                'duration_days' => 30,
                'max_uses' => 3,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('membership_codes', [
            'code' => 'SUPPORTER-TEST',
            'tier' => 'supporter',
            'max_uses' => 3,
        ]);
    }

    public function test_admin_can_grant_a_membership_and_the_user_is_updated(): void
    {
        $user = User::factory()->create();
        $this->actingAs($this->admin);

        Livewire::test(CreateMembershipGrant::class)
            ->fillForm([
                'user_id' => $user->id,
                'tier' => 'premium',
                'starts_at' => now(),
                'ends_at' => now()->addMonth(),
                'source' => 'admin',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame('premium', $user->refresh()->membership_tier);
        $this->assertNotNull($user->membership_expires_at);
    }

    public function test_revoking_a_membership_returns_the_user_to_free(): void
    {
        $user = User::factory()->create();
        app(MembershipService::class)->grant($user, 'supporter', now()->addMonth());
        $grant = $user->membershipGrants()->firstOrFail();
        $this->actingAs($this->admin);

        Livewire::test(ListMembershipGrants::class)
            ->callTableAction('revoke', $grant);

        $this->assertSame('free', $user->refresh()->membership_tier);
    }

    public function test_admin_can_approve_a_payment_and_unlock_member_content(): void
    {
        $user = User::factory()->create();
        $movie = Movie::factory()->create(['status' => 'published']);
        Torrent::factory()->for($movie)->create();
        $payment = MembershipPayment::create([
            'user_id' => $user->id,
            'tier' => 'supporter',
            'plan_key' => 'supporter-1m',
            'amount' => 5,
            'currency' => 'USD',
            'duration_days' => 30,
            'method' => 'transfer',
            'status' => MembershipPayment::STATUS_PENDING,
        ]);
        $this->actingAs($this->admin);

        Livewire::test(ListMembershipPayments::class)
            ->callTableAction('approve', $payment);

        $this->assertSame(MembershipPayment::STATUS_APPROVED, $payment->refresh()->status);
        $this->assertSame('supporter', $user->refresh()->membership_tier);
        $this->assertDatabaseHas('membership_grants', [
            'user_id' => $user->id,
            'source' => 'payment',
            'tier' => 'supporter',
        ]);

        // El desbloqueo es automático: los enlaces aparecen en la siguiente petición.
        $this->actingAs($user)
            ->get(route('downloads.movie', $movie))
            ->assertOk()
            ->assertSee('Abrir magnet', false)
            ->assertDontSee('Descarga para miembros');
    }
}
