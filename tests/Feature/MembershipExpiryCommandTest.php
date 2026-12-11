<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MembershipExpiryCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_command_downgrades_only_expired_memberships(): void
    {
        $expired = User::factory()->create([
            'membership_tier' => 'supporter',
            'membership_expires_at' => now()->subDay(),
        ]);
        $active = User::factory()->create([
            'membership_tier' => 'premium',
            'membership_expires_at' => now()->addDay(),
        ]);

        $this->artisan('memberships:expire')
            ->expectsOutputToContain('Membresías vencidas actualizadas: 1')
            ->assertSuccessful();

        $this->assertSame('free', $expired->refresh()->membership_tier);
        $this->assertNull($expired->membership_expires_at);
        $this->assertSame('premium', $active->refresh()->membership_tier);
    }
}
