<?php

namespace Tests\Unit;

use App\Models\MembershipCode;
use App\Models\User;
use App\Services\MembershipService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MembershipServiceTest extends TestCase
{
    use RefreshDatabase;

    private function service(): MembershipService
    {
        return app(MembershipService::class);
    }

    private function code(array $attributes = []): MembershipCode
    {
        return MembershipCode::create(array_merge([
            'code' => 'SUPPORTER-2026',
            'tier' => 'supporter',
            'duration_days' => 30,
            'max_uses' => 5,
            'uses' => 0,
            'is_active' => true,
        ], $attributes));
    }

    public function test_granting_a_membership_updates_the_user(): void
    {
        $user = User::factory()->create();

        $this->service()->grant($user, 'supporter', now()->addDays(30));
        $user->refresh();

        $this->assertSame('supporter', $user->membership_tier);
        $this->assertNotNull($user->membership_expires_at);
        $this->assertTrue($user->isMember());
        $this->assertTrue($user->hasMembershipBenefit('direct_downloads'));
    }

    public function test_an_expired_membership_reads_as_free(): void
    {
        $user = User::factory()->create([
            'membership_tier' => 'supporter',
            'membership_expires_at' => now()->subDay(),
        ]);

        $this->assertSame('free', $user->membershipTier());
        $this->assertFalse($user->hasMembershipBenefit('direct_downloads'));
    }

    public function test_the_grant_that_lasts_longest_wins(): void
    {
        $user = User::factory()->create();

        $this->service()->grant($user, 'supporter', now()->addDays(10));
        $this->service()->grant($user, 'premium', now()->addDays(20));

        $this->assertSame('premium', $user->refresh()->membership_tier);
    }

    public function test_a_permanent_grant_is_not_shortened_by_temporary_ones(): void
    {
        $user = User::factory()->create();

        $this->service()->grant($user, 'premium');
        $this->service()->grant($user, 'supporter', now()->addYear());

        $user->refresh();
        $this->assertSame('premium', $user->membership_tier);
        $this->assertNull($user->membership_expires_at);
    }

    public function test_revoking_a_membership_returns_the_user_to_free(): void
    {
        $user = User::factory()->create();
        $this->service()->grant($user, 'supporter', now()->addDays(30));

        $ended = $this->service()->revoke($user);

        $this->assertSame(1, $ended);
        $this->assertSame('free', $user->refresh()->membership_tier);
        $this->assertNull($user->membership_expires_at);
    }

    public function test_a_code_can_be_redeemed(): void
    {
        $code = $this->code();
        $user = User::factory()->create();

        $grant = $this->service()->redeem($user, ' supporter-2026 ');

        $this->assertSame('code', $grant->source);
        $this->assertSame($code->code, $grant->reference);
        $this->assertSame(1, $code->fresh()->uses);
        $this->assertSame('supporter', $user->refresh()->membership_tier);
    }

    public function test_an_unknown_code_is_rejected(): void
    {
        $this->expectException(ValidationException::class);

        $this->service()->redeem(User::factory()->create(), 'NO-EXISTE');
    }

    public function test_an_exhausted_code_is_rejected(): void
    {
        $this->code(['uses' => 5, 'max_uses' => 5]);

        $this->expectException(ValidationException::class);

        $this->service()->redeem(User::factory()->create(), 'SUPPORTER-2026');
    }

    public function test_an_inactive_code_is_rejected(): void
    {
        $this->code(['is_active' => false]);

        $this->expectException(ValidationException::class);

        $this->service()->redeem(User::factory()->create(), 'SUPPORTER-2026');
    }

    public function test_an_expired_code_is_rejected(): void
    {
        $this->code(['expires_at' => now()->subDay()]);

        $this->expectException(ValidationException::class);

        $this->service()->redeem(User::factory()->create(), 'SUPPORTER-2026');
    }

    public function test_expiring_memberships_only_affects_expired_users(): void
    {
        $expired = User::factory()->create([
            'membership_tier' => 'supporter',
            'membership_expires_at' => now()->subDay(),
        ]);
        $active = User::factory()->create([
            'membership_tier' => 'premium',
            'membership_expires_at' => now()->addDay(),
        ]);

        $count = $this->service()->expire();

        $this->assertSame(1, $count);
        $this->assertSame('free', $expired->refresh()->membership_tier);
        $this->assertSame('premium', $active->refresh()->membership_tier);
    }

    public function test_deleting_a_grant_recalculates_the_user_automatically(): void
    {
        $user = User::factory()->create();
        $grant = $this->service()->grant($user, 'supporter', now()->addDays(30));
        $this->assertSame('supporter', $user->refresh()->membership_tier);

        $grant->delete();

        $this->assertSame('free', $user->refresh()->membership_tier);
        $this->assertNull($user->membership_expires_at);
    }

    public function test_editing_a_grant_to_the_past_recalculates_the_user_automatically(): void
    {
        $user = User::factory()->create();
        $grant = $this->service()->grant($user, 'supporter', now()->addDays(30));

        $grant->update(['ends_at' => now()->subDay()]);

        $this->assertSame('free', $user->refresh()->membership_tier);
    }
}
