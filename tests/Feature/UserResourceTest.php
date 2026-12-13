<?php

namespace Tests\Feature;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_and_edit_users_in_filament(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'name' => 'Admin Principal']);
        $member = User::factory()->create(['is_admin' => false, 'name' => 'Usuario Prueba']);

        $this->actingAs($admin)
            ->get(UserResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Usuario Prueba');

        $this->actingAs($admin)
            ->get(UserResource::getUrl('edit', ['record' => $member]))
            ->assertOk()
            ->assertSee('Membresía y Descargas');
    }
}
