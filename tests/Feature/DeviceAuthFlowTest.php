<?php

namespace Tests\Feature;

use App\Models\LauncherDevice;
use App\Models\LauncherDeviceCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeviceAuthFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_launcher_can_create_code_approve_in_browser_and_poll_token_once(): void
    {
        $user = User::factory()->create();

        $createRes = $this->postJson('/api/v1/launcher/device-codes', [
            'device_name' => 'DESKTOP-TEST01',
            'platform' => 'windows',
            'app_version' => '0.1.0',
        ])->assertCreated();

        $deviceCode = $createRes->json('device_code');
        $userCode = $createRes->json('user_code');

        $this->assertMatchesRegularExpression('/^[A-Z0-9]{4}-[A-Z0-9]{4}$/', $userCode);

        $this->postJson('/api/v1/launcher/device-codes/poll', ['device_code' => $deviceCode])
            ->assertStatus(202)
            ->assertJson(['status' => 'pending']);

        $this->actingAs($user)
            ->get('/vincular?code='.$userCode)
            ->assertOk()
            ->assertSee('DESKTOP-TEST01');

        $this->actingAs($user)
            ->post('/vincular/aprobar', ['code' => $userCode])
            ->assertRedirect(route('account.devices'));

        $pollRes = $this->postJson('/api/v1/launcher/device-codes/poll', ['device_code' => $deviceCode])
            ->assertOk()
            ->assertJsonPath('status', 'approved')
            ->assertJsonPath('user.id', $user->id);

        $token = $pollRes->json('token');
        $this->assertNotEmpty($token);

        // El token solo se entrega una vez; un segundo poll devuelve 410 expired
        $this->postJson('/api/v1/launcher/device-codes/poll', ['device_code' => $deviceCode])
            ->assertStatus(410);

        // Limpiar sesión web del test para probar autenticación real por Bearer token
        $this->app['auth']->forgetGuards();

        $this->withToken($token)
            ->getJson('/api/v1/account/devices')
            ->assertOk()
            ->assertJsonPath('slots_used', 1)
            ->assertJsonPath('slots_limit', 2)
            ->assertJsonPath('devices.0.device_name', 'DESKTOP-TEST01')
            ->assertJsonPath('devices.0.is_current', true);
    }

    public function test_device_slot_limit_is_enforced_and_remote_revoke_invalidates_token(): void
    {
        $user = User::factory()->create();

        for ($i = 1; $i <= 2; $i++) {
            $token = $user->createToken("launcher:PC-{$i}");
            LauncherDevice::create([
                'user_id' => $user->id,
                'token_id' => $token->accessToken->id,
                'device_name' => "PC-{$i}",
                'platform' => 'windows',
                'last_used_at' => now(),
            ]);
        }

        $code = LauncherDeviceCode::create([
            'device_code' => str_repeat('a', 64),
            'user_code' => 'ABCD2345',
            'device_name' => 'PC-3',
            'platform' => 'windows',
            'status' => 'pending',
            'expires_at' => now()->addMinutes(10),
        ]);

        // Sin elegir reemplazo, debe rechazar al exceder el límite (2 gratis)
        $this->actingAs($user)
            ->post('/vincular/aprobar', ['code' => $code->formattedUserCode()])
            ->assertRedirect(route('device.link', ['code' => $code->formattedUserCode()]))
            ->assertSessionHas('status_error');

        $firstDevice = LauncherDevice::where('user_id', $user->id)->where('device_name', 'PC-1')->firstOrFail();

        // Con reemplazo, revoca PC-1 y aprueba PC-3
        $this->actingAs($user)
            ->post('/vincular/aprobar', [
                'code' => $code->formattedUserCode(),
                'replace_device_id' => $firstDevice->id,
            ])
            ->assertRedirect(route('account.devices'));

        $this->assertNotNull($firstDevice->fresh()->revoked_at);
        $this->assertSame(2, LauncherDevice::where('user_id', $user->id)->active()->count());

        // Revocación remota desde /mi-cuenta/dispositivos
        $pc2 = LauncherDevice::where('user_id', $user->id)->where('device_name', 'PC-2')->firstOrFail();
        $this->actingAs($user)
            ->delete(route('account.devices.destroy', $pc2))
            ->assertRedirect(route('account.devices'));

        $this->assertNotNull($pc2->fresh()->revoked_at);
        $this->assertSame(1, LauncherDevice::where('user_id', $user->id)->active()->count());
    }

    public function test_launcher_heartbeat_tracks_guest_and_authenticated_installations(): void
    {
        $this->postJson('/api/v1/launcher/heartbeat', [
            'install_id' => 'uuid-install-1234',
            'app_version' => '0.1.0',
            'platform' => 'windows',
            'device_name' => 'PC-TEST',
        ])->assertOk()->assertJson(['ok' => true]);

        $this->assertDatabaseHas('launcher_installations', [
            'install_id' => 'uuid-install-1234',
            'app_version' => '0.1.0',
            'user_id' => null,
        ]);

        // Segundo ping inmediato usa caché sin error
        $this->postJson('/api/v1/launcher/heartbeat', [
            'install_id' => 'uuid-install-1234',
            'app_version' => '0.1.0',
        ])->assertOk()->assertJson(['ok' => true, 'cached' => true]);

        $user = User::factory()->create();
        $token = $user->createToken('launcher')->plainTextToken;

        $this->withToken($token)->postJson('/api/v1/launcher/heartbeat', [
            'install_id' => 'uuid-install-1234',
            'app_version' => '0.2.0',
        ])->assertOk();

        $this->assertDatabaseHas('launcher_installations', [
            'install_id' => 'uuid-install-1234',
            'app_version' => '0.2.0',
            'user_id' => $user->id,
        ]);
    }
}
